<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AppInterface extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'interfaces';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'unit_bussiness_id',
        'variable_id',
        'notes',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function unitBusiness(): BelongsTo
    {
        return $this->belongsTo(UnitBusiness::class, 'unit_bussiness_id');
    }

    public function m_unit_bussiness(): BelongsTo
    {
        return $this->unitBusiness();
    }

    public function interfaceVariable(): BelongsTo
    {
        return $this->belongsTo(General::class, 'variable_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(InterfaceDetail::class, 'interface_id');
    }

    public function m_interface_ds(): HasMany
    {
        return $this->details();
    }
}
