<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitBusiness extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'unit_businesses';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'code',
        'name',
        'address',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function interfaces(): HasMany
    {
        return $this->hasMany(AppInterface::class, 'unit_bussiness_id');
    }
}
