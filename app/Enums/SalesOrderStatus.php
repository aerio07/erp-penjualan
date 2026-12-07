<?php

namespace App\Enums;

enum SalesOrderStatus: string
{
    case Draft              = 'draft';
    case Revised            = 'revised';
    case WaitingApproval    = 'waiting_approval';
    case Confirmed          = 'confirmed';
    case PartiallyDelivered = 'partially_delivered';
    case Done               = 'done';
    case Rejected           = 'rejected';
    case Cancelled          = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft              => 'Draft',
            self::Revised            => 'Need Revision',
            self::WaitingApproval    => 'In Approve',
            self::Confirmed          => 'Approve',
            self::PartiallyDelivered => 'Partially Delivered',
            self::Done               => 'Done',
            self::Rejected           => 'Rejected',
            self::Cancelled          => 'Cancelled',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft              => 'badge-secondary',
            self::Revised            => 'badge-warning',
            self::WaitingApproval    => 'badge-warning',
            self::Confirmed          => 'badge-info',
            self::PartiallyDelivered => 'badge-warning',
            self::Done               => 'badge-success',
            self::Rejected           => 'badge-danger',
            self::Cancelled          => 'badge-dark',
        };
    }

    /** Apakah SO bisa dibuatkan Surat Jalan? */
    public function canCreateDelivery(): bool
    {
        return in_array($this, [self::Confirmed, self::PartiallyDelivered]);
    }

    /** Apakah SO sudah tutup (tidak bisa dimodifikasi)? */
    public function isClosed(): bool
    {
        return in_array($this, [self::Done, self::Cancelled]);
    }
}
