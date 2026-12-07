<?php

namespace App\Enums;

enum PurchaseOrderStatus: string
{
    case Draft             = 'draft';
    case Revised           = 'revised';
    case WaitingApproval   = 'waiting_approval';
    case Confirmed         = 'confirmed';
    case PartiallyReceived = 'partially_received';
    case Done              = 'done';
    case Rejected          = 'rejected';
    case Cancelled         = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft             => 'Draft',
            self::Revised           => 'Need Revision',
            self::WaitingApproval   => 'In Approve',
            self::Confirmed         => 'Approve',
            self::PartiallyReceived => 'Partially Received',
            self::Done              => 'Done',
            self::Rejected          => 'Rejected',
            self::Cancelled         => 'Cancelled',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft             => 'badge-secondary',
            self::Revised           => 'badge-warning',
            self::WaitingApproval   => 'badge-warning',
            self::Confirmed         => 'badge-info',
            self::PartiallyReceived => 'badge-warning',
            self::Done              => 'badge-success',
            self::Rejected          => 'badge-danger',
            self::Cancelled         => 'badge-dark',
        };
    }

    /** Apakah PO sudah bisa dibuatkan LPB? */
    public function canReceiveGoods(): bool
    {
        return in_array($this, [self::Confirmed, self::PartiallyReceived]);
    }

    /** Apakah PO sudah selesai sepenuhnya atau dibatalkan? */
    public function isClosed(): bool
    {
        return in_array($this, [self::Done, self::Cancelled]);
    }
}
