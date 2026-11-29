<?php

namespace App\Services;

use App\Exceptions\PeriodClosedException;
use App\Models\AccountingPeriod;
use App\Models\AccountingPeriodBalance;
use App\Models\AssetConfirmation;
use App\Models\AssetDepreciationSchedule;
use App\Models\AssetDisposal;
use App\Models\CashBankExpense;
use App\Models\CashBankReceipt;
use App\Models\ChartOfAccount;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\Delivery;
use App\Models\GoodsReceipt;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\PurchaseInvoice;
use App\Models\PurchasePayment;
use App\Models\PurchaseReturn;
use App\Models\SalesInvoice;
use App\Models\SalesPayment;
use App\Models\SalesReturn;
use App\Models\StockOpname;
use App\Models\StockOpnameCount;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AccountingPeriodService
{
    /**
     * Cek apakah tanggal berada dalam periode akuntansi yang ditutup.
     * ATURAN #1 (Prinsip Non-Negosiabel):
     * Jika tidak ada record periode untuk tanggal ini, transaksi dianggap TERBUKA (return false).
     */
    public function isDateLocked(Carbon|string $date): bool
    {
        $carbonDate = $date instanceof Carbon ? $date : Carbon::parse($date);
        $dateStr = $carbonDate->toDateString();

        $period = AccountingPeriod::where('start_date', '<=', $dateStr)
            ->where('end_date', '>=', $dateStr)
            ->first();

        // ATURAN #1: tidak ada record = TIDAK terkunci, transaksi boleh jalan
        if (!$period) {
            return false;
        }

        return $period->status === 'closed';
    }

    /**
     * Pastikan tanggal transaksi tidak berada di periode yang sudah ditutup.
     * Melempar PeriodClosedException jika terkunci.
     */
    public function assertDateNotLocked(Carbon|string $date): void
    {
        $carbonDate = $date instanceof Carbon ? $date : Carbon::parse($date);

        if ($this->isDateLocked($carbonDate)) {
            throw new PeriodClosedException(
                "Tanggal {$carbonDate->format('d/m/Y')} berada di periode yang sudah ditutup. Hubungi Super Admin untuk membuka kembali periode ini jika perlu koreksi."
            );
        }
    }

    /**
     * Evaluasi syarat checklist sebelum penutupan periode:
     * 1. Tidak ada jurnal berstatus draft pada rentang tanggal periode
     * 2. Trial Balance periode ini seimbang (Total Debit == Total Kredit)
     * 3. Tidak ada Outstanding Transaction (dokumen draft/pending di modul lain)
     * 4. Periode bulan sebelumnya sudah ditutup (sequential closing)
     */
    public function getClosingChecklist(AccountingPeriod $period): array
    {
        $startDate = $period->start_date->toDateString();
        $endDate   = $period->end_date->toDateString();

        // Syarat 1: Draft journals
        $draftCount = JournalEntry::where('status', 'draft')
            ->whereDate('entry_date', '>=', $startDate)
            ->whereDate('entry_date', '<=', $endDate)
            ->count();

        $draftsValid = ($draftCount === 0);

        // Syarat 2: Trial Balance balance check
        $totals = JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '>=', $startDate)
            ->whereDate('journal_entries.entry_date', '<=', $endDate)
            ->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->first();

        $totalDebit  = (float) ($totals?->total_debit ?? 0);
        $totalCredit = (float) ($totals?->total_credit ?? 0);
        $isBalanced  = abs($totalDebit - $totalCredit) < 0.01;

        // Syarat 3: Outstanding Transactions across modules (termasuk Memorial Jurnal Draft)
        $outstandingItems = [
            [
                'key'   => 'journal_entries',
                'label' => 'Memorial Jurnal (Draft)',
                'count' => $draftCount,
                'url'   => route('accounting.journals.index', ['date_from' => $startDate, 'date_to' => $endDate, 'status' => 'draft']),
            ],
            [
                'key'   => 'purchase_invoices',
                'label' => 'Faktur Pembelian (Draft)',
                'count' => PurchaseInvoice::where('status', 'draft')
                    ->whereDate('invoice_date', '>=', $startDate)
                    ->whereDate('invoice_date', '<=', $endDate)
                    ->count(),
                'url'   => route('purchase.invoices.index', ['status' => 'draft']),
            ],
            [
                'key'   => 'sales_invoices',
                'label' => 'Faktur Penjualan (Draft)',
                'count' => SalesInvoice::where('status', 'draft')
                    ->whereDate('invoice_date', '>=', $startDate)
                    ->whereDate('invoice_date', '<=', $endDate)
                    ->count(),
                'url'   => route('sales.invoices.index', ['status' => 'draft']),
            ],
            [
                'key'   => 'purchase_payments',
                'label' => 'Pembayaran Hutang (Draft)',
                'count' => PurchasePayment::where('status', 'draft')
                    ->whereDate('payment_date', '>=', $startDate)
                    ->whereDate('payment_date', '<=', $endDate)
                    ->count(),
                'url'   => route('purchase.payments.index', ['status' => 'draft']),
            ],
            [
                'key'   => 'sales_payments',
                'label' => 'Penerimaan Piutang (Draft)',
                'count' => SalesPayment::where('status', 'draft')
                    ->whereDate('payment_date', '>=', $startDate)
                    ->whereDate('payment_date', '<=', $endDate)
                    ->count(),
                'url'   => route('sales.payments.index', ['status' => 'draft']),
            ],
            [
                'key'   => 'purchase_returns',
                'label' => 'Retur Pembelian (Belum Selesai)',
                'count' => PurchaseReturn::whereIn('status', ['draft', 'sent'])
                    ->whereDate('return_date', '>=', $startDate)
                    ->whereDate('return_date', '<=', $endDate)
                    ->count(),
                'url'   => route('purchase.returns.index'),
            ],
            [
                'key'   => 'sales_returns',
                'label' => 'Retur Penjualan (Belum Selesai)',
                'count' => SalesReturn::whereIn('status', ['draft', 'received'])
                    ->whereDate('return_date', '>=', $startDate)
                    ->whereDate('return_date', '<=', $endDate)
                    ->count(),
                'url'   => route('sales.returns.index'),
            ],
            [
                'key'   => 'stock_opname_counts',
                'label' => 'Stock Opname (Belum Selesai)',
                'count' => StockOpnameCount::whereIn('status', ['draft', 'waiting_approval', 'revised'])
                    ->whereDate('opname_date', '>=', $startDate)
                    ->whereDate('opname_date', '<=', $endDate)
                    ->count(),
                'url'   => route('inventory.stock-opnames.index'),
            ],
            [
                'key'   => 'stock_adjustments',
                'label' => 'Stock Adjustment (Draft)',
                'count' => StockOpname::where('status', 'draft')
                    ->whereDate('opname_date', '>=', $startDate)
                    ->whereDate('opname_date', '<=', $endDate)
                    ->count(),
                'url'   => route('inventory.opname.index', ['status' => 'draft']),
            ],
            [
                'key'   => 'goods_receipts',
                'label' => 'Penerimaan Barang / LPB (Belum Selesai)',
                'count' => GoodsReceipt::whereIn('status', ['draft', 'waiting_approval', 'revised'])
                    ->whereDate('received_date', '>=', $startDate)
                    ->whereDate('received_date', '<=', $endDate)
                    ->count(),
                'url'   => route('purchase.goods-receipts.index'),
            ],
            [
                'key'   => 'deliveries',
                'label' => 'Surat Jalan / Pengiriman (Dalam Pengiriman)',
                'count' => Delivery::where('status', 'in_transit')
                    ->whereDate('delivery_date', '>=', $startDate)
                    ->whereDate('delivery_date', '<=', $endDate)
                    ->count(),
                'url'   => route('sales.deliveries.index'),
            ],
            [
                'key'   => 'cash_bank_receipts',
                'label' => 'Cash Bank Receipt (Draft)',
                'count' => CashBankReceipt::where('status', 'draft')
                    ->whereDate('transaction_date', '>=', $startDate)
                    ->whereDate('transaction_date', '<=', $endDate)
                    ->count(),
                'url'   => route('accounting.cash-bank-receipts.index', ['status' => 'draft']),
            ],
            [
                'key'   => 'cash_bank_expenses',
                'label' => 'Cash Bank Expense (Draft)',
                'count' => CashBankExpense::where('status', 'draft')
                    ->whereDate('transaction_date', '>=', $startDate)
                    ->whereDate('transaction_date', '<=', $endDate)
                    ->count(),
                'url'   => route('accounting.cash-bank-expenses.index', ['status' => 'draft']),
            ],
            [
                'key'   => 'debit_notes',
                'label' => 'Debit Note (Draft)',
                'count' => DebitNote::where('status', 'draft')
                    ->whereDate('dn_date', '>=', $startDate)
                    ->whereDate('dn_date', '<=', $endDate)
                    ->count(),
                'url'   => route('accounting.debit-notes.index', ['status' => 'draft']),
            ],
            [
                'key'   => 'credit_notes',
                'label' => 'Credit Note (Draft)',
                'count' => CreditNote::where('status', 'draft')
                    ->whereDate('cn_date', '>=', $startDate)
                    ->whereDate('cn_date', '<=', $endDate)
                    ->count(),
                'url'   => route('accounting.credit-notes.index', ['status' => 'draft']),
            ],
            [
                'key'   => 'asset_confirmations',
                'label' => 'Asset Confirmation (Draft)',
                'count' => AssetConfirmation::where('status', 'draft')
                    ->whereDate('confirmation_date', '>=', $startDate)
                    ->whereDate('confirmation_date', '<=', $endDate)
                    ->count(),
                'url'   => route('accounting.asset-confirmations.index', ['status' => 'draft']),
            ],
            [
                'key'   => 'asset_disposals',
                'label' => 'Asset Disposal (Draft)',
                'count' => AssetDisposal::where('status', 'draft')
                    ->whereDate('disposal_date', '>=', $startDate)
                    ->whereDate('disposal_date', '<=', $endDate)
                    ->count(),
                'url'   => route('accounting.asset-disposals.index', ['status' => 'draft']),
            ],
            [
                'key'   => 'asset_depreciations',
                'label' => 'Penyusutan Asset (Pending)',
                'count' => AssetDepreciationSchedule::where('status', 'pending')
                    ->whereDate('depreciation_date', '>=', $startDate)
                    ->whereDate('depreciation_date', '<=', $endDate)
                    ->count(),
                'url'   => route('accounting.asset-confirmations.index', ['status' => 'confirmed']),
            ],
        ];

        $outstandingTransactions = array_values(array_filter($outstandingItems, fn ($item) => $item['count'] > 0));
        $outstandingCount = array_sum(array_column($outstandingTransactions, 'count'));
        $outstandingValid = ($outstandingCount === 0);

        // Syarat 4: Sequential closing (dimulai dari bulan pembuatan jurnal pertama kali)
        $firstJournalDate = JournalEntry::min('entry_date');
        $previousOpenPeriod = null;
        $firstJournalMonthStart = null;

        if ($firstJournalDate) {
            $firstJournalMonthStart = Carbon::parse($firstJournalDate)->startOfMonth()->toDateString();

            $previousOpenPeriod = AccountingPeriod::where('status', 'open')
                ->whereDate('end_date', '>=', $firstJournalMonthStart)
                ->where(function ($q) use ($period) {
                    $q->where('fiscal_year', '<', $period->fiscal_year)
                        ->orWhere(function ($q2) use ($period) {
                            $q2->where('fiscal_year', $period->fiscal_year)
                                ->where('month', '<', $period->month);
                        });
                })
                ->orderByDesc('fiscal_year')
                ->orderByDesc('month')
                ->first();
        }

        $sequenceValid = ($previousOpenPeriod === null);

        $canClose = $draftsValid && $isBalanced && $outstandingValid && $sequenceValid;

        return [
            'can_close'                => $canClose,
            'draft_count'              => $draftCount,
            'drafts_valid'             => $draftsValid,
            'total_debit'              => $totalDebit,
            'total_credit'             => $totalCredit,
            'is_balanced'              => $isBalanced,
            'outstanding_transactions' => $outstandingTransactions,
            'outstanding_count'        => $outstandingCount,
            'outstanding_valid'        => $outstandingValid,
            'previous_open_period'     => $previousOpenPeriod,
            'sequence_valid'           => $sequenceValid,
        ];
    }

    /**
     * Tutup periode akuntansi setelah lolos seluruh checklist pra-closing.
     */
    public function close(AccountingPeriod $period, User $user): void
    {
        $checklist = $this->getClosingChecklist($period);

        if (!$checklist['sequence_valid']) {
            $prevName = $checklist['previous_open_period']?->period_name ?? 'sebelumnya';
            throw new \InvalidArgumentException(
                "Periode {$period->period_name} belum dapat ditutup karena periode sebelumnya ({$prevName}) masih berstatus Terbuka (Open)."
            );
        }

        if (!$checklist['drafts_valid']) {
            throw new \InvalidArgumentException(
                "Periode tidak dapat ditutup karena masih terdapat {$checklist['draft_count']} jurnal berstatus draft yang belum diposting."
            );
        }

        if (!$checklist['outstanding_valid']) {
            throw new \InvalidArgumentException(
                "Periode tidak dapat ditutup karena masih terdapat {$checklist['outstanding_count']} transaksi outstanding yang belum selesai/diposting."
            );
        }

        if (!$checklist['is_balanced']) {
            $diff = number_format(abs($checklist['total_debit'] - $checklist['total_credit']), 2, ',', '.');
            throw new \InvalidArgumentException(
                "Periode tidak dapat ditutup karena Trial Balance tidak seimbang (Selisih: Rp {$diff})."
            );
        }

        DB::transaction(function () use ($period, $user) {
            $this->snapshotClosingBalances($period);

            $period->update([
                'status'    => 'closed',
                'closed_by' => $user->id,
                'closed_at' => now(),
            ]);
        });
    }

    /**
     * Hitung & simpan snapshot saldo akhir setiap CoA saat closing.
     * Saldo akhir periode ini menjadi saldo awal periode bulan berikutnya.
     */
    public function snapshotClosingBalances(AccountingPeriod $period): void
    {
        $startDate = $period->start_date->toDateString();
        $endDate   = $period->end_date->toDateString();

        $period->balances()->delete();

        $prevPeriod = AccountingPeriod::where('status', 'closed')
            ->where(function ($q) use ($period) {
                $q->where('fiscal_year', '<', $period->fiscal_year)
                    ->orWhere(function ($q2) use ($period) {
                        $q2->where('fiscal_year', $period->fiscal_year)
                            ->where('month', '<', $period->month);
                    });
            })
            ->orderByDesc('fiscal_year')
            ->orderByDesc('month')
            ->first();

        $prevBalanceMap = $prevPeriod
            ? AccountingPeriodBalance::where('accounting_period_id', $prevPeriod->id)
                ->pluck('closing_balance', 'chart_of_account_id')
            : collect();

        $beforeTotals = JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '<', $startDate)
            ->groupBy('journal_lines.chart_of_account_id')
            ->selectRaw('journal_lines.chart_of_account_id, SUM(debit) as sum_debit, SUM(credit) as sum_credit')
            ->get()
            ->keyBy('chart_of_account_id');

        $periodTotals = JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '>=', $startDate)
            ->whereDate('journal_entries.entry_date', '<=', $endDate)
            ->groupBy('journal_lines.chart_of_account_id')
            ->selectRaw('journal_lines.chart_of_account_id, SUM(debit) as sum_debit, SUM(credit) as sum_credit')
            ->get()
            ->keyBy('chart_of_account_id');

        $accounts = ChartOfAccount::where('is_active', true)->orderBy('code')->get();

        foreach ($accounts as $acc) {
            if ($prevPeriod && $prevBalanceMap->has($acc->id)) {
                $opening = (float) $prevBalanceMap->get($acc->id);
            } else {
                $before = $beforeTotals->get($acc->id);
                $bDebit = (float) ($before?->sum_debit ?? 0);
                $bCredit = (float) ($before?->sum_credit ?? 0);
                $opening = $acc->normal_balance === 'debit'
                    ? ($bDebit - $bCredit)
                    : ($bCredit - $bDebit);
            }

            $mut = $periodTotals->get($acc->id);
            $pDebit = (float) ($mut?->sum_debit ?? 0);
            $pCredit = (float) ($mut?->sum_credit ?? 0);

            $closing = $acc->normal_balance === 'debit'
                ? ($opening + $pDebit - $pCredit)
                : ($opening + $pCredit - $pDebit);

            if (abs($opening) > 0.001 || abs($pDebit) > 0.001 || abs($pCredit) > 0.001 || abs($closing) > 0.001) {
                AccountingPeriodBalance::create([
                    'accounting_period_id' => $period->id,
                    'chart_of_account_id'  => $acc->id,
                    'opening_balance'      => round($opening, 2),
                    'period_debit'         => round($pDebit, 2),
                    'period_credit'        => round($pCredit, 2),
                    'closing_balance'      => round($closing, 2),
                ]);
            }
        }
    }

    /**
     * Buka kembali periode yang sudah ditutup disertai pencatatan alasan (audit trail).
     */
    public function reopen(AccountingPeriod $period, string $reason, User $user): void
    {
        DB::transaction(function () use ($period, $reason, $user) {
            $period->balances()->delete();

            $period->update([
                'status'        => 'open',
                'reopened_by'   => $user->id,
                'reopened_at'   => now(),
                'reopen_reason' => $reason,
            ]);
        });
    }

    /**
     * Generate 12 bulan periode akuntansi untuk tahun fiskal tertentu.
     */
    public function generateYearPeriods(int $year): Collection
    {
        $periods = collect();

        for ($m = 1; $m <= 12; $m++) {
            $start = Carbon::createFromDate($year, $m, 1)->startOfMonth()->toDateString();
            $end   = Carbon::createFromDate($year, $m, 1)->endOfMonth()->toDateString();

            $period = AccountingPeriod::firstOrCreate(
                [
                    'fiscal_year' => $year,
                    'month'       => $m,
                ],
                [
                    'start_date' => $start,
                    'end_date'   => $end,
                    'status'     => 'open',
                ]
            );

            $periods->push($period);
        }

        return $periods;
    }
}
