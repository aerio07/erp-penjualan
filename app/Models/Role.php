<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const SUPERADMIN = 'superadmin';

    /**
     * Permission yang hanya boleh dimiliki Super Admin (arahan: closing, unclose & unpost
     * khusus Super Admin). Tidak bisa dicentang untuk role lain, supaya admin yang punya akses
     * edit role tidak bisa memberi dirinya sendiri hak tersebut.
     */
    public const SUPERADMIN_ONLY = [
        'accounting.periods.close',
        'accounting.periods.reopen',
        'accounting.unpost.unpost',
        'accounting.unpost-logs.view',
        'master.roles.view',
        'master.roles.create',
        'master.roles.edit',
        'master.roles.delete',
    ];

    /** role_id => [permission name => true], cache per request */
    private static array $permissionCache = [];

    protected $fillable = ['name', 'slug', 'description', 'is_system'];

    protected $casts = ['is_system' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn () => self::flushPermissionCache());
        static::deleted(fn () => self::flushPermissionCache());
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->slug === self::SUPERADMIN;
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        if (in_array($permission, self::SUPERADMIN_ONLY, true)) {
            return false; // tetap ditolak walau tercatat di pivot (mis. diisi manual ke DB)
        }

        if (!isset(self::$permissionCache[$this->id])) {
            self::$permissionCache[$this->id] = array_fill_keys(
                $this->permissions()->pluck('name')->all(), true
            );
        }

        return isset(self::$permissionCache[$this->id][$permission]);
    }

    /**
     * Simpan hak akses role. Permission khusus Super Admin selalu dibuang.
     */
    public function syncPermissionNames(array $names): void
    {
        $names = array_values(array_diff($names, self::SUPERADMIN_ONLY));
        $this->permissions()->sync(Permission::whereIn('name', $names)->pluck('id'));
        self::flushPermissionCache();
    }

    public static function flushPermissionCache(): void
    {
        self::$permissionCache = [];
    }
}
