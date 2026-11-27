<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetDepreciationSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_confirmation_id',
        'fixed_asset_id',
        'period_number',
        'depreciation_date',
        'book_value_before',
        'depreciation_expense',
        'accumulated_depreciation',
        'book_value_after',
        'status',
        'journal_entry_id',
        'posted_by',
        'posted_at',
    ];

    protected $casts = [
        'period_number'            => 'integer',
        'depreciation_date'        => 'date',
        'book_value_before'        => 'decimal:2',
        'depreciation_expense'     => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
        'book_value_after'         => 'decimal:2',
        'posted_at'                => 'datetime',
    ];

    public function assetConfirmation(): BelongsTo
    {
        return $this->belongsTo(AssetConfirmation::class);
    }

    public function fixedAsset(): BelongsTo
    {
        return $this->belongsTo(FixedAsset::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isPosted(): bool
    {
        return $this->status === 'posted';
    }

    public function isStopped(): bool
    {
        return $this->status === 'stopped';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Pending',
            'posted'  => 'Posted',
            'stopped' => 'Dihentikan',
            default   => ucfirst((string) $this->status),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'badge-pending',
            'posted'  => 'badge-done',
            'stopped' => 'badge-cancelled',
            default   => 'badge-neutral',
        };
    }
}
