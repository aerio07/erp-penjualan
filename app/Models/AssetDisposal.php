<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetDisposal extends Model
{
    use HasFactory;

    protected $fillable = [
        'disposal_number',
        'fixed_asset_id',
        'disposal_date',
        'disposal_type',
        'acquisition_cost',
        'accumulated_depreciation',
        'book_value',
        'disposal_amount',
        'tax_rate',
        'tax_amount',
        'total_amount',
        'gain_loss',
        'payment_account_id',
        'gain_loss_account_id',
        'reason',
        'notes',
        'status',
        'journal_entry_id',
        'created_by',
        'posted_by',
        'posted_at',
    ];

    protected $casts = [
        'disposal_date'            => 'date',
        'posted_at'                => 'datetime',
        'acquisition_cost'         => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
        'book_value'               => 'decimal:2',
        'disposal_amount'          => 'decimal:2',
        'tax_rate'                 => 'decimal:2',
        'tax_amount'               => 'decimal:2',
        'total_amount'             => 'decimal:2',
        'gain_loss'                => 'decimal:2',
    ];

    public function fixedAsset(): BelongsTo
    {
        return $this->belongsTo(FixedAsset::class);
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'payment_account_id');
    }

    public function gainLossAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'gain_loss_account_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isPosted(): bool
    {
        return $this->status === 'posted';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function getDisposalTypeLabelAttribute(): string
    {
        return match ($this->disposal_type) {
            'sold'     => 'Dijual',
            'disposed' => 'Rusak',
            default    => ucfirst((string) $this->disposal_type),
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft'     => 'Draft',
            'posted'    => 'Posted',
            'cancelled' => 'Dibatalkan',
            default     => ucfirst((string) $this->status),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'draft'     => 'badge-pending',
            'posted'    => 'badge-done',
            'cancelled' => 'badge-cancelled',
            default     => 'badge-neutral',
        };
    }
}
