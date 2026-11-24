<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InterfaceDetail extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'interface_details';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'interface_id',
        'chart_of_account_id',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function appInterface(): BelongsTo
    {
        return $this->belongsTo(AppInterface::class, 'interface_id');
    }

    public function chartOfAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'chart_of_account_id');
    }
}
