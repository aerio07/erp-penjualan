<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpname extends Model
{
    protected $fillable = [
        'opname_number', 'warehouse_id', 'stock_opname_count_id', 'adjustment_account_id',
        'user_id', 'status', 'opname_date', 'notes',
    ];

    protected $casts = ['opname_date' => 'date'];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function stockOpnameCount(): BelongsTo
    {
        return $this->belongsTo(StockOpnameCount::class, 'stock_opname_count_id');
    }

    public function adjustmentAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'adjustment_account_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class);
    }
}
