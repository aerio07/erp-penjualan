<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Draft           = 'draft';
    case WaitingApproval = 'waiting_approval';
    case Revised         = 'revised';
    case Rejected        = 'rejected';
    case Posted          = 'posted';

    public function label(): string
    {
        return match ($this) {
            self::Draft           => 'Draft',
            self::WaitingApproval => 'In Approve',
            self::Revised         => 'Need Revision',
            self::Rejected        => 'Rejected',
            self::Posted          => 'Posted',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft           => 'badge-secondary',
            self::WaitingApproval => 'badge-warning',
            self::Revised         => 'badge-warning',
            self::Rejected        => 'badge-danger',
            self::Posted          => 'badge-success',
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

    public function isPosted(): bool
    {
        return $this === self::Posted;
    }
}
