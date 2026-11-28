<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'role_id',
    ];

    protected static function booted(): void
    {
        // users.role (slug) & users.role_id selalu disinkronkan:
        // kode lama / seeder / test yang mengisi 'role' tetap mendapat role_id yang benar.
        static::saving(function (User $user) {
            if (!$user->role && !$user->role_id) {
                $user->role = 'sales'; // sama dengan default kolom users.role
            }

            if ($user->isDirty('role_id') && $user->role_id) {
                $user->role = Role::whereKey($user->role_id)->value('slug') ?? $user->role;
            } elseif ($user->isDirty('role') || (!$user->role_id && $user->role)) {
                $user->role_id = Role::where('slug', $user->role)->value('id');
            }
        });
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    // ---- Role helpers ----

    public function hasRole(string|array $roles): bool
    {
        if (is_array($roles)) {
            return in_array($this->role, $roles);
        }
        return $this->role === $roles;
    }

    public function assignedRole(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Cek hak akses dinamis (Role & Hak Akses). Super Admin selalu boleh.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        return (bool) $this->assignedRole?->hasPermission($permission);
    }

    public function isSuperAdmin(): bool { return $this->role === Role::SUPERADMIN; }
    // Superadmin juga dianggap admin supaya semua menu & approval admin tetap terbuka
    public function isAdmin(): bool    { return in_array($this->role, ['admin', 'superadmin'], true); }
    public function isPurchasing(): bool { return $this->role === 'purchasing'; }
    public function isGudang(): bool   { return $this->role === 'gudang'; }
    public function isSales(): bool    { return $this->role === 'sales'; }
    public function isFinance(): bool  { return $this->role === 'finance'; }

    /**
     * Nama Divisi berdasarkan Role akun.
     */
    public function getDivisionNameAttribute(): string
    {
        return match($this->role) {
            'superadmin' => 'Super Administrator',
            'admin'      => 'Administrasi & Umum',
            'purchasing' => 'Purchasing / Pengadaan',
            'gudang'     => 'Gudang / Inventory',
            'sales'      => 'Sales & Marketing',
            'finance'    => 'Finance & Accounting',
            default      => $this->assignedRole?->name ?? ucfirst($this->role ?? 'Umum'),
        };
    }

    // ---- Relationships ----

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class);
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function approvalRequestsMade(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class, 'requester_id');
    }

    public function approvalRequestsHandled(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class, 'approver_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'sales_person_id');
    }
}
