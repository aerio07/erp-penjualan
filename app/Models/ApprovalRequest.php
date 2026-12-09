<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ApprovalRequest extends Model
{
    protected $fillable = [
        'request_number', 'approvable_type', 'approvable_id',
        'requester_id', 'approver_id', 'status',
        'amount', 'notes', 'rejection_reason', 'approved_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function resolveDocMeta(): array
    {
        $doc = $this->approvable;
        $id = $this->approvable_id;

        $docNum = $doc->receipt_number
            ?? $doc->expense_number
            ?? $doc->opname_number
            ?? $doc->transfer_number
            ?? $doc->entry_number
            ?? $doc->dn_number
            ?? $doc->cn_number
            ?? $doc->invoice_number
            ?? $doc->payment_number
            ?? $doc->voucher_number
            ?? $doc->return_number
            ?? $doc->po_number
            ?? $doc->so_number
            ?? $doc->pr_number
            ?? ($id ? '#' . $id : '-');

        $map = [
            PurchaseRequest::class   => ['PR', 'badge-warning', 'purchase.requests.show', true],
            PurchaseOrder::class     => ['PO', 'badge-confirmed', 'purchase.orders.show', false],
            GoodsReceipt::class      => ['LPB', 'badge-primary', 'purchase.goods-receipts.show', true],
            PurchaseInvoice::class   => ['PI', 'badge-info', 'purchase.invoices.show', false],
            PurchasePayment::class   => ['PP', 'badge-success', 'purchase.payments.show', false],
            PurchaseReturn::class    => ['PRET', 'badge-warning', 'purchase.returns.show', false],
            SalesOrder::class        => ['SO', 'badge-info', 'sales.orders.show', false],
            SalesInvoice::class      => ['SI', 'badge-info', 'sales.invoices.show', false],
            SalesPayment::class      => ['SP', 'badge-success', 'sales.payments.show', false],
            SalesReturn::class       => ['SRET', 'badge-warning', 'sales.returns.show', false],
            StockOpnameCount::class  => ['OPN', 'badge-confirmed', 'inventory.stock-opnames.show', true],
            StockOpname::class       => ['ADJ', 'badge-confirmed', 'inventory.opname.show', true],
            WarehouseTransfer::class => ['TRF', 'badge-primary', 'inventory.transfers.show', true],
            JournalEntry::class      => ['JRN', 'badge-secondary', 'accounting.journals.show', false],
            CashBankReceipt::class   => ['CBR', 'badge-success', 'accounting.cash-bank-receipts.show', false],
            CashBankExpense::class   => ['CBE', 'badge-danger', 'accounting.cash-bank-expenses.show', false],
            DebitNote::class         => ['DN', 'badge-warning', 'accounting.debit-notes.show', false],
            CreditNote::class        => ['CN', 'badge-warning', 'accounting.credit-notes.show', false],
        ];

        $meta = $map[$this->approvable_type] ?? ['DOC', 'badge-confirmed', null, false];
        if ($this->approvable_type === JournalEntry::class && $doc?->reference_type === 'OpeningBalance') {
            $meta = ['OPB', 'badge-info', 'accounting.opening-balance.index', false];
        }

        return [
            'docNum'      => $docNum,
            'typeLabel'   => $meta[0],
            'badgeClass'  => $meta[1],
            'docRoute'    => ($meta[2] && \Illuminate\Support\Facades\Route::has($meta[2]))
                ? ($meta[2] === 'accounting.opening-balance.index' ? route($meta[2]) : ($id ? route($meta[2], $id) : '#'))
                : '#',
            'hasNoAmount' => $meta[3],
        ];
    }
}
