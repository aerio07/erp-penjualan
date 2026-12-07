<?php

namespace App\Services;

use App\Models\ApprovalRequest;
use App\Traits\GeneratesDocumentNumber;
use Illuminate\Support\Facades\Auth;

class ApprovalService
{
    use GeneratesDocumentNumber;
    /** Threshold nilai SO yang butuh approval (dalam Rupiah) */
    const SO_APPROVAL_THRESHOLD = 50_000_000;

    /**
     * Buat approval request untuk sebuah dokumen.
     */
    public function request(string $type, int $id, float $amount, string $notes = ''): ApprovalRequest
    {
        $existing = ApprovalRequest::where('approvable_type', $type)
            ->where('approvable_id', $id)
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            $existing->update([
                'amount' => $amount,
                'notes'  => $notes,
            ]);
            return $existing;
        }

        return ApprovalRequest::create([
            'approvable_type' => $type,
            'approvable_id'   => $id,
            'status'          => 'pending',
            'request_number'  => $this->generateNumber(),
            'requester_id'    => Auth::id(),
            'amount'          => $amount,
            'notes'           => $notes,
        ]);
    }

    /**
     * Setujui approval request.
     */
    public function approve(ApprovalRequest $approval): ApprovalRequest
    {
        $approval->update([
            'status'      => 'approved',
            'approver_id' => Auth::id(),
            'approved_at' => now(),
        ]);

        return $approval->fresh();
    }

    /**
     * Tolak approval request.
     */
    public function reject(ApprovalRequest $approval, ?string $reason = null): ApprovalRequest
    {
        $approval->update([
            'status'           => 'rejected',
            'approver_id'      => Auth::id(),
            'rejection_reason' => $reason,
            'approved_at'      => now(),
        ]);

        return $approval->fresh();
    }

    /**
     * Kembalikan approval request untuk revisi.
     */
    public function revise(ApprovalRequest $approval, ?string $reason = null): ApprovalRequest
    {
        $approval->update([
            'status'           => 'revised',
            'approver_id'      => Auth::id(),
            'rejection_reason' => $reason,
            'approved_at'      => now(),
        ]);

        return $approval->fresh();
    }

    /**
     * Cek apakah amount melewati threshold dan butuh approval.
     */
    public function needsApproval(string $docType, float $amount): bool
    {
        return in_array($docType, [
            'purchase_request',
            'purchase_order',
            'sales_order',
            'goods_receipt',
            'purchase_invoice',
            'sales_invoice',
            'purchase_payment',
            'sales_payment',
            'purchase_return',
            'sales_return',
            'stock_opname',
            'warehouse_transfer',
            'journal_entry',
            'cash_bank_receipt',
            'cash_bank_expense',
            'debit_note',
            'credit_note',
        ], true);
    }

    private function generateNumber(): string
    {
        return $this->generateDocumentNumber(ApprovalRequest::class, 'request_number', 'APR');
    }
}
