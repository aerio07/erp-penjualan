<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameCountItem extends Model
{
    protected $fillable = [
        'stock_opname_count_id',
        'product_id',
        'system_qty',
        'physical_qty',
        'difference',
        'notes',
    ];

    public function stockOpnameCount(): BelongsTo
    {
        return $this->belongsTo(StockOpnameCount::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
