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
     * Laporan General Journal (General Journal, General Ledger, Trial Balance)
     */
    public function generalJournal(Request $request): View
    {
        return view('accounting.reports.general-journal', $this->generalJournalData($request));
    }

    public function generalJournalPdf(Request $request)
    {
        $reportType = (string) $request->input('report_type', '');
        if (
            !$request->filled('date_from') ||
            !$request->filled('date_to') ||
            !in_array($reportType, ['general_journal', 'general_ledger', 'trial_balance'], true)
        ) {
            return redirect()->route('accounting.reports.general-journal')
                ->with('error', 'Silakan lengkapi Type dan Period terlebih dahulu.');
        }

        $data = $this->generalJournalData($request, true);
        $typeSlug = str_replace('_', '-', $data['reportType']);
        $filename = "Laporan-{$typeSlug}-{$data['dateFrom']}-sd-{$data['dateTo']}";

        return $this->streamPdf('pdf.accounting-general-journal', $data, $filename, 'a4', 'landscape');
    }

    public function generalJournalExcel(Request $request)
    {
        $reportType = (string) $request->input('report_type', '');
        if (
            !$request->filled('date_from') ||
            !$request->filled('date_to') ||
            !in_array($reportType, ['general_journal', 'general_ledger', 'trial_balance'], true)
        ) {
            return redirect()->route('accounting.reports.general-journal')
                ->with('error', 'Silakan lengkapi Type dan Period terlebih dahulu.');
        }

        $data = $this->generalJournalData($request, true);
        $typeSlug = str_replace('_', '-', $data['reportType']);
        $filename = "Laporan-{$typeSlug}-{$data['dateFrom']}-sd-{$data['dateTo']}.xls";

        $html = view('accounting.l_reports.general-journal-excel', $data)->render();

        return app(\App\Services\XlsxExportService::class)->downloadFromHtml($html, $filename, 'General Journal');
    }

    private function generalJournalData(Request $request, bool $forceLoad = false): array
    {
        $accounts   = ChartOfAccount::where('is_active', true)->orderBy('code')->get();
        $reportType = (string) $request->input('report_type', '');
        $dateFrom   = (string) $request->input('date_from', '');
        $dateTo     = (string) $request->input('date_to', '');
        $accountId  = (string) $request->input('chart_of_account_id', '');

        $validType = in_array($reportType, ['general_journal', 'general_ledger', 'trial_balance'], true);
        $hasViewed = ($forceLoad || $request->boolean('view')) && $validType && $dateFrom !== '' && $dateTo !== '';
        $selectedAccount = $accountId !== '' ? $accounts->firstWhere('id', (int) $accountId) : null;

        $baseData = [
            'hasViewed'        => $hasViewed,
            'accounts'         => $accounts,
            'reportType'       => $reportType,
            'dateFrom'         => $dateFrom,
            'dateTo'           => $dateTo,
            'accountId'        => $accountId,
            'entries'          => collect(),
            'selectedAccount'  => $selectedAccount,
            'openingBalance'   => 0.0,
            'ledgerLines'      => collect(),
            'ledgerGroups'     => collect(),
            'trialAccounts'    => collect(),
            'grandTotalDebit'  => 0.0,
            'grandTotalCredit' => 0.0,
            'isBalanced'       => true,
        ];

        if (!$hasViewed) {
            return $baseData;
        }

        if ($reportType === 'general_journal') {
            $entriesQuery = JournalEntry::with(['lines.chartOfAccount', 'creator'])
                ->where('status', 'posted')
                ->whereDate('entry_date', '>=', $dateFrom)
                ->whereDate('entry_date', '<=', $dateTo);

            if ($selectedAccount) {
                $entriesQuery->whereHas('lines', fn ($q) => $q->where('chart_of_account_id', $selectedAccount->id));
            }

            $entries = $entriesQuery
                ->orderBy('entry_date', 'asc')
                ->orderBy('id', 'asc')
                ->get()
                ->map(function ($entry) {
                    $entry->source_label = $this->resolveJournalSourceLabel($entry->reference_type);
                    return $entry;
                });

            $grandTotalDebit  = (float) $entries->sum(fn ($e) => $e->lines->sum('debit'));
            $grandTotalCredit = (float) $entries->sum(fn ($e) => $e->lines->sum('credit'));

            return array_merge($baseData, [
                'entries'          => $entries,
                'grandTotalDebit'  => $grandTotalDebit,
                'grandTotalCredit' => $grandTotalCredit,
                'isBalanced'       => abs($grandTotalDebit - $grandTotalCredit) < 0.01,
            ]);
        }

        if ($reportType === 'general_ledger') {
            $targetAccounts = $selectedAccount ? collect([$selectedAccount]) : $accounts;
            $targetIds = $targetAccounts->pluck('id');

            $openingMap = JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
                ->whereIn('journal_lines.chart_of_account_id', $targetIds)
                ->where('journal_entries.status', 'posted')
                ->whereDate('journal_entries.entry_date', '<', $dateFrom)
                ->selectRaw('journal_lines.chart_of_account_id, SUM(debit) as sum_debit, SUM(credit) as sum_credit')
                ->groupBy('journal_lines.chart_of_account_id')
                ->get()
                ->keyBy('chart_of_account_id');

            $periodLinesMap = JournalLine::with(['journalEntry', 'chartOfAccount'])
                ->join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
                ->whereIn('journal_lines.chart_of_account_id', $targetIds)
                ->where('journal_entries.status', 'posted')
                ->whereDate('journal_entries.entry_date', '>=', $dateFrom)
                ->whereDate('journal_entries.entry_date', '<=', $dateTo)
                ->orderBy('journal_entries.entry_date', 'asc')
                ->orderBy('journal_entries.id', 'asc')
                ->select('journal_lines.*')
                ->get()
                ->groupBy('chart_of_account_id');

            $ledgerGroups = collect();
            foreach ($targetAccounts as $acc) {
                $isAssetOrExpense = in_array($acc->type, ['asset', 'expense']);
                $openRow = $openingMap->get($acc->id);
                $openDebit = $openRow ? (float) $openRow->sum_debit : 0.0;
                $openCredit = $openRow ? (float) $openRow->sum_credit : 0.0;
                $openBal = $isAssetOrExpense ? ($openDebit - $openCredit) : ($openCredit - $openDebit);

                $rawLines = $periodLinesMap->get($acc->id, collect());

                // Jika mode semua akun, lewati akun yang benar-benar tidak punya saldo awal maupun mutasi
                if (!$selectedAccount && abs($openBal) < 0.01 && $rawLines->isEmpty()) {
                    continue;
                }

                $running = $openBal;
                $lines = $rawLines->map(function ($line) use (&$running, $isAssetOrExpense) {
                    $change = $isAssetOrExpense ? ($line->debit - $line->credit) : ($line->credit - $line->debit);
                    $running += $change;
                    $line->running_balance = $running;
                    return $line;
                });

                $ledgerGroups->push((object) [
                    'account'        => $acc,
                    'openingBalance' => $openBal,
                    'lines'          => $lines,
                    'totalDebit'     => (float) $lines->sum('debit'),
                    'totalCredit'    => (float) $lines->sum('credit'),
                    'endingBalance'  => $lines->isNotEmpty() ? (float) $lines->last()->running_balance : $openBal,
                ]);
            }

            $firstGroup = $ledgerGroups->first();

            return array_merge($baseData, [
                'openingBalance'   => $selectedAccount && $firstGroup ? $firstGroup->openingBalance : (float) $ledgerGroups->sum('openingBalance'),
                'ledgerLines'      => $selectedAccount && $firstGroup ? $firstGroup->lines : collect(),
                'ledgerGroups'     => $ledgerGroups,
                'grandTotalDebit'  => (float) $ledgerGroups->sum('totalDebit'),
                'grandTotalCredit' => (float) $ledgerGroups->sum('totalCredit'),
            ]);
        }

        // trial_balance
        $totalsQuery = JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '>=', $dateFrom)
            ->whereDate('journal_entries.entry_date', '<=', $dateTo);

        if ($selectedAccount) {
            $totalsQuery->where('journal_lines.chart_of_account_id', $selectedAccount->id);
        }

        $totals = $totalsQuery
            ->selectRaw('chart_of_account_id, SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->groupBy('chart_of_account_id')
            ->get()
            ->keyBy('chart_of_account_id');

        $targetAccounts = $selectedAccount ? collect([$selectedAccount]) : $accounts;

        $trialAccounts = $targetAccounts->map(function ($acc) use ($totals) {
            $clone = clone $acc;
            $t = $totals->get($clone->id);
            $clone->total_debit  = $t ? (float) $t->total_debit : 0.0;
            $clone->total_credit = $t ? (float) $t->total_credit : 0.0;
            return $clone;
        });

        $grandTotalDebit  = (float) $trialAccounts->sum('total_debit');
        $grandTotalCredit = (float) $trialAccounts->sum('total_credit');

        return array_merge($baseData, [
            'trialAccounts'    => $trialAccounts,
            'grandTotalDebit'  => $grandTotalDebit,
            'grandTotalCredit' => $grandTotalCredit,
            'isBalanced'       => abs($grandTotalDebit - $grandTotalCredit) < 0.01,
        ]);
    }

    private function resolveJournalSourceLabel(?string $referenceType): string
    {
        if (!$referenceType) {
            return 'Memorial Jurnal';
        }

        return match ($referenceType) {
            SalesInvoice::class      => 'Faktur Penjualan',
            \App\Models\Delivery::class => 'Surat Jalan',
            SalesPayment::class      => 'Pembayaran Piutang',
            SalesReturn::class       => 'Retur Penjualan',
            PurchaseInvoice::class   => 'Faktur Pembelian',
            \App\Models\GoodsReceipt::class => 'Penerimaan Barang',
            PurchasePayment::class   => 'Pembayaran Hutang',
            PurchaseReturn::class    => 'Retur Pembelian',
            CashBankReceipt::class   => 'Cash Bank Receipt',
            CashBankExpense::class   => 'Cash Bank Expense',
            DebitNote::class         => 'Debet Note',
            CreditNote::class        => 'Kredit Note',
            StockDisposition::class  => 'Disposisi Stok',
            'OpeningBalance'         => 'Saldo Awal',
            \App\Models\StockOpname::class     => 'Stock Adjustment',
            \App\Models\StockOpnameItem::class => 'Stock Adjustment',
            \App\Models\StockMovement::class   => 'Mutasi Stok',
            \App\Models\FixedAsset::class      => 'Aset Tetap',
            default                  => class_basename($referenceType),
        };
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

        return app(\App\Services\XlsxExportService::class)->downloadFromHtml($html, $filename, 'Cash Flow');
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

        return app(\App\Services\XlsxExportService::class)->downloadFromHtml($html, $filename, 'Cash Forecast');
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
        $reportType = strtoupper((string) $request->input('report_type', ''));
        if (!in_array($reportType, ['SUMMARY', 'DETAIL'], true)) {
            return redirect()->route('accounting.reports.receivables')
                ->with('error', 'Silakan pilih Type (SUMMARY / DETAIL) terlebih dahulu.');
        }

        $data = $this->receivablesData($request, true);
        $filename = 'Laporan-Umur-Piutang-' . $data['reportType'] . '-' . date('Y-m-d');

        return $this->streamPdf('pdf.accounting-receivables', $data, $filename, 'a4', 'landscape');
    }

    public function receivablesExcel(Request $request)
    {
        $reportType = strtoupper((string) $request->input('report_type', ''));
        if (!in_array($reportType, ['SUMMARY', 'DETAIL'], true)) {
            return redirect()->route('accounting.reports.receivables')
                ->with('error', 'Silakan pilih Type (SUMMARY / DETAIL) terlebih dahulu.');
        }

        $data = $this->receivablesData($request, true);
        $filename = 'Laporan-Umur-Piutang-' . $data['reportType'] . '-' . date('Y-m-d') . '.xls';

        $html = view('accounting.l_reports.receivables-excel', $data)->render();

        return app(\App\Services\XlsxExportService::class)->downloadFromHtml($html, $filename, 'Piutang');
    }

    private function receivablesData(Request $request, bool $forceLoad = false): array
    {
        $reportType  = strtoupper((string) $request->input('report_type', ''));
        $customerId  = (string) $request->input('customer_id', '');
        $agingBucket = (string) $request->input('aging_bucket', 'ALL');
        if ($agingBucket === '') {
            $agingBucket = 'ALL';
        }

        $validTypes   = ['SUMMARY', 'DETAIL'];
        $validBuckets = ['ALL', 'current', '1_30', '31_60', '61_90', 'over_90'];
        if (!in_array($agingBucket, $validBuckets, true)) {
            $agingBucket = 'ALL';
        }

        $hasViewed = ($forceLoad || $request->boolean('view')) && in_array($reportType, $validTypes, true);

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
                'reportType'           => $reportType,
                'customerId'           => $customerId,
                'agingBucket'          => $agingBucket,
                'customers'            => $customers,
                'selectedCustomerName' => $selectedCustomerName,
                'selectedBucketLabel'  => $selectedBucketLabel,
                'openInvoices'         => collect(),
                'summaryRows'          => collect(),
                'totalBilled'          => 0.0,
                'totalReceived'        => 0.0,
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
            $query->whereHas('salesOrder', fn ($q) => $q->where('customer_id', (int) $customerId));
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
            ->filter(fn ($inv) => $inv->outstanding_amount > 0.01);

        if ($agingBucket !== 'ALL') {
            $openInvoices = $openInvoices->filter(fn ($inv) => $inv->aging_bucket === $agingBucket);
        }

        $openInvoices = $openInvoices->sortByDesc('days_overdue')->values();

        $summaryRows = $openInvoices
            ->groupBy(fn ($inv) => $inv->salesOrder?->customer_id ?? 0)
            ->map(function ($group) {
                $customer = $group->first()->salesOrder?->customer;
                return (object) [
                    'customer_id'      => $customer?->id,
                    'customer_code'    => $customer?->code ?? '-',
                    'customer_name'    => $customer?->name ?? 'Pelanggan Umum',
                    'invoice_count'    => $group->count(),
                    'total_billed'     => (float) $group->sum('total_paid') + (float) $group->sum('outstanding_amount'),
                    'total_received'   => (float) $group->sum('total_paid'),
                    'total_receivable' => (float) $group->sum('outstanding_amount'),
                    'bucket_current'   => (float) $group->where('aging_bucket', 'current')->sum('outstanding_amount'),
                    'bucket_1_30'      => (float) $group->where('aging_bucket', '1_30')->sum('outstanding_amount'),
                    'bucket_31_60'     => (float) $group->where('aging_bucket', '31_60')->sum('outstanding_amount'),
                    'bucket_61_90'     => (float) $group->where('aging_bucket', '61_90')->sum('outstanding_amount'),
                    'bucket_over_90'   => (float) $group->where('aging_bucket', 'over_90')->sum('outstanding_amount'),
                    'invoices'         => $group->sortBy('invoice_date')->values(),
                ];
            })
            ->sortBy('customer_name')
            ->values();

        $totalReceived    = (float) $openInvoices->sum('total_paid');
        $totalOutstanding = (float) $openInvoices->sum('outstanding_amount');
        $totalBilled      = $totalReceived + $totalOutstanding;
        $bucketCurrent    = (float) $openInvoices->where('aging_bucket', 'current')->sum('outstanding_amount');
        $bucket1to30      = (float) $openInvoices->where('aging_bucket', '1_30')->sum('outstanding_amount');
        $bucket31to60     = (float) $openInvoices->where('aging_bucket', '31_60')->sum('outstanding_amount');
        $bucket61to90     = (float) $openInvoices->where('aging_bucket', '61_90')->sum('outstanding_amount');
        $bucketOver90     = (float) $openInvoices->where('aging_bucket', 'over_90')->sum('outstanding_amount');

        return compact(
            'hasViewed', 'reportType', 'customerId', 'agingBucket', 'customers',
            'selectedCustomerName', 'selectedBucketLabel',
            'openInvoices', 'summaryRows', 'totalBilled', 'totalReceived', 'totalOutstanding',
            'bucketCurrent', 'bucket1to30', 'bucket31to60', 'bucket61to90', 'bucketOver90'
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
        $reportType = strtoupper((string) $request->input('report_type', ''));
        if (!in_array($reportType, ['SUMMARY', 'DETAIL'], true)) {
            return redirect()->route('accounting.reports.payables')
                ->with('error', 'Silakan pilih Type (SUMMARY / DETAIL) terlebih dahulu.');
        }

        $data = $this->payablesData($request, true);
        $filename = 'Laporan-Umur-Hutang-' . $data['reportType'] . '-' . date('Y-m-d');

        return $this->streamPdf('pdf.accounting-payables', $data, $filename, 'a4', 'landscape');
    }

    public function payablesExcel(Request $request)
    {
        $reportType = strtoupper((string) $request->input('report_type', ''));
        if (!in_array($reportType, ['SUMMARY', 'DETAIL'], true)) {
            return redirect()->route('accounting.reports.payables')
                ->with('error', 'Silakan pilih Type (SUMMARY / DETAIL) terlebih dahulu.');
        }

        $data = $this->payablesData($request, true);
        $filename = 'Laporan-Umur-Hutang-' . $data['reportType'] . '-' . date('Y-m-d') . '.xls';

        $html = view('accounting.l_reports.payables-excel', $data)->render();

        return app(\App\Services\XlsxExportService::class)->downloadFromHtml($html, $filename, 'Hutang');
    }

    private function payablesData(Request $request, bool $forceLoad = false): array
    {
        $reportType  = strtoupper((string) $request->input('report_type', ''));
        $supplierId  = (string) $request->input('supplier_id', '');
        $agingBucket = (string) $request->input('aging_bucket', 'ALL');
        if ($agingBucket === '') {
            $agingBucket = 'ALL';
        }

        $validTypes   = ['SUMMARY', 'DETAIL'];
        $validBuckets = ['ALL', 'current', '1_30', '31_60', '61_90', 'over_90'];
        if (!in_array($agingBucket, $validBuckets, true)) {
            $agingBucket = 'ALL';
        }

        $hasViewed = ($forceLoad || $request->boolean('view')) && in_array($reportType, $validTypes, true);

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
                'reportType'           => $reportType,
                'supplierId'           => $supplierId,
                'agingBucket'          => $agingBucket,
                'suppliers'            => $suppliers,
                'selectedSupplierName' => $selectedSupplierName,
                'selectedBucketLabel'  => $selectedBucketLabel,
                'openInvoices'         => collect(),
                'summaryRows'          => collect(),
                'totalBilled'          => 0.0,
                'totalPaid'            => 0.0,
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
            $query->whereHas('purchaseOrder', fn ($q) => $q->where('supplier_id', (int) $supplierId));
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
            ->filter(fn ($inv) => $inv->outstanding_amount > 0.01);

        if ($agingBucket !== 'ALL') {
            $openInvoices = $openInvoices->filter(fn ($inv) => $inv->aging_bucket === $agingBucket);
        }

        $openInvoices = $openInvoices->sortByDesc('days_overdue')->values();

        $summaryRows = $openInvoices
            ->groupBy(fn ($inv) => $inv->purchaseOrder?->supplier_id ?? 0)
            ->map(function ($group) {
                $supplier = $group->first()->purchaseOrder?->supplier;
                return (object) [
                    'supplier_id'    => $supplier?->id,
                    'supplier_code'  => $supplier?->code ?? '-',
                    'supplier_name'  => $supplier?->name ?? 'Supplier Umum',
                    'invoice_count'  => $group->count(),
                    'total_billed'   => (float) $group->sum('total_paid') + (float) $group->sum('outstanding_amount'),
                    'total_paid'     => (float) $group->sum('total_paid'),
                    'total_payable'  => (float) $group->sum('outstanding_amount'),
                    'bucket_current' => (float) $group->where('aging_bucket', 'current')->sum('outstanding_amount'),
                    'bucket_1_30'    => (float) $group->where('aging_bucket', '1_30')->sum('outstanding_amount'),
                    'bucket_31_60'   => (float) $group->where('aging_bucket', '31_60')->sum('outstanding_amount'),
                    'bucket_61_90'   => (float) $group->where('aging_bucket', '61_90')->sum('outstanding_amount'),
                    'bucket_over_90' => (float) $group->where('aging_bucket', 'over_90')->sum('outstanding_amount'),
                    'invoices'       => $group->sortBy('invoice_date')->values(),
                ];
            })
            ->sortBy('supplier_name')
            ->values();

        $totalPaid        = (float) $openInvoices->sum('total_paid');
        $totalOutstanding = (float) $openInvoices->sum('outstanding_amount');
        $totalBilled      = $totalPaid + $totalOutstanding;
        $bucketCurrent    = (float) $openInvoices->where('aging_bucket', 'current')->sum('outstanding_amount');
        $bucket1to30      = (float) $openInvoices->where('aging_bucket', '1_30')->sum('outstanding_amount');
        $bucket31to60     = (float) $openInvoices->where('aging_bucket', '31_60')->sum('outstanding_amount');
        $bucket61to90     = (float) $openInvoices->where('aging_bucket', '61_90')->sum('outstanding_amount');
        $bucketOver90     = (float) $openInvoices->where('aging_bucket', 'over_90')->sum('outstanding_amount');

        return compact(
            'hasViewed', 'reportType', 'supplierId', 'agingBucket', 'suppliers',
            'selectedSupplierName', 'selectedBucketLabel',
            'openInvoices', 'summaryRows', 'totalBilled', 'totalPaid', 'totalOutstanding',
            'bucketCurrent', 'bucket1to30', 'bucket31to60', 'bucket61to90', 'bucketOver90'
        );
    }

    /**
     * 6. Laporan Laba / Rugi (Profit & Loss)
     */
    public function profitLoss(Request $request): View
    {
        return view('accounting.reports.profit-loss', $this->profitLossData($request));
    }

    public function profitLossPdf(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('accounting.reports.profit-loss')
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->profitLossData($request, true);
        $filename = "Laporan-Laba-Rugi-{$data['dateFrom']}-sd-{$data['dateTo']}";

        return $this->streamPdf('pdf.accounting-profit-loss', $data, $filename, 'a4', 'portrait');
    }

    public function profitLossExcel(Request $request)
    {
        if (!$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('accounting.reports.profit-loss')
                ->with('error', 'Silakan isi Tanggal Mulai dan Tanggal Akhir terlebih dahulu.');
        }

        $data = $this->profitLossData($request, true);
        $filename = "Laporan-Laba-Rugi-{$data['dateFrom']}-sd-{$data['dateTo']}.xlsx";
        $html = view('accounting.reports.profit-loss-excel', $data)->render();

        return app(XlsxExportService::class)->downloadFromHtml($html, $filename, 'Laba Rugi');
    }

    private function profitLossData(Request $request, bool $forceLoad = false): array
    {
        $dateFrom = (string) $request->input('date_from', '');
        $dateTo   = (string) $request->input('date_to', '');
        $hasViewed = $forceLoad || ($request->boolean('view') && $dateFrom !== '' && $dateTo !== '');

        if (!$hasViewed) {
            return [
                'hasViewed'             => false,
                'dateFrom'              => $dateFrom,
                'dateTo'                => $dateTo,
                'salesRevenue'          => 0.0,
                'salesReturn'           => 0.0,
                'salesDiscount'         => 0.0,
                'rejectRevenue'         => 0.0,
                'otherRevenue'          => 0.0,
                'netRevenue'            => 0.0,
                'cogsNormal'            => 0.0,
                'cogsReject'            => 0.0,
                'totalCogs'             => 0.0,
                'grossProfit'           => 0.0,
                'damagedExpense'        => 0.0,
                'purchaseReturn'        => 0.0,
                'otherExpenses'         => 0.0,
                'totalOperatingExpense' => 0.0,
                'netProfit'             => 0.0,
            ];
        }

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
        $salesRevenue   = $lines->has('4-1100') ? (float) ($lines->get('4-1100')->total_credit - $lines->get('4-1100')->total_debit) : 0.0;
        $salesReturn    = $lines->has('4-1200') ? (float) ($lines->get('4-1200')->total_debit - $lines->get('4-1200')->total_credit) : 0.0;
        $salesDiscount  = $lines->has('4-1300') ? (float) ($lines->get('4-1300')->total_debit - $lines->get('4-1300')->total_credit) : 0.0;
        $rejectRevenue  = $lines->has('4-1400') ? (float) ($lines->get('4-1400')->total_credit - $lines->get('4-1400')->total_debit) : 0.0;
        $otherRevenue   = $lines->has('4-9100') ? (float) ($lines->get('4-9100')->total_credit - $lines->get('4-9100')->total_debit) : 0.0;

        $netRevenue     = ($salesRevenue + $rejectRevenue + $otherRevenue) - ($salesReturn + $salesDiscount);

        // COGS Breakdown
        $cogsNormal     = $lines->has('5-1100') ? (float) ($lines->get('5-1100')->total_debit - $lines->get('5-1100')->total_credit) : 0.0;
        $cogsReject     = $lines->has('5-1400') ? (float) ($lines->get('5-1400')->total_debit - $lines->get('5-1400')->total_credit) : 0.0;
        $totalCogs      = $cogsNormal + $cogsReject;

        $grossProfit    = $netRevenue - $totalCogs;

        // Operating Expenses Breakdown
        $damagedExpense = $lines->has('5-1300') ? (float) ($lines->get('5-1300')->total_debit - $lines->get('5-1300')->total_credit) : 0.0;
        $purchaseReturn = $lines->has('5-1200') ? (float) ($lines->get('5-1200')->total_credit - $lines->get('5-1200')->total_debit) : 0.0;

        $otherExpenses  = (float) $lines->filter(fn($l) => str_starts_with($l->code, '5-2') || str_starts_with($l->code, '5-9'))
            ->sum(fn($l) => $l->total_debit - $l->total_credit);

        $totalOperatingExpense = $damagedExpense + $otherExpenses - $purchaseReturn;
        $netProfit              = $grossProfit - $totalOperatingExpense;

        return compact(
            'hasViewed', 'dateFrom', 'dateTo', 'salesRevenue', 'salesReturn', 'salesDiscount',
            'rejectRevenue', 'otherRevenue', 'netRevenue', 'cogsNormal', 'cogsReject',
            'totalCogs', 'grossProfit', 'damagedExpense', 'purchaseReturn', 'otherExpenses',
            'totalOperatingExpense', 'netProfit'
        );
    }

    /**
     * 7. Laporan Neraca / Balance Sheet
     */
    public function balanceSheet(Request $request): View
    {
        return view('accounting.reports.balance-sheet', $this->balanceSheetData($request));
    }

    public function balanceSheetPdf(Request $request)
    {
        if (!$request->filled('as_of_date')) {
            return redirect()->route('accounting.reports.balance-sheet')
                ->with('error', 'Silakan isi Per Tanggal (As of Date) terlebih dahulu.');
        }

        $data = $this->balanceSheetData($request, true);
        $filename = "Laporan-Neraca-{$data['asOfDate']}";

        return $this->streamPdf('pdf.accounting-balance-sheet', $data, $filename, 'a4', 'portrait');
    }

    public function balanceSheetExcel(Request $request)
    {
        if (!$request->filled('as_of_date')) {
            return redirect()->route('accounting.reports.balance-sheet')
                ->with('error', 'Silakan isi Per Tanggal (As of Date) terlebih dahulu.');
        }

        $data = $this->balanceSheetData($request, true);
        $filename = "Laporan-Neraca-{$data['asOfDate']}.xlsx";
        $html = view('accounting.reports.balance-sheet-excel', $data)->render();

        return app(XlsxExportService::class)->downloadFromHtml($html, $filename, 'Laporan Neraca');
    }

    private function balanceSheetData(Request $request, bool $forceLoad = false): array
    {
        $asOfDate = (string) $request->input('as_of_date', '');
        $showZero = $request->boolean('show_zero', false);
        $hasViewed = $forceLoad || ($request->boolean('view') && $asOfDate !== '');

        if (!$hasViewed) {
            return [
                'hasViewed'                 => false,
                'asOfDate'                  => $asOfDate,
                'showZero'                  => $showZero,
                'assets'                    => collect(),
                'totalAssets'               => 0.0,
                'liabilities'               => collect(),
                'totalLiabilities'          => 0.0,
                'equities'                  => collect(),
                'ownerCapital'              => 0.0,
                'retainedEarnings'          => 0.0,
                'currentProfit'             => 0.0,
                'totalEquity'               => 0.0,
                'totalLiabilitiesAndEquity' => 0.0,
                'difference'                => 0.0,
                'isBalanced'                => true,
                'unbalancedEntries'         => collect(),
                'postedEntryCount'          => 0,
            ];
        }

        // Posted Lines up to as_of_date dikelompokkan per chart_of_account_id agar tidak bentrok jika ada kode sama
        $linesByAccountId = JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('chart_of_accounts', 'journal_lines.chart_of_account_id', '=', 'chart_of_accounts.id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '<=', $asOfDate)
            ->selectRaw('journal_lines.chart_of_account_id, chart_of_accounts.code, chart_of_accounts.name, chart_of_accounts.type, SUM(journal_lines.debit) as total_debit, SUM(journal_lines.credit) as total_credit')
            ->groupBy('journal_lines.chart_of_account_id', 'chart_of_accounts.code', 'chart_of_accounts.name', 'chart_of_accounts.type')
            ->get()
            ->keyBy('chart_of_account_id');

        $postedAccountIds = $linesByAccountId->keys()->all();

        $loadTypeAccounts = function (string $type) use ($postedAccountIds) {
            return ChartOfAccount::where('type', $type)
                ->where(function ($q) use ($postedAccountIds) {
                    $q->where('is_active', true);
                    if (!empty($postedAccountIds)) {
                        $q->orWhereIn('id', $postedAccountIds);
                    }
                })
                ->orderBy('code')
                ->orderBy('id')
                ->get();
        };

        // --- ASET (Dinamis seluruh CoA tipe asset, termasuk akun non-aktif yang masih memiliki saldo historis) ---
        $allAssets = $loadTypeAccounts('asset')->map(function ($acc) use ($linesByAccountId) {
            $l      = $linesByAccountId->get($acc->id);
            $debit  = $l ? (float) $l->total_debit : 0.0;
            $credit = $l ? (float) $l->total_credit : 0.0;

            // Akun kontra aset (mis. Akumulasi Penyusutan) bersaldo kredit -> debit - credit bernilai negatif (mengurangi total aset)
            $isContra = ($acc->normal_balance === 'credit' || str_starts_with((string) $acc->code, '1-2900') || str_starts_with((string) $acc->code, '103'));
            $balance  = round($debit - $credit, 2);

            return [
                'id'        => $acc->id,
                'code'      => $acc->code,
                'name'      => $acc->name,
                'balance'   => $balance,
                'is_contra' => $isContra,
                'is_active' => (bool) $acc->is_active,
            ];
        });
        $totalAssets = round((float) $allAssets->sum('balance'), 2);
        $assets = $showZero
            ? $allAssets->values()
            : $allAssets->filter(fn ($row) => abs($row['balance']) >= 0.01)->values();

        // --- KEWAJIBAN (Dinamis seluruh CoA tipe liability) ---
        $allLiabilities = $loadTypeAccounts('liability')->map(function ($acc) use ($linesByAccountId) {
            $l      = $linesByAccountId->get($acc->id);
            $debit  = $l ? (float) $l->total_debit : 0.0;
            $credit = $l ? (float) $l->total_credit : 0.0;

            return [
                'id'        => $acc->id,
                'code'      => $acc->code,
                'name'      => $acc->name,
                'balance'   => round($credit - $debit, 2),
                'is_active' => (bool) $acc->is_active,
            ];
        });
        $totalLiabilities = round((float) $allLiabilities->sum('balance'), 2);
        $liabilities = $showZero
            ? $allLiabilities->values()
            : $allLiabilities->filter(fn ($row) => abs($row['balance']) >= 0.01)->values();

        // --- EKUITAS (Dinamis seluruh CoA tipe equity: mendukung format 3-xxxx maupun SGF 3xx) ---
        $allEquities = $loadTypeAccounts('equity')->map(function ($acc) use ($linesByAccountId) {
            $l      = $linesByAccountId->get($acc->id);
            $debit  = $l ? (float) $l->total_debit : 0.0;
            $credit = $l ? (float) $l->total_credit : 0.0;

            return [
                'id'        => $acc->id,
                'code'      => $acc->code,
                'name'      => $acc->name,
                'balance'   => round($credit - $debit, 2),
                'is_active' => (bool) $acc->is_active,
            ];
        });
        $equities = $showZero
            ? $allEquities->values()
            : $allEquities->filter(fn ($row) => abs($row['balance']) >= 0.01)->values();

        // Kompatibilitas variabel lama untuk test/referensi eksisting
        $ownerCapital = round((float) $allEquities
            ->filter(fn ($row) => in_array($row['code'], ['3-1100', '301'], true))
            ->sum('balance'), 2);
        $retainedEarnings = round((float) $allEquities
            ->filter(fn ($row) => in_array($row['code'], ['3-1200', '303'], true))
            ->sum('balance'), 2);

        // Laba / Rugi Berjalan Kumulatif (sampai as_of_date)
        $totalRevenue = round((float) $linesByAccountId->filter(fn ($l) => $l->type === 'revenue')
            ->sum(fn ($l) => (float) $l->total_credit - (float) $l->total_debit), 2);
        $totalExpense = round((float) $linesByAccountId->filter(fn ($l) => $l->type === 'expense')
            ->sum(fn ($l) => (float) $l->total_debit - (float) $l->total_credit), 2);

        $currentProfit = round($totalRevenue - $totalExpense, 2);

        $totalEquityAccounts       = round((float) $allEquities->sum('balance'), 2);
        $totalEquity               = round($totalEquityAccounts + $currentProfit, 2);
        $totalLiabilitiesAndEquity = round($totalLiabilities + $totalEquity, 2);
        $difference                = round($totalAssets - $totalLiabilitiesAndEquity, 2);
        $isBalanced                = abs($difference) < 0.01;

        // Audit integritas: deteksi jurnal posted yang tidak seimbang hingga as_of_date
        $unbalancedEntries = JournalEntry::join('journal_lines', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '<=', $asOfDate)
            ->groupBy('journal_entries.id', 'journal_entries.entry_number', 'journal_entries.entry_date')
            ->selectRaw('journal_entries.id, journal_entries.entry_number, journal_entries.entry_date, SUM(journal_lines.debit) as sum_debit, SUM(journal_lines.credit) as sum_credit')
            ->havingRaw('ABS(SUM(journal_lines.debit) - SUM(journal_lines.credit)) >= 0.01')
            ->orderBy('journal_entries.entry_date')
            ->limit(20)
            ->get();

        $postedEntryCount = JournalEntry::where('status', 'posted')
            ->whereDate('entry_date', '<=', $asOfDate)
            ->count();

        return compact(
            'hasViewed', 'asOfDate', 'showZero', 'assets', 'totalAssets', 'liabilities', 'totalLiabilities',
            'equities', 'ownerCapital', 'retainedEarnings', 'currentProfit', 'totalEquity',
            'totalLiabilitiesAndEquity', 'difference', 'isBalanced', 'unbalancedEntries', 'postedEntryCount'
        );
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
        return view('accounting.reports.payables-by-vendor', $this->payablesByVendorData($request));
    }

    public function payablesByVendorPdf(Request $request)
    {
        if (!in_array((string) $request->input('scope', ''), ['outstanding', 'all'], true) || !$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('accounting.reports.payables-by-vendor')
                ->with('error', 'Silakan pilih Status Saldo dan Periode terlebih dahulu.');
        }

        $data = $this->payablesByVendorData($request, true);
        $filename = "Laporan-Rekap-Hutang-Vendor-{$data['dateFrom']}-sd-{$data['dateTo']}";

        return $this->streamPdf('pdf.accounting-payables-by-vendor', $data, $filename, 'a4', 'landscape');
    }

    public function payablesByVendorExcel(Request $request)
    {
        if (!in_array((string) $request->input('scope', ''), ['outstanding', 'all'], true) || !$request->filled('date_from') || !$request->filled('date_to')) {
            return redirect()->route('accounting.reports.payables-by-vendor')
                ->with('error', 'Silakan pilih Status Saldo dan Periode terlebih dahulu.');
        }

        $data = $this->payablesByVendorData($request, true);
        $filename = "Laporan-Rekap-Hutang-Vendor-{$data['dateFrom']}-sd-{$data['dateTo']}.xlsx";

        $html = view('accounting.l_reports.payables-by-vendor-excel', $data)->render();

        return app(\App\Services\XlsxExportService::class)->downloadFromHtml($html, $filename, 'Hutang per Supplier');
    }

    private function payablesByVendorData(Request $request, bool $forceLoad = false): array
    {
        $allSuppliers = Supplier::orderBy('name')->get(['id', 'code', 'name']);
        $supplierId   = (string) $request->input('supplier_id', '');
        $scope        = (string) $request->input('scope', '');
        $dateFrom     = (string) $request->input('date_from', '');
        $dateTo       = (string) $request->input('date_to', '');
        $validScope   = in_array($scope, ['outstanding', 'all'], true);
        $hasViewed    = ($forceLoad || $request->boolean('view')) && $validScope && $dateFrom !== '' && $dateTo !== '';

        $selectedSupplier = $supplierId !== '' ? $allSuppliers->firstWhere('id', (int) $supplierId) : null;
        $scopeLabel = match ($scope) {
            'outstanding' => 'Hanya Sisa Hutang (> 0)',
            'all'         => 'Semua Vendor (Termasuk Lunas)',
            default       => '',
        };

        if (!$hasViewed) {
            return [
                'hasViewed'            => false,
                'allSuppliers'         => $allSuppliers,
                'supplierId'           => $supplierId,
                'selectedSupplier'     => $selectedSupplier,
                'scope'                => $scope,
                'scopeLabel'           => $scopeLabel,
                'dateFrom'             => $dateFrom,
                'dateTo'               => $dateTo,
                'suppliers'            => collect(),
                'totalVendors'         => 0,
                'totalAllPayable'      => 0.0,
                'totalOpenInvoices'    => 0,
                'overduePayableAmount' => 0.0,
                'overdueInvoicesCount' => 0,
            ];
        }

        $asOfCarbon = Carbon::parse($dateTo)->startOfDay();

        $query = Supplier::with(['purchaseInvoices' => function ($q) use ($dateFrom, $dateTo) {
            $q->where('purchase_invoices.status', '!=', 'draft')
              ->whereDate('purchase_invoices.invoice_date', '>=', $dateFrom)
              ->whereDate('purchase_invoices.invoice_date', '<=', $dateTo)
              ->with(['payments', 'items', 'debitNoteInvoices.debitNote', 'creditNoteInvoices.creditNote']);
        }]);

        if ($selectedSupplier) {
            $query->where('id', $selectedSupplier->id);
        }

        $overduePayableAmount = 0.0;
        $overdueInvoicesCount = 0;

        $suppliers = $query->orderBy('name')->get()->map(function ($supplier) use ($dateTo, $asOfCarbon, &$overduePayableAmount, &$overdueInvoicesCount) {
            $openInvoices = $supplier->purchaseInvoices->map(function ($inv) use ($dateTo) {
                $paidAsOf = (float) $inv->payments
                    ->filter(fn ($p) => $p->status !== \App\Enums\PaymentStatus::Draft && ($p->payment_date?->toDateString() ?? '') <= $dateTo)
                    ->sum('amount');
                $dnAsOf = (float) $inv->debitNoteInvoices
                    ->filter(fn ($dni) => $dni->debitNote && $dni->debitNote->status === 'posted' && ($dni->debitNote->dn_date?->toDateString() ?? '') <= $dateTo)
                    ->sum('dn_amount');
                $cnAsOf = (float) $inv->creditNoteInvoices
                    ->filter(fn ($cni) => $cni->creditNote && $cni->creditNote->status === 'posted' && ($cni->creditNote->cn_date?->toDateString() ?? '') <= $dateTo)
                    ->sum('cn_amount');

                $inv->as_of_outstanding = max(0, round((float) $inv->effective_total_amount - $paidAsOf - $dnAsOf - $cnAsOf, 2));
                return $inv;
            })->filter(fn ($inv) => $inv->as_of_outstanding > 0.01);

            $supplier->open_invoices_count = $openInvoices->count();
            $supplier->total_payable       = (float) $openInvoices->sum('as_of_outstanding');

            $overdueInvs = $openInvoices->filter(fn ($inv) => Carbon::parse($inv->due_date)->lt($asOfCarbon));
            $overduePayableAmount += (float) $overdueInvs->sum('as_of_outstanding');
            $overdueInvoicesCount += $overdueInvs->count();

            $oldestInv = $openInvoices->sortBy('due_date')->first();
            if ($oldestInv) {
                $dueDate = Carbon::parse($oldestInv->due_date);
                $supplier->oldest_invoice_number = $oldestInv->invoice_number;
                $supplier->oldest_invoice_date   = $oldestInv->invoice_date;
                $supplier->oldest_due_date       = $dueDate;
                $diff = $asOfCarbon->diffInDays($dueDate, false);
                $supplier->max_overdue_days = $diff < 0 ? abs($diff) : 0;
            } else {
                $supplier->oldest_invoice_number = null;
                $supplier->oldest_invoice_date   = null;
                $supplier->oldest_due_date       = null;
                $supplier->max_overdue_days      = 0;
            }

            return $supplier;
        });

        if ($scope === 'outstanding') {
            $suppliers = $suppliers->filter(fn ($s) => $s->total_payable > 0)->values();
        }

        return [
            'hasViewed'            => true,
            'allSuppliers'         => $allSuppliers,
            'supplierId'           => $supplierId,
            'selectedSupplier'     => $selectedSupplier,
            'scope'                => $scope,
            'scopeLabel'           => $scopeLabel,
            'dateFrom'             => $dateFrom,
            'dateTo'               => $dateTo,
            'suppliers'            => $suppliers,
            'totalVendors'         => $suppliers->count(),
            'totalAllPayable'      => (float) $suppliers->sum('total_payable'),
            'totalOpenInvoices'    => (int) $suppliers->sum('open_invoices_count'),
            'overduePayableAmount' => $overduePayableAmount,
            'overdueInvoicesCount' => $overdueInvoicesCount,
        ];
    }

    /**
     * 12. Rekap Piutang by Customer
     */
    public function receivablesByCustomer(Request $request): View
    {
        return view('accounting.reports.receivables-by-customer', $this->receivablesByCustomerData($request));
    }

    public function receivablesByCustomerPdf(Request $request)
    {
        if (!in_array((string) $request->input('scope', ''), ['outstanding', 'all'], true)) {
            return redirect()->route('accounting.reports.receivables-by-customer')
                ->with('error', 'Silakan pilih Status Saldo terlebih dahulu.');
        }

        $data = $this->receivablesByCustomerData($request, true);
        $filename = 'Laporan-Rekap-Piutang-Customer-' . date('Y-m-d');

        return $this->streamPdf('pdf.accounting-receivables-by-customer', $data, $filename, 'a4', 'landscape');
    }

    public function receivablesByCustomerExcel(Request $request)
    {
        if (!in_array((string) $request->input('scope', ''), ['outstanding', 'all'], true)) {
            return redirect()->route('accounting.reports.receivables-by-customer')
                ->with('error', 'Silakan pilih Status Saldo terlebih dahulu.');
        }

        $data = $this->receivablesByCustomerData($request, true);
        $filename = 'Laporan-Rekap-Piutang-Customer-' . date('Y-m-d') . '.xls';

        $html = view('accounting.l_reports.receivables-by-customer-excel', $data)->render();

        return app(\App\Services\XlsxExportService::class)->downloadFromHtml($html, $filename, 'Piutang per Customer');
    }

    private function receivablesByCustomerData(Request $request, bool $forceLoad = false): array
    {
        $allCustomers = Customer::orderBy('name')->get(['id', 'code', 'name']);
        $customerId   = (string) $request->input('customer_id', '');
        $scope        = (string) $request->input('scope', '');
        $validScope   = in_array($scope, ['outstanding', 'all'], true);
        $hasViewed    = ($forceLoad || $request->boolean('view')) && $validScope;

        $selectedCustomer = $customerId !== '' ? $allCustomers->firstWhere('id', (int) $customerId) : null;
        $scopeLabel = match ($scope) {
            'outstanding' => 'Hanya Sisa Piutang (> 0)',
            'all'         => 'Semua Customer (Termasuk Lunas)',
            default       => '',
        };

        if (!$hasViewed) {
            return [
                'hasViewed'          => false,
                'allCustomers'       => $allCustomers,
                'customerId'         => $customerId,
                'selectedCustomer'   => $selectedCustomer,
                'scope'              => $scope,
                'scopeLabel'         => $scopeLabel,
                'customers'          => collect(),
                'totalCustomers'     => 0,
                'totalAllReceivable' => 0.0,
                'totalOpenInvoices'  => 0,
            ];
        }

        $query = Customer::with(['salesInvoices' => function ($q) {
            $q->whereNotIn('sales_invoices.status', ['paid', 'draft'])
              ->with(['payments', 'items', 'debitNoteInvoices.debitNote', 'creditNoteInvoices.creditNote']);
        }]);

        if ($selectedCustomer) {
            $query->where('id', $selectedCustomer->id);
        }

        $customers = $query->orderBy('name')->get()->map(function ($customer) {
            $openInvoices = $customer->salesInvoices->filter(fn ($inv) => $inv->outstanding_amount > 0.01);
            $customer->open_invoices_count = $openInvoices->count();
            $customer->total_receivable    = (float) $openInvoices->sum('outstanding_amount');

            $oldestInv = $openInvoices->sortBy('due_date')->first();
            if ($oldestInv) {
                $dueDate = Carbon::parse($oldestInv->due_date);
                $customer->oldest_invoice_number = $oldestInv->invoice_number;
                $customer->oldest_invoice_date   = $oldestInv->invoice_date;
                $customer->oldest_due_date       = $dueDate;
                $diff = Carbon::today()->diffInDays($dueDate, false);
                $customer->max_overdue_days = $diff < 0 ? abs($diff) : 0;
            } else {
                $customer->oldest_invoice_number = null;
                $customer->oldest_invoice_date   = null;
                $customer->oldest_due_date       = null;
                $customer->max_overdue_days      = 0;
            }

            return $customer;
        });

        if ($scope === 'outstanding') {
            $customers = $customers->filter(fn ($c) => $c->total_receivable > 0)->values();
        }

        return [
            'hasViewed'          => true,
            'allCustomers'       => $allCustomers,
            'customerId'         => $customerId,
            'selectedCustomer'   => $selectedCustomer,
            'scope'              => $scope,
            'scopeLabel'         => $scopeLabel,
            'customers'          => $customers,
            'totalCustomers'     => $customers->count(),
            'totalAllReceivable' => (float) $customers->sum('total_receivable'),
            'totalOpenInvoices'  => (int) $customers->sum('open_invoices_count'),
        ];
    }

    /**
     * 13. Laporan Tagihan Piutang Akan Jatuh Tempo
     */
    public function receivablesUpcoming(Request $request): View
    {
        return view('accounting.reports.receivables-upcoming', $this->receivablesUpcomingData($request));
    }

    public function receivablesUpcomingPdf(Request $request)
    {
        $daysRaw = strtolower((string) $request->input('days', ''));
        if ($daysRaw !== 'all' && (int) $daysRaw <= 0) {
            return redirect()->route('accounting.reports.receivables-upcoming')
                ->with('error', 'Silakan pilih Rentang Jatuh Tempo terlebih dahulu.');
        }

        $data = $this->receivablesUpcomingData($request, true);
        $slug = $data['days'] === 'all' ? 'Semua' : "{$data['days']}-Hari";
        $filename = "Laporan-Piutang-Jatuh-Tempo-{$slug}-" . date('Y-m-d');

        return $this->streamPdf('pdf.accounting-receivables-upcoming', $data, $filename, 'a4', 'landscape');
    }

    public function receivablesUpcomingExcel(Request $request)
    {
        $daysRaw = strtolower((string) $request->input('days', ''));
        if ($daysRaw !== 'all' && (int) $daysRaw <= 0) {
            return redirect()->route('accounting.reports.receivables-upcoming')
                ->with('error', 'Silakan pilih Rentang Jatuh Tempo terlebih dahulu.');
        }

        $data = $this->receivablesUpcomingData($request, true);
        $slug = $data['days'] === 'all' ? 'Semua' : "{$data['days']}-Hari";
        $filename = "Laporan-Piutang-Jatuh-Tempo-{$slug}-" . date('Y-m-d') . ".xls";

        $html = view('accounting.l_reports.receivables-upcoming-excel', $data)->render();

        return app(\App\Services\XlsxExportService::class)->downloadFromHtml($html, $filename, 'Piutang Jatuh Tempo');
    }

    private function receivablesUpcomingData(Request $request, bool $forceLoad = false): array
    {
        $customers  = Customer::orderBy('name')->get();
        $daysRaw    = strtolower(trim((string) $request->input('days', '')));
        $isAll      = $daysRaw === 'all';
        $daysNum    = (!$isAll && $daysRaw !== '') ? (int) $daysRaw : 0;
        $customerId = (string) $request->input('customer_id', '');
        $search     = trim((string) $request->input('q', ''));

        $hasViewed = ($forceLoad || $request->boolean('view')) && ($isAll || $daysNum > 0);

        if (!$hasViewed) {
            return [
                'hasViewed'           => false,
                'customers'           => $customers,
                'customerId'          => $customerId,
                'days'                => $daysRaw,
                'daysLabel'           => '',
                'search'              => $search,
                'invoices'            => collect(),
                'selectedCustomer'    => null,
                'totalInvoiceAmount'  => 0.0,
                'totalReversedAmount' => 0.0,
                'totalPaidAmount'      => 0.0,
                'totalUpcomingAmount'  => 0.0,
                'totalUpcomingCount'   => 0,
                'dueWithin7DaysAmount' => 0.0,
                'dueWithin7DaysCount'  => 0,
                'avgDaysRemaining'     => 0,
            ];
        }

        $today = Carbon::today();
        $selectedCustomer = $customerId !== '' ? $customers->firstWhere('id', (int) $customerId) : null;

        $query = SalesInvoice::with(['salesOrder.customer', 'payments', 'items'])
            ->whereNotIn('status', ['paid', 'draft'])
            ->whereDate('due_date', '>=', $today);

        if (!$isAll) {
            $query->whereDate('due_date', '<=', $today->copy()->addDays($daysNum));
        }

        if ($selectedCustomer) {
            $query->whereHas('salesOrder', fn ($so) => $so->where('customer_id', $selectedCustomer->id));
        }

        if ($search !== '') {
            $kw = '%' . strtolower($search) . '%';
            $query->where(function ($q) use ($kw) {
                $q->whereRaw('LOWER(invoice_number) LIKE ?', [$kw])
                  ->orWhereHas('salesOrder', fn ($so) => $so->whereRaw('LOWER(so_number) LIKE ?', [$kw]))
                  ->orWhereHas('salesOrder.customer', fn ($c) => $c->whereRaw('LOWER(name) LIKE ?', [$kw])->orWhereRaw('LOWER(code) LIKE ?', [$kw]));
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
            ->filter(fn ($inv) => $inv->outstanding_amount > 0.01)
            ->values();

        $dueWithin7Days = $invoices->filter(fn ($inv) => $inv->days_remaining <= 7);

        return [
            'hasViewed'            => true,
            'customers'            => $customers,
            'customerId'           => $customerId,
            'days'                 => $isAll ? 'all' : $daysNum,
            'daysLabel'            => $isAll ? 'Semua Periode Mendatang' : ($daysNum . ' Hari ke Depan'),
            'search'               => $search,
            'invoices'             => $invoices,
            'selectedCustomer'     => $selectedCustomer,
            'totalInvoiceAmount'   => (float) $invoices->sum('total_amount'),
            'totalReversedAmount'  => (float) $invoices->sum('total_reversed_amount'),
            'totalPaidAmount'      => (float) $invoices->sum('total_paid'),
            'totalUpcomingAmount'  => (float) $invoices->sum('outstanding_amount'),
            'totalUpcomingCount'   => $invoices->count(),
            'dueWithin7DaysAmount' => (float) $dueWithin7Days->sum('outstanding_amount'),
            'dueWithin7DaysCount'  => $dueWithin7Days->count(),
            'avgDaysRemaining'     => $invoices->isNotEmpty() ? (int) round($invoices->avg('days_remaining')) : 0,
        ];
    }

    /**
     * 14. Laporan Tagihan Hutang Akan Jatuh Tempo
     */
    public function payablesUpcoming(Request $request): View
    {
        return view('accounting.reports.payables-upcoming', $this->payablesUpcomingData($request));
    }

    public function payablesUpcomingPdf(Request $request)
    {
        $daysRaw = strtolower((string) $request->input('days', ''));
        if ($daysRaw !== 'all' && (int) $daysRaw <= 0) {
            return redirect()->route('accounting.reports.payables-upcoming')
                ->with('error', 'Silakan pilih Rentang Jatuh Tempo terlebih dahulu.');
        }

        $data = $this->payablesUpcomingData($request, true);
        $slug = $data['days'] === 'all' ? 'Semua' : "{$data['days']}-Hari";
        $filename = "Laporan-Hutang-Jatuh-Tempo-{$slug}-" . date('Y-m-d');

        return $this->streamPdf('pdf.accounting-payables-upcoming', $data, $filename, 'a4', 'landscape');
    }

    public function payablesUpcomingExcel(Request $request)
    {
        $daysRaw = strtolower((string) $request->input('days', ''));
        if ($daysRaw !== 'all' && (int) $daysRaw <= 0) {
            return redirect()->route('accounting.reports.payables-upcoming')
                ->with('error', 'Silakan pilih Rentang Jatuh Tempo terlebih dahulu.');
        }

        $data = $this->payablesUpcomingData($request, true);
        $slug = $data['days'] === 'all' ? 'Semua' : "{$data['days']}-Hari";
        $filename = "Laporan-Hutang-Jatuh-Tempo-{$slug}-" . date('Y-m-d') . ".xls";

        $html = view('accounting.l_reports.payables-upcoming-excel', $data)->render();

        return app(\App\Services\XlsxExportService::class)->downloadFromHtml($html, $filename, 'Hutang Jatuh Tempo');
    }

    private function payablesUpcomingData(Request $request, bool $forceLoad = false): array
    {
        $suppliers  = Supplier::orderBy('name')->get(['id', 'code', 'name']);
        $daysRaw    = strtolower(trim((string) $request->input('days', '')));
        $isAll      = $daysRaw === 'all';
        $daysNum    = (!$isAll && $daysRaw !== '') ? (int) $daysRaw : 0;
        $supplierId = (string) $request->input('supplier_id', '');
        $search     = trim((string) $request->input('q', ''));

        $hasViewed = ($forceLoad || $request->boolean('view')) && ($isAll || $daysNum > 0);

        if (!$hasViewed) {
            return [
                'hasViewed'           => false,
                'suppliers'           => $suppliers,
                'supplierId'          => $supplierId,
                'days'                => $daysRaw,
                'daysLabel'           => '',
                'search'              => $search,
                'invoices'            => collect(),
                'selectedSupplier'    => null,
                'totalInvoiceAmount'  => 0.0,
                'totalReversedAmount' => 0.0,
                'totalPaidAmount'      => 0.0,
                'totalUpcomingAmount'  => 0.0,
                'totalUpcomingCount'   => 0,
                'dueWithin7DaysAmount' => 0.0,
                'dueWithin7DaysCount'  => 0,
                'avgDaysRemaining'     => 0,
            ];
        }

        $today = Carbon::today();
        $selectedSupplier = $supplierId !== '' ? $suppliers->firstWhere('id', (int) $supplierId) : null;

        $query = PurchaseInvoice::with(['purchaseOrder.supplier', 'payments', 'items'])
            ->whereNotIn('status', ['paid', 'draft'])
            ->whereDate('due_date', '>=', $today);

        if (!$isAll) {
            $query->whereDate('due_date', '<=', $today->copy()->addDays($daysNum));
        }

        if ($selectedSupplier) {
            $query->whereHas('purchaseOrder', fn ($po) => $po->where('supplier_id', $selectedSupplier->id));
        }

        if ($search !== '') {
            $kw = '%' . strtolower($search) . '%';
            $query->where(function ($q) use ($kw) {
                $q->whereRaw('LOWER(invoice_number) LIKE ?', [$kw])
                  ->orWhereHas('purchaseOrder', fn ($po) => $po->whereRaw('LOWER(po_number) LIKE ?', [$kw]))
                  ->orWhereHas('purchaseOrder.supplier', fn ($s) => $s->whereRaw('LOWER(name) LIKE ?', [$kw])->orWhereRaw('LOWER(code) LIKE ?', [$kw]));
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
            ->filter(fn ($inv) => $inv->outstanding_amount > 0.01)
            ->values();

        $dueWithin7Days = $invoices->filter(fn ($inv) => $inv->days_remaining <= 7);

        return [
            'hasViewed'            => true,
            'suppliers'            => $suppliers,
            'supplierId'           => $supplierId,
            'days'                 => $isAll ? 'all' : $daysNum,
            'daysLabel'            => $isAll ? 'Semua Periode Mendatang' : ($daysNum . ' Hari ke Depan'),
            'search'               => $search,
            'invoices'             => $invoices,
            'selectedSupplier'     => $selectedSupplier,
            'totalInvoiceAmount'   => (float) $invoices->sum('total_amount'),
            'totalReversedAmount'  => (float) $invoices->sum('total_reversed_amount'),
            'totalPaidAmount'      => (float) $invoices->sum('total_paid'),
            'totalUpcomingAmount'  => (float) $invoices->sum('outstanding_amount'),
            'totalUpcomingCount'   => $invoices->count(),
            'dueWithin7DaysAmount' => (float) $dueWithin7Days->sum('outstanding_amount'),
            'dueWithin7DaysCount'  => $dueWithin7Days->count(),
            'avgDaysRemaining'     => $invoices->isNotEmpty() ? (int) round($invoices->avg('days_remaining')) : 0,
        ];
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
