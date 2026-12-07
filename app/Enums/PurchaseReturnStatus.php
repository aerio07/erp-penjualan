<?php

namespace App\Enums;

enum PurchaseReturnStatus: string
{
    case Draft           = 'draft';
    case WaitingApproval = 'waiting_approval';
    case Revised         = 'revised';
    case Rejected        = 'rejected';
    case Sent            = 'sent';
    case Completed       = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft           => 'Draft',
            self::WaitingApproval => 'In Approve',
            self::Revised         => 'Need Revision',
            self::Rejected        => 'Rejected',
            self::Sent            => 'Sent',
            self::Completed       => 'Done',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft           => 'badge-secondary',
            self::WaitingApproval => 'badge-warning',
            self::Revised         => 'badge-warning',
            self::Rejected        => 'badge-danger',
            self::Sent            => 'badge-warning',
            self::Completed       => 'badge-success',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Revised, self::Rejected]);
    }

    public function isPendingApproval(): bool
    {
        return $this === self::WaitingApproval;
    }

    public function isCompleted(): bool
    {
        return $this === self::Completed;
    }
}
