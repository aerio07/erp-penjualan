<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\PurchaseInvoiceStatus;
use App\Enums\SalesInvoiceStatus;
use App\Models\CashBankExpense;
use App\Models\CashBankReceipt;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\JournalEntry;
use App\Models\PurchaseInvoice;
use App\Models\PurchasePayment;
use App\Models\SalesInvoice;
use App\Models\SalesPayment;
use App\Models\UnpostLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * UNPOST: kembalikan dokumen yang sudah diposting ke Draft (khusus Super Admin).
 *
 * Jurnal dokumen dihapus dari Buku Besar supaya dokumen bisa dikoreksi lalu diposting ulang.
 * Snapshot jurnal + alasan disimpan di unpost_logs sebagai audit trail.
 *
 * Dokumen yang menggerakkan stok / aset (GR, Delivery, Retur, Opname, Aset) sengaja
 * tidak didukung karena membalik kartu stok & HPP perlu alur tersendiri.
 */
class UnpostService
{
    /** key => [model class, label] */
    public const TYPES = [
        'journal'          => [JournalEntry::class,    'Jurnal Memorial'],
        'cash-bank-expense' => [CashBankExpense::class, 'Kas/Bank Keluar'],
        'cash-bank-receipt' => [CashBankReceipt::class, 'Kas/Bank Masuk'],
        'debit-note'       => [DebitNote::class,       'Debit Note'],
        'credit-note'      => [CreditNote::class,      'Credit Note'],
        'purchase-payment' => [PurchasePayment::class, 'Pembayaran Hutang'],
        'sales-payment'    => [SalesPayment::class,    'Penerimaan Piutang'],
        'purchase-invoice' => [PurchaseInvoice::class, 'Invoice Pembelian'],
        'sales-invoice'    => [SalesInvoice::class,    'Invoice Penjualan'],
    ];

    public function __construct(
        protected AccountingPeriodService $periodService
    ) {}

    public static function typeOf(Model $document): ?string
    {
        foreach (self::TYPES as $key => [$class]) {
            if ($document instanceof $class) {
                return $key;
            }
        }
        return null;
    }

    public function find(string $type, int $id): Model
    {
        if (!isset(self::TYPES[$type])) {
            throw new InvalidArgumentException('Jenis dokumen tidak mendukung unpost.');
        }
        return self::TYPES[$type][0]::findOrFail($id);
    }

    /**
     * Apakah dokumen dalam status yang bisa di-unpost (tanpa cek blocker).
     */
    public function isUnpostable(Model $document): bool
    {
        return match (true) {
            $document instanceof JournalEntry     => $document->status === 'posted' && $document->reference_type === null,
            $document instanceof PurchaseInvoice,
            $document instanceof SalesInvoice     => !$document->isDraft(),
            default                               => $document->isPosted(),
        };
    }

    public function unpost(Model $document, string $reason, User $user): UnpostLog
    {
        $type = self::typeOf($document);
        if (!$type) {
            throw new InvalidArgumentException('Jenis dokumen tidak mendukung unpost.');
        }

        return DB::transaction(function () use ($document, $type, $reason, $user) {
            // Kunci baris dokumen supaya tidak bentrok dengan posting/pembayaran bersamaan
            $document = $document->newQuery()->lockForUpdate()->findOrFail($document->getKey());

            if (!$this->isUnpostable($document)) {
                throw new InvalidArgumentException($this->numberOf($document) . ' tidak dalam status posted, atau merupakan jurnal otomatis yang harus di-unpost dari dokumen asalnya.');
            }

            $this->assertNoDependents($document);

            $journals = $this->journalsOf($document);

            // Tanggal dokumen & jurnal tidak boleh di periode yang sudah ditutup
            $this->periodService->assertDateNotLocked($this->dateOf($document));
            foreach ($journals as $je) {
                $this->periodService->assertDateNotLocked($je->entry_date);
            }

            $previousStatus = $this->statusOf($document);

            $log = UnpostLog::create([
                'document_type'        => $type,
                'reference_type'       => get_class($document),
                'reference_id'         => $document->getKey(),
                'document_number'      => $this->numberOf($document),
                'document_date'        => $this->dateOf($document),
                'previous_status'      => $previousStatus,
                'journal_entry_number' => $journals->pluck('entry_number')->implode(', ') ?: null,
                'journal_snapshot'     => $journals->map(fn (JournalEntry $je) => [
                    'entry_number' => $je->entry_number,
                    'entry_date'   => $je->entry_date?->toDateString(),
                    'description'  => $je->description,
                    'lines'        => $je->lines->map(fn ($l) => [
                        'chart_of_account_id' => $l->chart_of_account_id,
                        'debit'               => (float) $l->debit,
                        'credit'              => (float) $l->credit,
                        'description'         => $l->description,
                    ])->values()->all(),
                ])->values()->all(),
                'reason'               => $reason,
                'unposted_by'          => $user->id,
                'unposted_at'          => now(),
            ]);

            if ($document instanceof JournalEntry) {
                // Jurnal manual: cukup kembali ke draft, baris jurnal tetap
                $document->update(['status' => 'draft', 'posted_by' => null, 'posted_at' => null]);
                return $log;
            }

            foreach ($journals as $je) {
                $je->lines()->delete();
                $je->delete();
            }

            $this->resetDocument($document);

            return $log;
        });
    }

    /**
     * Tolak unpost kalau masih ada dokumen turunan yang sudah posted, supaya saldo
     * piutang/hutang tidak menggantung. Dokumen turunan harus di-unpost lebih dulu.
     */
    private function assertNoDependents(Model $document): void
    {
        if (!($document instanceof PurchaseInvoice || $document instanceof SalesInvoice)) {
            return;
        }

        $blockers = [];

        $postedPayments = $document->payments()->where('status', '!=', PaymentStatus::Draft->value)->pluck('payment_number');
        if ($postedPayments->isNotEmpty()) {
            $blockers[] = 'pembayaran ' . $postedPayments->implode(', ');
        }

        $postedDn = $document->debitNoteInvoices()->whereHas('debitNote', fn ($q) => $q->where('status', 'posted'))
            ->with('debitNote')->get()->pluck('debitNote.dn_number')->filter();
        if ($postedDn->isNotEmpty()) {
            $blockers[] = 'Debit Note ' . $postedDn->implode(', ');
        }

        $postedCn = $document->creditNoteInvoices()->whereHas('creditNote', fn ($q) => $q->where('status', 'posted'))
            ->with('creditNote')->get()->pluck('creditNote.cn_number')->filter();
        if ($postedCn->isNotEmpty()) {
            $blockers[] = 'Credit Note ' . $postedCn->implode(', ');
        }

        if ($document->total_reversed_amount > 0) {
            $blockers[] = 'retur barang';
        }

        if ($blockers) {
            throw new InvalidArgumentException(
                'Invoice ' . $document->invoice_number . ' masih memiliki ' . implode('; ', $blockers)
                . '. Unpost/batalkan dokumen tersebut terlebih dahulu.'
            );
        }
    }

    private function journalsOf(Model $document)
    {
        if ($document instanceof JournalEntry) {
            return collect([$document->load('lines')]);
        }

        $query = JournalEntry::with('lines')
            ->where('reference_type', get_class($document))
            ->where('reference_id', $document->getKey());

        $linkedId = $document->getAttribute('journal_entry_id');
        if ($linkedId) {
            $query->orWhere('id', $linkedId);
        }

        return $query->get();
    }

    private function resetDocument(Model $document): void
    {
        switch (true) {
            case $document instanceof CashBankExpense:
            case $document instanceof CashBankReceipt:
                $document->update(['status' => 'draft', 'journal_entry_id' => null, 'posted_by' => null, 'posted_at' => null]);
                break;

            case $document instanceof DebitNote:
            case $document instanceof CreditNote:
                $document->update(['status' => 'draft', 'journal_entry_id' => null, 'posted_by' => null, 'posted_at' => null]);
                $this->refreshNoteInvoices($document);
                break;

            case $document instanceof PurchasePayment:
                $document->update(['status' => PaymentStatus::Draft]);
                $this->refreshInvoiceStatus(PurchaseInvoice::find($document->purchase_invoice_id));
                break;

            case $document instanceof SalesPayment:
                $document->update(['status' => PaymentStatus::Draft]);
                $this->refreshInvoiceStatus(SalesInvoice::find($document->sales_invoice_id));
                break;

            case $document instanceof PurchaseInvoice:
                $document->update(['status' => PurchaseInvoiceStatus::Draft]);
                break;

            case $document instanceof SalesInvoice:
                $document->update(['status' => SalesInvoiceStatus::Draft]);
                break;
        }
    }

    /**
     * Hitung ulang status invoice yang terkait DN/CN setelah DN/CN kembali ke draft.
     */
    private function refreshNoteInvoices(Model $note): void
    {
        foreach ($note->invoices as $item) {
            $this->refreshInvoiceStatus(
                $item->purchase_invoice_id ? PurchaseInvoice::find($item->purchase_invoice_id)
                    : ($item->sales_invoice_id ? SalesInvoice::find($item->sales_invoice_id) : null)
            );
        }
    }

    private function refreshInvoiceStatus(?Model $invoice): void
    {
        if (!$invoice || $invoice->isDraft()) {
            return;
        }

        $isSales = $invoice instanceof SalesInvoice;
        $paid    = $isSales ? SalesInvoiceStatus::Paid : PurchaseInvoiceStatus::Paid;
        $partial = $isSales ? SalesInvoiceStatus::Partial : PurchaseInvoiceStatus::Partial;
        $unpaid  = $isSales ? SalesInvoiceStatus::Unpaid : PurchaseInvoiceStatus::Unpaid;

        $invoice->unsetRelation('payments');
        $status = $invoice->outstanding_amount <= 0.01
            ? $paid
            : ($invoice->total_paid > 0 ? $partial : $unpaid);

        $invoice->update(['status' => $status]);
    }

    public function numberOf(Model $document): string
    {
        return (string) match (true) {
            $document instanceof JournalEntry     => $document->entry_number,
            $document instanceof CashBankExpense  => $document->expense_number,
            $document instanceof CashBankReceipt  => $document->receipt_number,
            $document instanceof DebitNote        => $document->dn_number ?: $document->draft_number,
            $document instanceof CreditNote       => $document->cn_number ?: $document->draft_number,
            $document instanceof PurchasePayment,
            $document instanceof SalesPayment     => $document->payment_number,
            default                               => $document->invoice_number,
        };
    }

    private function dateOf(Model $document)
    {
        return match (true) {
            $document instanceof JournalEntry     => $document->entry_date,
            $document instanceof CashBankExpense,
            $document instanceof CashBankReceipt  => $document->transaction_date,
            $document instanceof DebitNote        => $document->dn_date,
            $document instanceof CreditNote       => $document->cn_date,
            $document instanceof PurchasePayment,
            $document instanceof SalesPayment     => $document->payment_date,
            default                               => $document->invoice_date,
        };
    }

    private function statusOf(Model $document): string
    {
        $status = $document->status;
        return $status instanceof \BackedEnum ? $status->value : (string) $status;
    }
}
