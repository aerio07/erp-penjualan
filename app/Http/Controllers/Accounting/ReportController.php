<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AppInterface;
use App\Models\CashBankExpense;
use App\Models\CashBankReceipt;
use App\Models\ChartOfAccount;
use App\Models\CreditNote;
use App\Models\Customer;
use App\Models\DebitNote;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchasePayment;
use App\Models\PurchaseReturn;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\SalesPayment;
use App\Models\SalesReturn;
use App\Models\StockDisposition;
use App\Models\Supplier;
use App\Traits\ExportsPdfDocument;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    use ExportsPdfDocument;

    /**
     * 1. Buku Besar / General Ledger
     */
    public function ledger(Request $request): View
    {
        return view('accounting.reports.ledger', $this->ledgerData($request));
    }

    public function ledgerPdf(Request $request)
    {
        $data = $this->ledgerData($request);
        $accountCode = $data['selectedAccount']?->code ?? 'all';
        $filename = "Buku-Besar-{$accountCode}-{$data['dateFrom']}-sd-{$data['dateTo']}";

        return $this->streamPdf('pdf.accounting-ledger', $data, $filename, 'a4', 'landscape');
    }

    private function ledgerData(Request $request): array
    {
        $accounts  = ChartOfAccount::where('is_active', true)->orderBy('code')->get();
        $accountId = $request->input('chart_of_account_id', $accounts->first()?->id);
        $dateFrom  = $request->input('date_from', date('Y-01-01'));
        $dateTo    = $request->input('date_to', date('Y-m-d'));

        $selectedAccount = $accountId ? ChartOfAccount::find($accountId) : null;
        $lines           = collect();
        $openingBalance  = 0;

        if ($selectedAccount) {
            $isAssetOrExpense = in_array($selectedAccount->type, ['asset', 'expense']);

            // Hitung opening balance sebelum date_from
            $openingQuery = JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
                ->where('journal_lines.chart_of_account_id', $selectedAccount->id)
                ->where('journal_entries.status', 'posted')
                ->whereDate('journal_entries.entry_date', '<', $dateFrom);

            if ($isAssetOrExpense) {
                $openingBalance = (float) $openingQuery->sum(DB::raw('debit - credit'));
            } else {
                $openingBalance = (float) $openingQuery->sum(DB::raw('credit - debit'));
            }

            // Ambil mutasi dalam periode date_from s/d date_to
            $rawLines = JournalLine::with(['journalEntry.reference', 'chartOfAccount'])
                ->join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
                ->where('journal_lines.chart_of_account_id', $selectedAccount->id)
                ->where('journal_entries.status', 'posted')
                ->whereDate('journal_entries.entry_date', '>=', $dateFrom)
                ->whereDate('journal_entries.entry_date', '<=', $dateTo)
                ->orderBy('journal_entries.entry_date', 'asc')
                ->orderBy('journal_entries.id', 'asc')
                ->select('journal_lines.*')
                ->get();

            // Hitung running balance per baris
            $running = $openingBalance;
            $lines   = $rawLines->map(function ($line) use (&$running, $isAssetOrExpense) {
                $change  = $isAssetOrExpense ? ($line->debit - $line->credit) : ($line->credit - $line->debit);
                $running += $change;
                $line->running_balance = $running;
                return $line;
            });
        }

        return compact(
            'accounts', 'selectedAccount', 'accountId', 'dateFrom', 'dateTo', 'openingBalance', 'lines'
        );
    }

    /**
     * 2. Neraca Saldo / Trial Balance
     */
    public function trialBalance(Request $request): View
    {
        $asOfDate = $request->input('as_of_date', date('Y-m-d'));

        $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get();

        $totals = JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '<=', $asOfDate)
            ->selectRaw('chart_of_account_id, SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->groupBy('chart_of_account_id')
            ->get()
            ->keyBy('chart_of_account_id');

        $accounts->transform(function ($acc) use ($totals) {
            $t                  = $totals->get($acc->id);
            $acc->total_debit   = $t ? (float) $t->total_debit : 0;
            $acc->total_credit  = $t ? (float) $t->total_credit : 0;
            return $acc;
        });

        $grandTotalDebit  = $accounts->sum('total_debit');
        $grandTotalCredit = $accounts->sum('total_credit');
        $isBalanced       = abs($grandTotalDebit - $grandTotalCredit) < 0.01;

        return view('accounting.reports.trial-balance', compact(
            'accounts', 'asOfDate', 'grandTotalDebit', 'grandTotalCredit', 'isBalanced'
        ));
    }

    /**
     * Ambil daftar COA aktif dari Interface Akuntansi berdasarkan nama variabel.
     */
    private function getInterfaceAccounts(string $variableName): Collection
    {
        $interface = AppInterface::where('status', true)
            ->whereHas('interfaceVariable', function ($q) use ($variableName) {
                $q->where('status', true)
                    ->where(function ($sub) use ($variableName) {
                        $sub->whereRaw('LOWER(value1) = ?', [strtolower($variableName)])
                            ->orWhereRaw('LOWER(code) = ?', [strtolower($variableName)]);
                    });
            })
            ->with(['details' => function ($q) {
                $q->where('status', true)->with('chartOfAccount');
            }])
            ->first();

        if (!$interface || $interface->details->isEmpty()) {
            return collect();
        }

        return $interface->details
            ->map(fn($detail) => $detail->chartOfAccount)
            ->filter(fn($coa) => $coa && $coa->is_active)
            ->values();
    }

    /**
     * Ambil daftar akun Kas & Bank (leaf) dari Interface (var_kas & var_bank)
     * serta akun leaf bertanda is_cash_bank = true agar seluruh mutasi kas/bank tercatat akurat.
     */
    private function getCashAndBankAccounts(?string $cashType = null): Collection
    {
        $type = strtoupper((string) $cashType);
        $kasAccounts = $this->getInterfaceAccounts('var_kas');
        $bankAccounts = $this->getInterfaceAccounts('var_bank');

        $kasIds = $kasAccounts->pluck('id')->all();
        $bankIds = $bankAccounts->pluck('id')->all();

        // Sertakan pula akun leaf aktif yang ditandai is_cash_bank jika belum masuk di interface
        $extraLeaves = ChartOfAccount::where('is_active', true)
            ->whereDoesntHave('children')
            ->where('is_cash_bank', true)
            ->get();

        $merged = $kasAccounts->merge($bankAccounts)->merge($extraLeaves)
            ->unique('id')
            ->map(function ($acc) use ($kasIds, $bankIds) {
                if (in_array($acc->id, $kasIds, true)) {
                    $acc->cash_bank_type = 'KAS';
                } elseif (in_array($acc->id, $bankIds, true)) {
                    $acc->cash_bank_type = 'BANK';
                } else {
                    $nameLower = strtolower($acc->name ?? '');
                    $acc->cash_bank_type = (str_contains($nameLower, 'bank') || preg_match('/\b(bca|mandiri|bni|bri|cimb|danamon|permata|bsi)\b/i', $nameLower))
                        ? 'BANK'
                        : 'KAS';
                }
                return $acc;
            });

        if ($type === 'KAS') {
            $merged = $merged->filter(fn($acc) => $acc->cash_bank_type === 'KAS');
        } elseif ($type === 'BANK') {
            $merged = $merged->filter(fn($acc) => $acc->cash_bank_type === 'BANK');
        }

        return $merged->sortBy('code')->values();
    }

    /**
     * 3. Laporan Arus Kas / Cash Flow
     */
    public function cashFlow(Request $request): View
    {
        return view('accounting.reports.cash-flow', $this->cashFlowData($request));
    }

    public function cashFlowPdf(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to') || !$request->filled('cash_type')) {
            return redirect()->route('accounting.reports.cash-flow')
                ->with('error', 'Silakan isi Tipe, Tanggal Mulai, dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->cashFlowData($request, true);
        $typeLabel = $data['cashType'] !== 'ALL' ? $data['cashType'] : 'Kas-Bank';
        $filename = "Laporan-Arus-Kas-{$typeLabel}-{$data['dateFrom']}-sd-{$data['dateTo']}";

        return $this->streamPdf('pdf.accounting-cash-flow', $data, $filename, 'a4', 'landscape');
    }

    public function cashFlowExcel(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to') || !$request->filled('cash_type')) {
            return redirect()->route('accounting.reports.cash-flow')
                ->with('error', 'Silakan isi Tipe, Tanggal Mulai, dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->cashFlowData($request, true);
        $typeLabel = $data['cashType'] !== 'ALL' ? $data['cashType'] : 'Kas-Bank';
        $filename = "Laporan-Arus-Kas-{$typeLabel}-{$data['dateFrom']}-sd-{$data['dateTo']}.xls";

        $html = view('accounting.l_reports.cash-flow-excel', $data)->render();

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    private function cashFlowData(Request $request, bool $forceLoad = false): array
    {
        $dateFrom = (string) $request->input('date_from', '');
        $dateTo   = (string) $request->input('date_to', '');
        $cashType = strtoupper((string) $request->input('cash_type', ''));
        $hasViewed = $forceLoad || ($request->boolean('view') && $dateFrom !== '' && $dateTo !== '' && in_array($cashType, ['ALL', 'KAS', 'BANK'], true));

        if (!$hasViewed) {
            return [
                'hasViewed'        => false,
                'dateFrom'         => $dateFrom,
                'dateTo'           => $dateTo,
                'cashType'         => $cashType,
                'cashAccountsList' => collect(),
                'openingBalance'   => 0.0,
                'mutations'        => collect(),
                'inflows'          => collect(),
                'outflows'         => collect(),
                'totalInflow'      => 0.0,
                'totalOutflow'     => 0.0,
                'closingBalance'   => 0.0,
            ];
        }

        if (!in_array($cashType, ['ALL', 'KAS', 'BANK'], true)) {
            $cashType = 'ALL';
        }

        $cashAccountsList = $this->getCashAndBankAccounts($cashType === 'ALL' ? null : $cashType);
        $cashAccountIds = $cashAccountsList->pluck('id');
        $accountTypeMap = $cashAccountsList->pluck('cash_bank_type', 'id');

        if ($cashAccountIds->isEmpty()) {
            return [
                'hasViewed'        => true,
                'dateFrom'         => $dateFrom,
                'dateTo'           => $dateTo,
                'cashType'         => $cashType,
                'cashAccountsList' => $cashAccountsList,
                'openingBalance'   => 0.0,
                'mutations'        => collect(),
                'inflows'          => collect(),
                'outflows'         => collect(),
                'totalInflow'      => 0.0,
                'totalOutflow'     => 0.0,
                'closingBalance'   => 0.0,
            ];
        }

        // Saldo Kas Awal Periode (sebelum date_from)
        $openingBalance = (float) JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->whereIn('journal_lines.chart_of_account_id', $cashAccountIds)
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '<', $dateFrom)
            ->sum(DB::raw('debit - credit'));

        // Transaksi Kas Periode date_from s/d date_to
        $cashLines = JournalLine::with(['journalEntry.reference', 'chartOfAccount'])
            ->join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->whereIn('journal_lines.chart_of_account_id', $cashAccountIds)
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '>=', $dateFrom)
            ->whereDate('journal_entries.entry_date', '<=', $dateTo)
            ->orderBy('journal_entries.entry_date')
            ->orderBy('journal_entries.id')
            ->orderBy('journal_lines.id')
            ->select('journal_lines.*')
            ->get();

        // Daftar mutasi berurutan dengan saldo berjalan
        $runningBalance = $openingBalance;
        $mutations = $cashLines->map(function ($line) use (&$runningBalance, $accountTypeMap) {
            $debit = (float) $line->debit;
            $credit = (float) $line->credit;
            $runningBalance += ($debit - $credit);

            $entry = $line->journalEntry;
            $coa = $line->chartOfAccount;

            return (object) [
                'date'            => $entry?->entry_date,
                'entry_number'    => $entry?->entry_number ?? '-',
                'account_code'    => $coa?->code ?? '-',
                'account_name'    => $coa?->name ?? '-',
                'cash_type'       => $accountTypeMap->get($line->chart_of_account_id, 'KAS'),
                'description'     => $line->description ?: ($entry?->description ?? '-'),
                'debit'           => $debit,
                'credit'          => $credit,
                'running_balance' => $runningBalance,
                'journal_id'      => $entry?->id,
            ];
        });

        // Kas Masuk (Debit > 0)
        $inflows = $cashLines->where('debit', '>', 0)->groupBy(function ($line) {
            $ref = $line->journalEntry->reference_type;
            if ($ref === SalesPayment::class) {
                return 'Penerimaan Pembayaran Piutang Customer';
            } elseif ($ref === StockDisposition::class) {
                return 'Hasil Penjualan Barang Reject';
            } elseif ($ref === CashBankReceipt::class) {
                return 'Penerimaan Kas & Bank Operasional';
            }
            return 'Penerimaan Kas Lain-lain / Jurnal Manual';
        })->map(fn($group) => (float) $group->sum('debit'));

        // Kas Keluar (Credit > 0)
        $outflows = $cashLines->where('credit', '>', 0)->groupBy(function ($line) {
            $ref = $line->journalEntry->reference_type;
            if ($ref === PurchasePayment::class) {
                return 'Pembayaran Hutang Supplier';
            } elseif ($ref === CashBankExpense::class) {
                return 'Pengeluaran Kas & Bank Operasional';
            }
            return 'Pengeluaran Kas Lain-lain / Jurnal Manual';
        })->map(fn($group) => (float) $group->sum('credit'));

        $totalInflow   = (float) $cashLines->sum('debit');
        $totalOutflow  = (float) $cashLines->sum('credit');
        $closingBalance = $openingBalance + $totalInflow - $totalOutflow;

        return compact(
            'hasViewed', 'dateFrom', 'dateTo', 'cashType', 'cashAccountsList',
            'openingBalance', 'mutations', 'inflows', 'outflows',
            'totalInflow', 'totalOutflow', 'closingBalance'
        );
    }

    /**
     * 3b. Proyeksi Kas / Cash Flow Forecast (Dedicated Menu & Halaman)
     */
    public function cashForecast(Request $request): View
    {
        return view('accounting.reports.cash-forecast', $this->cashForecastData($request));
    }

    public function cashForecastPdf(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to') || !$request->filled('cash_type')) {
            return redirect()->route('accounting.reports.cash-forecast')
                ->with('error', 'Silakan isi Tipe, Tanggal Mulai, dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->cashForecastData($request, true);
        $typeLabel = $data['cashType'] !== 'ALL' ? $data['cashType'] : 'Kas-Bank';
        $filename = "Proyeksi-Kas-{$typeLabel}-{$data['dateFrom']}-sd-{$data['dateTo']}";

        return $this->streamPdf('pdf.accounting-cash-forecast', $data, $filename, 'a4', 'landscape');
    }

    public function cashForecastExcel(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to') || !$request->filled('cash_type')) {
            return redirect()->route('accounting.reports.cash-forecast')
                ->with('error', 'Silakan isi Tipe, Tanggal Mulai, dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->cashForecastData($request, true);
        $typeLabel = $data['cashType'] !== 'ALL' ? $data['cashType'] : 'Kas-Bank';
        $filename = "Proyeksi-Kas-{$typeLabel}-{$data['dateFrom']}-sd-{$data['dateTo']}.xls";

        $html = view('accounting.l_reports.cash-forecast-excel', $data)->render();

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    /**
     * Helper perhitungan data Proyeksi Kas (minimalis & konsisten dengan Arus Kas).
     */
    private function cashForecastData(Request $request, bool $forceLoad = false): array
    {
        $dateFrom = (string) $request->input('date_from', '');
        $dateTo   = (string) $request->input('date_to', '');
        $cashType = strtoupper((string) $request->input('cash_type', ''));
        $hasViewed = $forceLoad || ($request->boolean('view') && $dateFrom !== '' && $dateTo !== '' && in_array($cashType, ['ALL', 'KAS', 'BANK'], true));

        if (!$hasViewed) {
            return [
                'hasViewed'      => false,
                'dateFrom'       => $dateFrom,
                'dateTo'         => $dateTo,
                'cashType'       => $cashType,
                'openingBalance' => 0.0,
                'items'          => collect(),
                'totalInflow'    => 0.0,
                'totalOutflow'   => 0.0,
                'closingBalance' => 0.0,
            ];
        }

        $today = Carbon::today();
        $cashAccountsList = $this->getCashAndBankAccounts($cashType);
        $cashAccountIds = $cashAccountsList->pluck('id');

        // Saldo Kas Awal Aktual (jurnal posted s/d hari ini)
        $openingBalance = $cashAccountIds->isEmpty()
            ? 0.0
            : (float) JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
                ->whereIn('journal_lines.chart_of_account_id', $cashAccountIds)
                ->where('journal_entries.status', 'posted')
                ->whereDate('journal_entries.entry_date', '<=', $today->toDateString())
                ->sum(DB::raw('debit - credit'));

        // Estimasi Piutang Masuk (Sales Invoice belum lunas sesuai periode jatuh tempo)
        $receivables = SalesInvoice::with(['salesOrder.customer', 'payments', 'items'])
            ->whereNotIn('status', ['paid', 'draft'])
            ->whereDate('due_date', '>=', $dateFrom)
            ->whereDate('due_date', '<=', $dateTo)
            ->get()
            ->filter(fn($inv) => $inv->outstanding_amount > 0.01)
            ->map(function ($inv) use ($today) {
                $dueDate = Carbon::parse($inv->due_date);
                $isOverdue = $dueDate->lt($today);
                return (object) [
                    'due_date'       => $inv->due_date,
                    'invoice_number' => $inv->invoice_number,
                    'type'           => 'PIUTANG',
                    'party_name'     => $inv->salesOrder?->customer?->name ?? 'Tanpa Customer',
                    'is_overdue'     => $isOverdue,
                    'status_label'   => $isOverdue ? 'Overdue' : 'Terjadwal',
                    'inflow'         => (float) $inv->outstanding_amount,
                    'outflow'        => 0.0,
                    'route'          => route('sales.invoices.show', $inv->id),
                ];
            });

        // Estimasi Hutang Keluar (Purchase Invoice belum lunas sesuai periode jatuh tempo)
        $payables = PurchaseInvoice::with(['purchaseOrder.supplier', 'payments', 'items'])
            ->whereNotIn('status', ['paid', 'draft'])
            ->whereDate('due_date', '>=', $dateFrom)
            ->whereDate('due_date', '<=', $dateTo)
            ->get()
            ->filter(fn($inv) => $inv->outstanding_amount > 0.01)
            ->map(function ($inv) use ($today) {
                $dueDate = Carbon::parse($inv->due_date);
                $isOverdue = $dueDate->lt($today);
                return (object) [
                    'due_date'       => $inv->due_date,
                    'invoice_number' => $inv->invoice_number,
                    'type'           => 'HUTANG',
                    'party_name'     => $inv->purchaseOrder?->supplier?->name ?? 'Tanpa Supplier',
                    'is_overdue'     => $isOverdue,
                    'status_label'   => $isOverdue ? 'Overdue' : 'Terjadwal',
                    'inflow'         => 0.0,
                    'outflow'        => (float) $inv->outstanding_amount,
                    'route'          => route('purchase.invoices.show', $inv->id),
                ];
            });

        // Gabungkan & urutkan berdasarkan tanggal jatuh tempo
        $running = $openingBalance;
        $items = $receivables->concat($payables)
            ->sortBy([
                ['due_date', 'asc'],
                ['invoice_number', 'asc'],
            ])
            ->values()
            ->map(function ($item) use (&$running) {
                $running += $item->inflow - $item->outflow;
                $item->running_balance = $running;
                return $item;
            });

        $totalInflow = (float) $items->sum('inflow');
        $totalOutflow = (float) $items->sum('outflow');
        $closingBalance = $openingBalance + $totalInflow - $totalOutflow;

        return compact(
            'hasViewed', 'dateFrom', 'dateTo', 'cashType',
            'openingBalance', 'items', 'totalInflow', 'totalOutflow', 'closingBalance'
        );
    }

    /**
     * 4. Laporan Piutang & AR Aging
     */
    public function receivables(Request $request): View
    {
        return view('accounting.reports.receivables', $this->receivablesData($request));
    }

    public function receivablesPdf(Request $request)
    {
        if (!$request->filled('customer_id') || !$request->filled('aging_bucket')) {
            return redirect()->route('accounting.reports.receivables')
                ->with('error', 'Silakan pilih Customer dan Kategori Umur terlebih dahulu.');
        }

        $data = $this->receivablesData($request, true);
        $filename = 'Laporan-Umur-Piutang-' . date('Y-m-d');

        return $this->streamPdf('pdf.accounting-receivables', $data, $filename, 'a4', 'landscape');
    }

    public function receivablesExcel(Request $request)
    {
        if (!$request->filled('customer_id') || !$request->filled('aging_bucket')) {
            return redirect()->route('accounting.reports.receivables')
                ->with('error', 'Silakan pilih Customer dan Kategori Umur terlebih dahulu.');
        }

        $data = $this->receivablesData($request, true);
        $filename = 'Laporan-Umur-Piutang-' . date('Y-m-d') . '.xls';

        $html = view('accounting.l_reports.receivables-excel', $data)->render();

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    private function receivablesData(Request $request, bool $forceLoad = false): array
    {
        $customerId  = (string) $request->input('customer_id', '');
        $agingBucket = (string) $request->input('aging_bucket', '');
        $validBuckets = ['ALL', 'current', '1_30', '31_60', '61_90', 'over_90'];
        $hasViewed = $forceLoad || ($request->boolean('view') && $customerId !== '' && in_array($agingBucket, $validBuckets, true));

        $customers = Customer::orderBy('name')->get(['id', 'code', 'name']);
        $selectedCustomerName = 'Semua Customer';
        if ($customerId !== '' && $customerId !== 'ALL') {
            $selectedCustomer = $customers->firstWhere('id', (int) $customerId);
            if ($selectedCustomer) {
                $selectedCustomerName = $selectedCustomer->name;
            }
        }

        $bucketLabels = [
            'ALL'     => 'Semua Umur',
            'current' => 'Belum Jatuh Tempo',
            '1_30'    => '1 - 30 Hari',
            '31_60'   => '31 - 60 Hari',
            '61_90'   => '61 - 90 Hari',
            'over_90' => '> 90 Hari',
        ];
        $selectedBucketLabel = $bucketLabels[$agingBucket] ?? 'Semua Umur';

        if (!$hasViewed) {
            return [
                'hasViewed'            => false,
                'customerId'           => $customerId,
                'agingBucket'          => $agingBucket,
                'customers'            => $customers,
                'selectedCustomerName' => $selectedCustomerName,
                'selectedBucketLabel'  => $selectedBucketLabel,
                'openInvoices'         => collect(),
                'totalOutstanding'     => 0.0,
                'bucketCurrent'        => 0.0,
                'bucket1to30'          => 0.0,
                'bucket31to60'         => 0.0,
                'bucket61to90'         => 0.0,
                'bucketOver90'         => 0.0,
            ];
        }

        $today = Carbon::today();
        $query = SalesInvoice::with([
            'salesOrder.customer',
            'payments',
            'items',
            'creditNoteInvoices.creditNote',
            'debitNoteInvoices.debitNote',
        ])->whereNotIn('status', ['paid', 'draft']);

        if ($customerId !== '' && $customerId !== 'ALL') {
            $query->whereHas('salesOrder', fn($q) => $q->where('customer_id', (int) $customerId));
        }

        $openInvoices = $query->get()
            ->map(function ($inv) use ($today) {
                $dueDate = $inv->due_date ? Carbon::parse($inv->due_date) : $today->copy();
                $inv->days_overdue = $dueDate->diffInDays($today, false);

                if ($inv->days_overdue <= 0) {
                    $inv->aging_bucket = 'current';
                } elseif ($inv->days_overdue <= 30) {
                    $inv->aging_bucket = '1_30';
                } elseif ($inv->days_overdue <= 60) {
                    $inv->aging_bucket = '31_60';
                } elseif ($inv->days_overdue <= 90) {
                    $inv->aging_bucket = '61_90';
                } else {
                    $inv->aging_bucket = 'over_90';
                }

                return $inv;
            })
            ->filter(fn($inv) => $inv->outstanding_amount > 0.01);

        if ($agingBucket !== '' && $agingBucket !== 'ALL') {
            $openInvoices = $openInvoices->filter(fn($inv) => $inv->aging_bucket === $agingBucket);
        }

        $openInvoices = $openInvoices->sortByDesc('days_overdue')->values();

        $totalOutstanding = (float) $openInvoices->sum('outstanding_amount');
        $bucketCurrent    = (float) $openInvoices->where('aging_bucket', 'current')->sum('outstanding_amount');
        $bucket1to30      = (float) $openInvoices->where('aging_bucket', '1_30')->sum('outstanding_amount');
        $bucket31to60     = (float) $openInvoices->where('aging_bucket', '31_60')->sum('outstanding_amount');
        $bucket61to90     = (float) $openInvoices->where('aging_bucket', '61_90')->sum('outstanding_amount');
        $bucketOver90     = (float) $openInvoices->where('aging_bucket', 'over_90')->sum('outstanding_amount');

        return compact(
            'hasViewed', 'customerId', 'agingBucket', 'customers',
            'selectedCustomerName', 'selectedBucketLabel',
            'openInvoices', 'totalOutstanding', 'bucketCurrent',
            'bucket1to30', 'bucket31to60', 'bucket61to90', 'bucketOver90'
        );
    }

    /**
     * 5. Laporan Hutang & AP Aging
     */
    public function payables(Request $request): View
    {
        return view('accounting.reports.payables', $this->payablesData($request));
    }

    public function payablesPdf(Request $request)
    {
        if (!$request->filled('supplier_id') || !$request->filled('aging_bucket')) {
            return redirect()->route('accounting.reports.payables')
                ->with('error', 'Silakan pilih Supplier dan Kategori Umur terlebih dahulu.');
        }

        $data = $this->payablesData($request, true);
        $filename = 'Laporan-Umur-Hutang-' . date('Y-m-d');

        return $this->streamPdf('pdf.accounting-payables', $data, $filename, 'a4', 'landscape');
    }

    public function payablesExcel(Request $request)
    {
        if (!$request->filled('supplier_id') || !$request->filled('aging_bucket')) {
            return redirect()->route('accounting.reports.payables')
                ->with('error', 'Silakan pilih Supplier dan Kategori Umur terlebih dahulu.');
        }

        $data = $this->payablesData($request, true);
        $filename = 'Laporan-Umur-Hutang-' . date('Y-m-d') . '.xls';

        $html = view('accounting.l_reports.payables-excel', $data)->render();

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    private function payablesData(Request $request, bool $forceLoad = false): array
    {
        $supplierId   = (string) $request->input('supplier_id', '');
        $agingBucket  = (string) $request->input('aging_bucket', '');
        $validBuckets = ['ALL', 'current', '1_30', '31_60', '61_90', 'over_90'];
        $hasViewed = $forceLoad || ($request->boolean('view') && $supplierId !== '' && in_array($agingBucket, $validBuckets, true));

        $suppliers = Supplier::orderBy('name')->get(['id', 'code', 'name']);
        $selectedSupplierName = 'Semua Supplier';
        if ($supplierId !== '' && $supplierId !== 'ALL') {
            $selectedSupplier = $suppliers->firstWhere('id', (int) $supplierId);
            if ($selectedSupplier) {
                $selectedSupplierName = $selectedSupplier->name;
            }
        }

        $bucketLabels = [
            'ALL'     => 'Semua Umur',
            'current' => 'Belum Jatuh Tempo',
            '1_30'    => '1 - 30 Hari',
            '31_60'   => '31 - 60 Hari',
            '61_90'   => '61 - 90 Hari',
            'over_90' => '> 90 Hari',
        ];
        $selectedBucketLabel = $bucketLabels[$agingBucket] ?? 'Semua Umur';

        if (!$hasViewed) {
            return [
                'hasViewed'            => false,
                'supplierId'           => $supplierId,
                'agingBucket'          => $agingBucket,
                'suppliers'            => $suppliers,
                'selectedSupplierName' => $selectedSupplierName,
                'selectedBucketLabel'  => $selectedBucketLabel,
                'openInvoices'         => collect(),
                'totalOutstanding'     => 0.0,
                'bucketCurrent'        => 0.0,
                'bucket1to30'          => 0.0,
                'bucket31to60'         => 0.0,
                'bucket61to90'         => 0.0,
                'bucketOver90'         => 0.0,
            ];
        }

        $today = Carbon::today();
        $query = PurchaseInvoice::with([
            'purchaseOrder.supplier',
            'payments',
            'items',
            'debitNoteInvoices.debitNote',
            'creditNoteInvoices.creditNote',
        ])->whereNotIn('status', ['paid', 'draft']);

        if ($supplierId !== '' && $supplierId !== 'ALL') {
            $query->whereHas('purchaseOrder', fn($q) => $q->where('supplier_id', (int) $supplierId));
        }

        $openInvoices = $query->get()
            ->map(function ($inv) use ($today) {
                $dueDate = $inv->due_date ? Carbon::parse($inv->due_date) : $today->copy();
                $inv->days_overdue = $dueDate->diffInDays($today, false);

                if ($inv->days_overdue <= 0) {
                    $inv->aging_bucket = 'current';
                } elseif ($inv->days_overdue <= 30) {
                    $inv->aging_bucket = '1_30';
                } elseif ($inv->days_overdue <= 60) {
                    $inv->aging_bucket = '31_60';
                } elseif ($inv->days_overdue <= 90) {
                    $inv->aging_bucket = '61_90';
                } else {
                    $inv->aging_bucket = 'over_90';
                }

                return $inv;
            })
            ->filter(fn($inv) => $inv->outstanding_amount > 0.01);

        if ($agingBucket !== '' && $agingBucket !== 'ALL') {
            $openInvoices = $openInvoices->filter(fn($inv) => $inv->aging_bucket === $agingBucket);
        }

        $openInvoices = $openInvoices->sortByDesc('days_overdue')->values();

        $totalOutstanding = (float) $openInvoices->sum('outstanding_amount');
        $bucketCurrent    = (float) $openInvoices->where('aging_bucket', 'current')->sum('outstanding_amount');
        $bucket1to30      = (float) $openInvoices->where('aging_bucket', '1_30')->sum('outstanding_amount');
        $bucket31to60     = (float) $openInvoices->where('aging_bucket', '31_60')->sum('outstanding_amount');
        $bucket61to90     = (float) $openInvoices->where('aging_bucket', '61_90')->sum('outstanding_amount');
        $bucketOver90     = (float) $openInvoices->where('aging_bucket', 'over_90')->sum('outstanding_amount');

        return compact(
            'hasViewed', 'supplierId', 'agingBucket', 'suppliers',
            'selectedSupplierName', 'selectedBucketLabel',
            'openInvoices', 'totalOutstanding', 'bucketCurrent',
            'bucket1to30', 'bucket31to60', 'bucket61to90', 'bucketOver90'
        );
    }

    /**
     * 6. Laporan Laba / Rugi (Profit & Loss)
     */
    public function profitLoss(Request $request): View
    {
        $dateFrom = $request->input('date_from', date('Y-01-01'));
        $dateTo   = $request->input('date_to', date('Y-m-d'));

        $lines = JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('chart_of_accounts', 'journal_lines.chart_of_account_id', '=', 'chart_of_accounts.id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '>=', $dateFrom)
            ->whereDate('journal_entries.entry_date', '<=', $dateTo)
            ->whereIn('chart_of_accounts.type', ['revenue', 'expense'])
            ->selectRaw('chart_of_accounts.code, chart_of_accounts.name, chart_of_accounts.type, SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->groupBy('chart_of_accounts.code', 'chart_of_accounts.name', 'chart_of_accounts.type')
            ->get()
            ->keyBy('code');

        // Revenue Breakdown
        $salesRevenue   = $lines->has('4-1100') ? ($lines->get('4-1100')->total_credit - $lines->get('4-1100')->total_debit) : 0;
        $salesReturn    = $lines->has('4-1200') ? ($lines->get('4-1200')->total_debit - $lines->get('4-1200')->total_credit) : 0;
        $salesDiscount  = $lines->has('4-1300') ? ($lines->get('4-1300')->total_debit - $lines->get('4-1300')->total_credit) : 0;
        $rejectRevenue  = $lines->has('4-1400') ? ($lines->get('4-1400')->total_credit - $lines->get('4-1400')->total_debit) : 0;
        $otherRevenue   = $lines->has('4-9100') ? ($lines->get('4-9100')->total_credit - $lines->get('4-9100')->total_debit) : 0;

        $netRevenue     = ($salesRevenue + $rejectRevenue + $otherRevenue) - ($salesReturn + $salesDiscount);

        // COGS Breakdown
        $cogsNormal     = $lines->has('5-1100') ? ($lines->get('5-1100')->total_debit - $lines->get('5-1100')->total_credit) : 0;
        $cogsReject     = $lines->has('5-1400') ? ($lines->get('5-1400')->total_debit - $lines->get('5-1400')->total_credit) : 0;
        $totalCogs      = $cogsNormal + $cogsReject;

        $grossProfit    = $netRevenue - $totalCogs;

        // Operating Expenses Breakdown
        $damagedExpense = $lines->has('5-1300') ? ($lines->get('5-1300')->total_debit - $lines->get('5-1300')->total_credit) : 0;
        $purchaseReturn = $lines->has('5-1200') ? ($lines->get('5-1200')->total_credit - $lines->get('5-1200')->total_debit) : 0; // Pembalikan beban

        $otherExpenses  = $lines->filter(fn($l) => str_starts_with($l->code, '5-2') || str_starts_with($l->code, '5-9'))
            ->sum(fn($l) => $l->total_debit - $l->total_credit);

        $totalOperatingExpense = $damagedExpense + $otherExpenses - $purchaseReturn;
        $netProfit              = $grossProfit - $totalOperatingExpense;

        return view('accounting.reports.profit-loss', compact(
            'dateFrom', 'dateTo', 'salesRevenue', 'salesReturn', 'salesDiscount',
            'rejectRevenue', 'otherRevenue', 'netRevenue', 'cogsNormal', 'cogsReject',
            'totalCogs', 'grossProfit', 'damagedExpense', 'purchaseReturn', 'otherExpenses',
            'totalOperatingExpense', 'netProfit'
        ));
    }

    /**
     * 7. Laporan Neraca / Balance Sheet
     */
    public function balanceSheet(Request $request): View
    {
        $asOfDate = $request->input('as_of_date', date('Y-m-d'));

        // Posted Lines up to as_of_date
        $lines = JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('chart_of_accounts', 'journal_lines.chart_of_account_id', '=', 'chart_of_accounts.id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '<=', $asOfDate)
            ->selectRaw('chart_of_accounts.code, chart_of_accounts.name, chart_of_accounts.type, SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->groupBy('chart_of_accounts.code', 'chart_of_accounts.name', 'chart_of_accounts.type')
            ->get()
            ->keyBy('code');

        // --- ASET (Dinamis seluruh CoA tipe asset) ---
        $assetAccounts = ChartOfAccount::where('type', 'asset')->where('is_active', true)->orderBy('code')->get();
        $assets = $assetAccounts->map(function ($acc) use ($lines) {
            $l      = $lines->get($acc->code);
            $debit  = $l ? (float) $l->total_debit : 0;
            $credit = $l ? (float) $l->total_credit : 0;

            // Akun kontra aset (seperti Akumulasi Penyusutan 1-2900) bersaldo normal kredit (mengurangi total aset)
            $isContra = ($acc->code === '1-2900' || $acc->normal_balance === 'credit');
            $balance  = $isContra ? ($debit - $credit) : ($debit - $credit);

            return [
                'code'      => $acc->code,
                'name'      => $acc->name,
                'balance'   => $balance,
                'is_contra' => $isContra,
            ];
        });
        $totalAssets = $assets->sum('balance');

        // --- KEWAJIBAN (Dinamis seluruh CoA tipe liability) ---
        $liabilityAccounts = ChartOfAccount::where('type', 'liability')->where('is_active', true)->orderBy('code')->get();
        $liabilities = $liabilityAccounts->map(function ($acc) use ($lines) {
            $l      = $lines->get($acc->code);
            $debit  = $l ? (float) $l->total_debit : 0;
            $credit = $l ? (float) $l->total_credit : 0;

            return [
                'code'    => $acc->code,
                'name'    => $acc->name,
                'balance' => $credit - $debit,
            ];
        });
        $totalLiabilities = $liabilities->sum('balance');

        // --- EKUITAS ---
        $ownerCapital = $lines->has('3-1100') ? ($lines->get('3-1100')->total_credit - $lines->get('3-1100')->total_debit) : 0;
        $retainedEarnings = $lines->has('3-1200') ? ($lines->get('3-1200')->total_credit - $lines->get('3-1200')->total_debit) : 0;

        // Laba / Rugi Berjalan Kumulatif (sampai as_of_date)
        $totalRevenue = $lines->filter(fn($l) => $l->type === 'revenue')
            ->sum(fn($l) => $l->total_credit - $l->total_debit);
        $totalExpense = $lines->filter(fn($l) => $l->type === 'expense')
            ->sum(fn($l) => $l->total_debit - $l->total_credit);

        $currentProfit = $totalRevenue - $totalExpense;

        $totalEquity = $ownerCapital + $retainedEarnings + $currentProfit;
        $totalLiabilitiesAndEquity = $totalLiabilities + $totalEquity;
        $isBalanced = abs($totalAssets - $totalLiabilitiesAndEquity) < 0.01;

        return view('accounting.reports.balance-sheet', compact(
            'asOfDate', 'assets', 'totalAssets', 'liabilities', 'totalLiabilities',
            'ownerCapital', 'retainedEarnings', 'currentProfit', 'totalEquity',
            'totalLiabilitiesAndEquity', 'isBalanced'
        ));
    }

    /**
     * 8. Valuation Stok
     */
    public function stockValuation(Request $request): View
    {
        $products = \App\Models\Product::with(['stockMovements'])->where('is_active', true)->get()->map(function ($product) {
            $inMovements = $product->stockMovements()->whereIn('type', ['in', 'return_in', 'transfer_in'])->get();
            $totalQty    = $product->currentStock();
            $avgCost     = $inMovements->count() > 0
                ? $inMovements->sum(fn($m) => $m->quantity * $m->unit_cost) / max(1, $inMovements->sum('quantity'))
                : $product->purchase_price;

            $product->current_stock = $totalQty;
            $product->avg_cost      = $avgCost;
            $product->stock_value   = $totalQty * $avgCost;

            return $product;
        });

        $totalValue = $products->sum('stock_value');

        return view('accounting.reports.stock-valuation', compact('products', 'totalValue'));
    }

    /**
     * 9. Kartu Hutang (Subsidiary Ledger Payable per Supplier)
     */
    public function ledgerPayable(Supplier $supplier, Request $request): View
    {
        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');

        // 1. Tagihan Invoices Pembelian
        $invoices = PurchaseInvoice::with('purchaseOrder')
            ->where('status', '!=', 'draft')
            ->whereHas('purchaseOrder', fn($q) => $q->where('supplier_id', $supplier->id))
            ->get()
            ->map(function ($inv) {
                return (object) [
                    'date'             => $inv->invoice_date ? $inv->invoice_date->toDateString() : $inv->created_at->toDateString(),
                    'created_at'       => $inv->created_at,
                    'type'             => 'invoice',
                    'type_badge'       => 'primary',
                    'type_label'       => 'Invoice',
                    'document_number'  => $inv->invoice_number,
                    'reference_info'   => $inv->purchaseOrder ? $inv->purchaseOrder->po_number : '-',
                    'description'      => 'Tagihan Pembelian ' . ($inv->purchaseOrder ? '#' . $inv->purchaseOrder->po_number : ''),
                    'debit'            => 0, // Hutang berkurang
                    'credit'           => (float) $inv->total_amount, // Hutang bertambah
                    'link'             => route('purchase.invoices.show', $inv),
                ];
            });

        // 2. Pembayaran Hutang ke Supplier
        $payments = PurchasePayment::with(['purchaseInvoice.purchaseOrder'])
            ->whereHas('purchaseInvoice.purchaseOrder', fn($q) => $q->where('supplier_id', $supplier->id))
            ->get()
            ->map(function ($pay) {
                return (object) [
                    'date'             => $pay->payment_date ? $pay->payment_date->toDateString() : $pay->created_at->toDateString(),
                    'created_at'       => $pay->created_at,
                    'type'             => 'payment',
                    'type_badge'       => 'success',
                    'type_label'       => 'Pembayaran',
                    'document_number'  => $pay->reference_number ?: ('PAY-' . $pay->id),
                    'reference_info'   => $pay->purchaseInvoice ? $pay->purchaseInvoice->invoice_number : '-',
                    'description'      => 'Pembayaran Hutang Invoice ' . ($pay->purchaseInvoice ? '#' . $pay->purchaseInvoice->invoice_number : ''),
                    'debit'            => (float) $pay->amount, // Hutang berkurang
                    'credit'           => 0,
                    'link'             => $pay->purchaseInvoice ? route('purchase.invoices.show', $pay->purchaseInvoice) : null,
                ];
            });

        // 3. Retur Pembelian yang memotong hutang (completed)
        $returns = PurchaseReturn::with(['goodsReceipt.purchaseOrder', 'items'])
            ->where('supplier_id', $supplier->id)
            ->where('status', 'completed')
            ->get()
            ->map(function ($ret) {
                // Cek jurnal pembalikan hutang untuk mendapatkan nilai tepat yang memotong hutang
                $journal = JournalEntry::with('lines.chartOfAccount')
                    ->where('reference_type', PurchaseReturn::class)
                    ->where('reference_id', $ret->id)
                    ->where('status', 'posted')
                    ->first();

                $debtReversed = $journal
                    ? (float) $journal->lines->where('chartOfAccount.code', '2-1100')->sum('debit')
                    : (float) $ret->items->sum(fn($it) => $it->qty * $it->unit_cost);

                return (object) [
                    'date'             => $ret->return_date ? $ret->return_date->toDateString() : $ret->created_at->toDateString(),
                    'created_at'       => $ret->created_at,
                    'type'             => 'return',
                    'type_badge'       => 'danger',
                    'type_label'       => 'Retur Beli',
                    'document_number'  => $ret->return_number,
                    'reference_info'   => $ret->goodsReceipt ? $ret->goodsReceipt->receipt_number : '-',
                    'description'      => 'Retur Pembelian ' . ($ret->goodsReceipt ? '#' . $ret->goodsReceipt->receipt_number : ''),
                    'debit'            => $debtReversed, // Hutang berkurang
                    'credit'           => 0,
                    'link'             => route('purchase.returns.show', $ret),
                ];
            })
            ->filter(fn($r) => $r->debit > 0);

        // 4. Debet Note Pembelian yang memotong hutang (posted)
        $debitNotes = DebitNote::with('invoices')
            ->where('supplier_id', $supplier->id)
            ->where('dn_type', 'AP')
            ->where('status', 'posted')
            ->get()
            ->map(function ($dn) {
                return (object) [
                    'date'             => $dn->dn_date ? $dn->dn_date->toDateString() : $dn->created_at->toDateString(),
                    'created_at'       => $dn->created_at,
                    'type'             => 'debit_note',
                    'type_badge'       => 'warning',
                    'type_label'       => 'Debet Note',
                    'document_number'  => $dn->dn_number,
                    'reference_info'   => $dn->invoice_numbers_summary ?: '-',
                    'description'      => 'Debet Note Hutang ' . ($dn->notes ? "({$dn->notes})" : ''),
                    'debit'            => (float) $dn->total_amount, // Hutang berkurang
                    'credit'           => 0,
                    'link'             => route('accounting.debit-notes.show', $dn),
                ];
            });

        // 5. Kredit Note Pembelian yang memotong hutang (posted)
        $creditNotes = CreditNote::with('invoices')
            ->where('supplier_id', $supplier->id)
            ->where('cn_type', 'AP')
            ->where('status', 'posted')
            ->get()
            ->map(function ($cn) {
                return (object) [
                    'date'             => $cn->cn_date ? $cn->cn_date->toDateString() : $cn->created_at->toDateString(),
                    'created_at'       => $cn->created_at,
                    'type'             => 'credit_note',
                    'type_badge'       => 'info',
                    'type_label'       => 'Kredit Note',
                    'document_number'  => $cn->cn_number,
                    'reference_info'   => $cn->invoice_numbers_summary ?: '-',
                    'description'      => 'Kredit Note Hutang ' . ($cn->notes ? "({$cn->notes})" : ''),
                    'debit'            => (float) $cn->total_amount, // Hutang berkurang
                    'credit'           => 0,
                    'link'             => route('accounting.credit-notes.show', $cn),
                ];
            });

        // Gabungkan seluruh transaksi urut kronologis
        $allTransactions = $invoices->concat($payments)->concat($returns)->concat($debitNotes)->concat($creditNotes)
            ->sortBy(function ($t) {
                return $t->date . ' ' . $t->created_at;
            })
            ->values();

        // Hitung Saldo Awal (Beginning Balance) sebelum date_from
        $beginningBalance = 0;
        $filteredTransactions = collect();

        foreach ($allTransactions as $t) {
            $impact = $t->credit - $t->debit; // Pada Hutang: Kredit (+) menambah, Debit (-) mengurangi
            if ($dateFrom && $t->date < $dateFrom) {
                $beginningBalance += $impact;
            } else {
                if (!$dateTo || $t->date <= $dateTo) {
                    $filteredTransactions->push($t);
                }
            }
        }

        // Hitung Saldo Berjalan (Running Balance) untuk baris mutasi dalam periode
        $runningBalance = $beginningBalance;
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($filteredTransactions as $t) {
            $totalDebit += $t->debit;
            $totalCredit += $t->credit;
            $runningBalance += ($t->credit - $t->debit);
            $t->running_balance = $runningBalance;
        }

        $endingBalance = $runningBalance;

        return view('accounting.reports.ledger-payable', compact(
            'supplier', 'filteredTransactions', 'beginningBalance',
            'endingBalance', 'totalDebit', 'totalCredit', 'dateFrom', 'dateTo'
        ));
    }

    /**
     * 10. Kartu Piutang (Subsidiary Ledger Receivable per Customer)
     */
    public function ledgerReceivable(Customer $customer, Request $request): View
    {
        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');

        // 1. Tagihan Invoices Penjualan (hanya yang sudah diposting)
        $invoices = SalesInvoice::with('salesOrder')
            ->where('status', '!=', 'draft')
            ->whereHas('salesOrder', fn($q) => $q->where('customer_id', $customer->id))
            ->get()
            ->map(function ($inv) {
                return (object) [
                    'date'             => $inv->invoice_date ? $inv->invoice_date->toDateString() : $inv->created_at->toDateString(),
                    'created_at'       => $inv->created_at,
                    'type'             => 'invoice',
                    'type_badge'       => 'primary',
                    'type_label'       => 'Invoice',
                    'document_number'  => $inv->invoice_number,
                    'reference_info'   => $inv->salesOrder ? $inv->salesOrder->so_number : '-',
                    'description'      => 'Tagihan Penjualan ' . ($inv->salesOrder ? '#' . $inv->salesOrder->so_number : ''),
                    'debit'            => (float) $inv->total_amount, // Piutang bertambah
                    'credit'           => 0, // Piutang berkurang
                    'link'             => route('sales.invoices.show', $inv),
                ];
            });

        // 2. Pembayaran Piutang dari Customer
        $payments = SalesPayment::with(['salesInvoice.salesOrder'])
            ->whereHas('salesInvoice.salesOrder', fn($q) => $q->where('customer_id', $customer->id))
            ->get()
            ->map(function ($pay) {
                return (object) [
                    'date'             => $pay->payment_date ? $pay->payment_date->toDateString() : $pay->created_at->toDateString(),
                    'created_at'       => $pay->created_at,
                    'type'             => 'payment',
                    'type_badge'       => 'success',
                    'type_label'       => 'Pembayaran',
                    'document_number'  => $pay->reference_number ?: ('PAY-' . $pay->id),
                    'reference_info'   => $pay->salesInvoice ? $pay->salesInvoice->invoice_number : '-',
                    'description'      => 'Penerimaan Pembayaran Piutang ' . ($pay->salesInvoice ? '#' . $pay->salesInvoice->invoice_number : ''),
                    'debit'            => 0,
                    'credit'           => (float) $pay->amount, // Piutang berkurang
                    'link'             => $pay->salesInvoice ? route('sales.invoices.show', $pay->salesInvoice) : null,
                ];
            });

        // 3. Retur Penjualan yang memotong piutang (received / completed)
        $returns = SalesReturn::with(['delivery.salesOrder', 'items'])
            ->where('customer_id', $customer->id)
            ->whereIn('status', ['received', 'completed'])
            ->get()
            ->map(function ($ret) {
                $journal = JournalEntry::with('lines.chartOfAccount')
                    ->where('reference_type', SalesReturn::class)
                    ->where('reference_id', $ret->id)
                    ->where('status', 'posted')
                    ->first();

                $receivableReversed = $journal
                    ? (float) $journal->lines->where('chartOfAccount.code', '1-1200')->sum('credit')
                    : (float) $ret->items->sum(fn($it) => $it->qty * ($it->product->selling_price ?? 0));

                return (object) [
                    'date'             => $ret->return_date ? $ret->return_date->toDateString() : $ret->created_at->toDateString(),
                    'created_at'       => $ret->created_at,
                    'type'             => 'return',
                    'type_badge'       => 'danger',
                    'type_label'       => 'Retur Jual',
                    'document_number'  => $ret->return_number,
                    'reference_info'   => $ret->delivery ? $ret->delivery->delivery_number : '-',
                    'description'      => 'Retur Penjualan Customer ' . ($ret->delivery ? '#' . $ret->delivery->delivery_number : ''),
                    'debit'            => 0,
                    'credit'           => $receivableReversed, // Piutang berkurang
                    'link'             => route('sales.returns.show', $ret),
                ];
            })
            ->filter(fn($r) => $r->credit > 0);

        // 4. Kredit Note Penjualan yang memotong piutang (posted)
        $creditNotes = CreditNote::with('invoices')
            ->where('customer_id', $customer->id)
            ->where('cn_type', 'AR')
            ->where('status', 'posted')
            ->get()
            ->map(function ($cn) {
                return (object) [
                    'date'             => $cn->cn_date ? $cn->cn_date->toDateString() : $cn->created_at->toDateString(),
                    'created_at'       => $cn->created_at,
                    'type'             => 'credit_note',
                    'type_badge'       => 'info',
                    'type_label'       => 'Kredit Note',
                    'document_number'  => $cn->cn_number,
                    'reference_info'   => $cn->invoice_numbers_summary ?: '-',
                    'description'      => 'Kredit Note Piutang ' . ($cn->notes ? "({$cn->notes})" : ''),
                    'debit'            => 0,
                    'credit'           => (float) $cn->total_amount, // Piutang berkurang
                    'link'             => route('accounting.credit-notes.show', $cn),
                ];
            });

        // 5. Debet Note Penjualan yang memotong piutang (posted)
        $debitNotes = DebitNote::with('invoices')
            ->where('customer_id', $customer->id)
            ->where('dn_type', 'AR')
            ->where('status', 'posted')
            ->get()
            ->map(function ($dn) {
                return (object) [
                    'date'             => $dn->dn_date ? $dn->dn_date->toDateString() : $dn->created_at->toDateString(),
                    'created_at'       => $dn->created_at,
                    'type'             => 'debit_note',
                    'type_badge'       => 'warning',
                    'type_label'       => 'Debet Note',
                    'document_number'  => $dn->dn_number,
                    'reference_info'   => $dn->invoice_numbers_summary ?: '-',
                    'description'      => 'Debet Note Piutang ' . ($dn->notes ? "({$dn->notes})" : ''),
                    'debit'            => 0,
                    'credit'           => (float) $dn->total_amount, // Piutang berkurang
                    'link'             => route('accounting.debit-notes.show', $dn),
                ];
            });

        // Gabungkan seluruh transaksi urut kronologis
        $allTransactions = $invoices->concat($payments)->concat($returns)->concat($creditNotes)->concat($debitNotes)
            ->sortBy(function ($t) {
                return $t->date . ' ' . $t->created_at;
            })
            ->values();

        // Hitung Saldo Awal (Beginning Balance) sebelum date_from
        $beginningBalance = 0;
        $filteredTransactions = collect();

        foreach ($allTransactions as $t) {
            $impact = $t->debit - $t->credit; // Pada Piutang: Debit (+) menambah, Kredit (-) mengurangi
            if ($dateFrom && $t->date < $dateFrom) {
                $beginningBalance += $impact;
            } else {
                if (!$dateTo || $t->date <= $dateTo) {
                    $filteredTransactions->push($t);
                }
            }
        }

        // Hitung Saldo Berjalan (Running Balance) untuk baris mutasi dalam periode
        $runningBalance = $beginningBalance;
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($filteredTransactions as $t) {
            $totalDebit += $t->debit;
            $totalCredit += $t->credit;
            $runningBalance += ($t->debit - $t->credit);
            $t->running_balance = $runningBalance;
        }

        $endingBalance = $runningBalance;

        return view('accounting.reports.ledger-receivable', compact(
            'customer', 'filteredTransactions', 'beginningBalance',
            'endingBalance', 'totalDebit', 'totalCredit', 'dateFrom', 'dateTo'
        ));
    }

    /**
     * 11. Rekap Hutang by Vendor
     */
    public function payablesByVendor(Request $request): View
    {
        $search = $request->input('q');
        $onlyOutstanding = $request->has('only_outstanding')
            ? $request->boolean('only_outstanding')
            : true;

        $query = Supplier::with(['purchaseInvoices' => function ($q) {
            $q->whereNotIn('purchase_invoices.status', ['paid', 'draft'])->with(['payments', 'items', 'debitNoteInvoices.debitNote', 'creditNoteInvoices.creditNote']);
        }]);

        if ($search) {
            $likeOperator = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOperator) {
                $q->where('name', $likeOperator, "%{$search}%")
                  ->orWhere('code', $likeOperator, "%{$search}%");
            });
        }

        $suppliers = $query->orderBy('name')->get()->map(function ($supplier) {
            $openInvoices = $supplier->purchaseInvoices->filter(fn($inv) => $inv->outstanding_amount > 0.01);
            $supplier->open_invoices_count = $openInvoices->count();
            $supplier->total_payable = (float) $openInvoices->sum('outstanding_amount');

            $oldestInv = $openInvoices->sortBy('due_date')->first();
            if ($oldestInv) {
                $dueDate = Carbon::parse($oldestInv->due_date);
                $supplier->oldest_invoice_number = $oldestInv->invoice_number;
                $supplier->oldest_invoice_date = $oldestInv->invoice_date;
                $supplier->oldest_due_date = $dueDate;
                $diff = Carbon::today()->diffInDays($dueDate, false);
                $supplier->max_overdue_days = $diff < 0 ? abs($diff) : 0;
            } else {
                $supplier->oldest_invoice_number = null;
                $supplier->oldest_invoice_date = null;
                $supplier->oldest_due_date = null;
                $supplier->max_overdue_days = 0;
            }

            return $supplier;
        });

        if ($onlyOutstanding) {
            $suppliers = $suppliers->filter(fn($s) => $s->total_payable > 0)->values();
        }

        $totalVendors = $suppliers->count();
        $totalAllPayable = $suppliers->sum('total_payable');
        $totalOpenInvoices = $suppliers->sum('open_invoices_count');

        return view('accounting.reports.payables-by-vendor', compact(
            'suppliers', 'totalVendors', 'totalAllPayable', 'totalOpenInvoices', 'search', 'onlyOutstanding'
        ));
    }

    /**
     * 12. Rekap Piutang by Customer
     */
    public function receivablesByCustomer(Request $request): View
    {
        $search = $request->input('q');
        $onlyOutstanding = $request->has('only_outstanding')
            ? $request->boolean('only_outstanding')
            : true;

        $query = Customer::with(['salesInvoices' => function ($q) {
            $q->whereNotIn('sales_invoices.status', ['paid', 'draft'])->with(['payments', 'items', 'debitNoteInvoices.debitNote', 'creditNoteInvoices.creditNote']);
        }]);

        if ($search) {
            $likeOperator = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOperator) {
                $q->where('name', $likeOperator, "%{$search}%")
                  ->orWhere('code', $likeOperator, "%{$search}%");
            });
        }

        $customers = $query->orderBy('name')->get()->map(function ($customer) {
            $openInvoices = $customer->salesInvoices->filter(fn($inv) => $inv->outstanding_amount > 0.01);
            $customer->open_invoices_count = $openInvoices->count();
            $customer->total_receivable = (float) $openInvoices->sum('outstanding_amount');

            $oldestInv = $openInvoices->sortBy('due_date')->first();
            if ($oldestInv) {
                $dueDate = Carbon::parse($oldestInv->due_date);
                $customer->oldest_invoice_number = $oldestInv->invoice_number;
                $customer->oldest_invoice_date = $oldestInv->invoice_date;
                $customer->oldest_due_date = $dueDate;
                $diff = Carbon::today()->diffInDays($dueDate, false);
                $customer->max_overdue_days = $diff < 0 ? abs($diff) : 0;
            } else {
                $customer->oldest_invoice_number = null;
                $customer->oldest_invoice_date = null;
                $customer->oldest_due_date = null;
                $customer->max_overdue_days = 0;
            }

            return $customer;
        });

        if ($onlyOutstanding) {
            $customers = $customers->filter(fn($c) => $c->total_receivable > 0)->values();
        }

        $totalCustomers = $customers->count();
        $totalAllReceivable = $customers->sum('total_receivable');
        $totalOpenInvoices = $customers->sum('open_invoices_count');

        return view('accounting.reports.receivables-by-customer', compact(
            'customers', 'totalCustomers', 'totalAllReceivable', 'totalOpenInvoices', 'search', 'onlyOutstanding'
        ));
    }

    /**
     * 13. Laporan Tagihan Piutang Akan Jatuh Tempo
     */
    public function receivablesUpcoming(Request $request): View
    {
        $days = (int) $request->input('days', 7);
        $search = $request->input('q');
        $today = Carbon::today();
        $targetDate = $today->copy()->addDays($days);

        $query = SalesInvoice::with(['salesOrder.customer', 'payments', 'items'])
            ->whereNotIn('status', ['paid', 'draft'])
            ->whereDate('due_date', '>=', $today)
            ->whereDate('due_date', '<=', $targetDate);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('salesOrder.customer', fn($c) => $c->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        $invoices = $query->orderBy('due_date', 'asc')
            ->get()
            ->map(function ($inv) use ($today) {
                $dueDate = Carbon::parse($inv->due_date);
                $diff = $today->diffInDays($dueDate, false);
                $inv->days_remaining = max(0, $diff);
                return $inv;
            })
            // Filter hanya tagihan yang masih ada sisa outstanding setelah memperhitungkan retur & pembayaran
            ->filter(fn($inv) => $inv->outstanding_amount > 0.01)
            ->values();

        $totalUpcomingAmount = (float) $invoices->sum('outstanding_amount');
        $totalUpcomingCount = $invoices->count();

        return view('accounting.reports.receivables-upcoming', compact(
            'invoices', 'days', 'search', 'totalUpcomingAmount', 'totalUpcomingCount'
        ));
    }

    /**
     * 14. Laporan Tagihan Hutang Akan Jatuh Tempo
     */
    public function payablesUpcoming(Request $request): View
    {
        $days = (int) $request->input('days', 7);
        $search = $request->input('q');
        $today = Carbon::today();
        $targetDate = $today->copy()->addDays($days);

        $query = PurchaseInvoice::with(['purchaseOrder.supplier', 'payments', 'items'])
            ->whereNotIn('status', ['paid', 'draft'])
            ->whereDate('due_date', '>=', $today)
            ->whereDate('due_date', '<=', $targetDate);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('purchaseOrder.supplier', fn($s) => $s->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        $invoices = $query->orderBy('due_date', 'asc')
            ->get()
            ->map(function ($inv) use ($today) {
                $dueDate = Carbon::parse($inv->due_date);
                $diff = $today->diffInDays($dueDate, false);
                $inv->days_remaining = max(0, $diff);
                return $inv;
            })
            // Filter hanya tagihan yang masih ada sisa outstanding setelah memperhitungkan retur & pembayaran
            ->filter(fn($inv) => $inv->outstanding_amount > 0.01)
            ->values();

        $totalUpcomingAmount = (float) $invoices->sum('outstanding_amount');
        $totalUpcomingCount = $invoices->count();

        return view('accounting.reports.payables-upcoming', compact(
            'invoices', 'days', 'search', 'totalUpcomingAmount', 'totalUpcomingCount'
        ));
    }

    /**
     * 15. Laporan Tren Laba Kotor (Gross Profit Trend & Breakdown)
     */
    public function grossProfit(Request $request): View
    {
        $periodMonths = (int) $request->input('period_months', 12);
        $startDate = Carbon::today()->subMonths($periodMonths)->startOfMonth();

        // Ambil semua item invoice penjualan yang terjadi sejak $startDate
        $items = SalesInvoiceItem::with(['salesInvoice', 'product.productCategory'])
            ->whereHas('salesInvoice', fn($q) => $q->whereDate('invoice_date', '>=', $startDate))
            ->get();

        // Siapkan struktur 12 bulan berurutan
        $monthlyMap = [];
        for ($i = $periodMonths - 1; $i >= 0; $i--) {
            $dt = Carbon::today()->subMonths($i);
            $key = $dt->format('Y-m');
            $monthlyMap[$key] = [
                'month_key'    => $key,
                'label'        => $dt->translatedFormat('M Y'),
                'revenue'      => 0,
                'cogs'         => 0,
                'gross_profit' => 0,
                'margin_pct'   => 0,
            ];
        }

        // Breakdown per Kategori Produk
        $categoryMap = [];

        foreach ($items as $item) {
            $invDate = $item->salesInvoice?->invoice_date;
            if (!$invDate) continue;

            $monthKey = Carbon::parse($invDate)->format('Y-m');

            // Hitung revenue bersih dan COGS bersih setelah memperhitungkan reversed_qty (retur penjualan)
            $qtyInvoiced = max(1, (int) $item->qty_invoiced);
            $reversedQty = min((int) $item->reversed_qty, $qtyInvoiced);
            $effectiveQty = max(0, $qtyInvoiced - $reversedQty);

            $unitPrice = (float) $item->unit_price;
            $unitCogs = (float) ($item->cogs_amount > 0 ? ($item->cogs_amount / $qtyInvoiced) : ($item->product?->purchase_price ?? 0));

            $netRevenue = $effectiveQty * $unitPrice;
            $netCogs = $effectiveQty * $unitCogs;
            $netProfit = $netRevenue - $netCogs;

            // Akumulasi bulanan
            if (isset($monthlyMap[$monthKey])) {
                $monthlyMap[$monthKey]['revenue'] += $netRevenue;
                $monthlyMap[$monthKey]['cogs'] += $netCogs;
                $monthlyMap[$monthKey]['gross_profit'] += $netProfit;
            }

            // Akumulasi kategori
            $catName = $item->product?->productCategory?->name ?? ($item->product?->category ?: 'Lain-lain / Tanpa Kategori');
            if (!isset($categoryMap[$catName])) {
                $categoryMap[$catName] = [
                    'name'         => $catName,
                    'revenue'      => 0,
                    'cogs'         => 0,
                    'gross_profit' => 0,
                    'margin_pct'   => 0,
                ];
            }
            $categoryMap[$catName]['revenue'] += $netRevenue;
            $categoryMap[$catName]['cogs'] += $netCogs;
            $categoryMap[$catName]['gross_profit'] += $netProfit;
        }

        // Hitung margin persentase bulanan
        $monthlyTrend = collect($monthlyMap)->map(function ($m) {
            $m['margin_pct'] = $m['revenue'] > 0 ? round(($m['gross_profit'] / $m['revenue']) * 100, 1) : 0;
            return (object) $m;
        })->values();

        // Hitung margin persentase kategori
        $categoryBreakdown = collect($categoryMap)->map(function ($c) {
            $c['margin_pct'] = $c['revenue'] > 0 ? round(($c['gross_profit'] / $c['revenue']) * 100, 1) : 0;
            return (object) $c;
        })->sortByDesc('gross_profit')->values();

        // Metrik Ringkasan (Executive KPI)
        $totalRevenue     = $monthlyTrend->sum('revenue');
        $totalCogs        = $monthlyTrend->sum('cogs');
        $totalGrossProfit = $monthlyTrend->sum('gross_profit');
        $avgMarginPct     = $totalRevenue > 0 ? round(($totalGrossProfit / $totalRevenue) * 100, 1) : 0;

        return view('accounting.reports.gross-profit', compact(
            'monthlyTrend', 'categoryBreakdown', 'periodMonths',
            'totalRevenue', 'totalCogs', 'totalGrossProfit', 'avgMarginPct'
        ));
    }
}
