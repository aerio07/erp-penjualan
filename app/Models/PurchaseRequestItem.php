<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseRequestItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_request_id',
        'product_id',
        'fixed_asset_id',
        'qty',
        'qty_ordered',
        'notes',
    ];

    protected $casts = [
        'qty'         => 'integer',
        'qty_ordered' => 'integer',
    ];

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function fixedAsset(): BelongsTo
    {
        return $this->belongsTo(FixedAsset::class);
    }

    public function getItemNameAttribute(): string
    {
        return $this->product?->name ?? $this->fixedAsset?->name ?? '-';
    }

    public function getItemCodeAttribute(): string
    {
        return $this->product?->sku ?? $this->fixedAsset?->asset_code ?? '-';
    }

    public function getQtyRemainingAttribute(): int
    {
        return max(0, $this->qty - $this->qty_ordered);
    }
}