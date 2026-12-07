<?php

namespace App\Enums;

/**
 * Dipakai untuk PURCHASE Invoice DAN SALES Invoice — status lifecycle sama persis.
 * Terpisah menjadi dua class agar type-hint di Model tetap presisi.
 */
enum PurchaseInvoiceStatus: string
{
    case Draft           = 'draft';
    case WaitingApproval = 'waiting_approval';
    case Revised         = 'revised';
    case Rejected        = 'rejected';
    case Unpaid          = 'unpaid';
    case Partial         = 'partial';
    case Paid            = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Draft           => 'Draft',
            self::WaitingApproval => 'In Approve',
            self::Revised         => 'Need Revision',
            self::Rejected        => 'Rejected',
            self::Unpaid          => 'Unpaid',
            self::Partial         => 'Partial',
            self::Paid            => 'Paid',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft           => 'badge-secondary',
            self::WaitingApproval => 'badge-warning',
            self::Revised         => 'badge-warning',
            self::Rejected        => 'badge-danger',
            self::Unpaid          => 'badge-danger',
            self::Partial         => 'badge-warning',
            self::Paid            => 'badge-success',
        };
    }

    public function isDraft(): bool
    {
        return $this === self::Draft;
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Revised, self::Rejected]);
    }

    public function isPendingApproval(): bool
    {
        return $this === self::WaitingApproval;
    }

    /** Apakah invoice sudah di-post (sudah membentuk jurnal akuntansi)? */
    public function isPosted(): bool
    {
        return in_array($this, [self::Unpaid, self::Partial, self::Paid]);
    }

    public function isPaid(): bool
    {
        return $this === self::Paid;
    }
}
