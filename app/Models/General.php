<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class General extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'generals';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'group',
        'code',
        'key1',
        'value1',
        'value2',
        'value3',
        'value4',
        'value5',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    /**
     * Scope untuk filter berdasarkan group
     */
    public function scopeByGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    /**
     * Scope untuk data aktif
     */
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }
}
