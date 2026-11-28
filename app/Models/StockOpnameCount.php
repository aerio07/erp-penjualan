<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpnameCount extends Model
{
    protected $fillable = [
        'opname_number',
        'warehouse_id',
        'user_id',
        'opname_date',
        'status',
        'notes',
        'rejection_reason',
        'confirmed_by',
        'confirmed_at',
    ];

    protected $casts = [
        'opname_date'  => 'date',
        'confirmed_at' => 'datetime',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameCountItem::class);
    }

    public function stockAdjustments(): HasMany
    {
        return $this->hasMany(StockOpname::class, 'stock_opname_count_id');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isWaitingApproval(): bool
    {
        return $this->status === 'waiting_approval';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function isRevised(): bool
    {
        return $this->status === 'revised';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function canSubmitApproval(): bool
    {
        return in_array($this->status, ['draft', 'revised'], true);
    }

    public function canEdit(): bool
    {
        return in_array($this->status, ['draft', 'revised'], true);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft'            => 'Draft',
            'waiting_approval' => 'Waiting Approval',
            'confirmed'        => 'Confirmed',
            'revised'          => 'Perlu Revisi',
            'rejected'         => 'Ditolak',
            default            => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'confirmed'        => 'badge-done',
            'waiting_approval' => 'badge-warning',
            'revised'          => 'badge-warning',
            'rejected'         => 'badge-cancelled',
            default            => 'badge-pending',
        };
    }
}
