<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class ChartOfAccount extends Model
{
    protected $fillable = [
        'parent_id', 'code', 'name', 'type', 'normal_balance', 'description', 'is_active', 'is_cash_bank'
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'is_cash_bank' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(ChartOfAccount::class, 'parent_id')->orderBy('code');
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function getFullNameAttribute(): string
    {
        return "[{$this->code}] {$this->name}";
    }

    /**
     * Dapatkan semua akun leaf (akun transaksi paling ujung yang tidak punya anak lagi)
     * di bawah akun ini secara rekursif.
     */
    public function getLeafDescendants(): Collection
    {
        $leaves = collect();
        $children = $this->children()->where('is_active', true)->get();

        foreach ($children as $child) {
            if ($child->children()->where('is_active', true)->exists()) {
                $leaves = $leaves->merge($child->getLeafDescendants());
            } else {
                $leaves->push($child);
            }
        }

        return $leaves->sortBy('code')->values();
    }

    /**
     * Dapatkan semua akun leaf (jika akun ini sendiri leaf, kembalikan akun ini;
     * jika akun ini induk, kembalikan seluruh leaf keturunannya).
     */
    public function getLeafAccounts(): Collection
    {
        if (!$this->children()->where('is_active', true)->exists()) {
            return collect([$this]);
        }

        return $this->getLeafDescendants();
    }

    /**
     * Ambil semua sub-akun Kas aktif yang siap pakai (leaf).
     * Mendukung hierarki 3 level:
     * Level 1: Kas & Bank -> Level 2: Kas -> Level 3: Kas Kecil, Kas Besar, Kas USD, dll.
     */
    public static function getActiveKasAccounts(): Collection
    {
        // 1. Cari cabang akun 'Kas' (anak dari Kas & Bank yang mewadahi kas)
        $kasBranch = static::where('is_active', true)
            ->where(function ($q) {
                $q->whereRaw('LOWER(TRIM(name)) = ?', ['kas'])
                  ->orWhere(function ($q2) {
                      $q2->whereRaw('LOWER(name) LIKE ?', ['kas %'])
                         ->whereRaw('LOWER(name) NOT LIKE ?', ['%bank%']);
                  });
            })
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%&%']) // Bukan 'Kas & Bank'
            ->first();

        if ($kasBranch) {
            $leaves = $kasBranch->getLeafAccounts();
            if ($leaves->isNotEmpty()) {
                return $leaves;
            }
        }

        // 2. Jika cabang 'Kas' belum dibuat, periksa anak-anak di bawah 'Kas & Bank'
        $kasBankParent = static::where('is_active', true)
            ->where(function ($q) {
                $q->where('code', '1-1000')
                  ->orWhere('code', '1-1100')
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%kas & bank%']);
            })->first();

        if ($kasBankParent) {
            $kasLeaves = $kasBankParent->getLeafAccounts()->filter(function ($acc) {
                $name = strtolower($acc->name);
                return !str_contains($name, 'bank') || str_contains($name, 'kas');
            });

            if ($kasLeaves->isNotEmpty()) {
                return $kasLeaves->values();
            }

            return collect([$kasBankParent]);
        }

        // 3. Fallback umum
        return static::where('is_active', true)
            ->whereDoesntHave('children')
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%kas%'])
                  ->orWhere('code', 'like', '1-11%');
            })
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%bank%'])
            ->orderBy('code')
            ->get();
    }

    /**
     * Ambil semua sub-akun Bank aktif yang siap pakai (leaf).
     * Mendukung hierarki 3 level:
     * Level 1: Kas & Bank -> Level 2: Bank -> Level 3: Bank BCA, Bank Mandiri, Bank BNI, dll.
     */
    public static function getActiveBankAccounts(): Collection
    {
        // 1. Cari cabang akun 'Bank' (anak dari Kas & Bank yang mewadahi bank)
        $bankBranch = static::where('is_active', true)
            ->where(function ($q) {
                $q->whereRaw('LOWER(TRIM(name)) = ?', ['bank'])
                  ->orWhere(function ($q2) {
                      $q2->whereRaw('LOWER(name) LIKE ?', ['bank %'])
                         ->whereRaw('LOWER(name) NOT LIKE ?', ['%kas%']);
                  });
            })
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%&%']) // Bukan 'Kas & Bank'
            ->first();

        if ($bankBranch) {
            $leaves = $bankBranch->getLeafAccounts();
            if ($leaves->isNotEmpty()) {
                return $leaves;
            }
        }

        // 2. Jika cabang 'Bank' belum dibuat, periksa anak-anak bank di bawah 'Kas & Bank'
        $kasBankParent = static::where('is_active', true)
            ->where(function ($q) {
                $q->where('code', '1-1000')
                  ->orWhere('code', '1-1100')
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%kas & bank%']);
            })->first();

        if ($kasBankParent) {
            $bankLeaves = $kasBankParent->getLeafAccounts()->filter(function ($acc) {
                $name = strtolower($acc->name);
                return str_contains($name, 'bank') || preg_match('/\b(bca|mandiri|bni|bri|cimb|danamon|permata|bsi)\b/i', $name);
            });

            if ($bankLeaves->isNotEmpty()) {
                return $bankLeaves->values();
            }

            return collect([$kasBankParent]);
        }

        // 3. Fallback umum
        return static::where('is_active', true)
            ->whereDoesntHave('children')
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%bank%'])
                  ->orWhere('code', 'like', '1-111%')
                  ->orWhere('code', 'like', '1-112%')
                  ->orWhere('code', 'like', '1-115%');
            })
            ->orderBy('code')
            ->get();
    }

    /**
     * Scope: ambil semua akun Kas & Bank aktif.
     * Dipakai bersama oleh ReportController::cashFlow() dan CashFlowForecast.
     */
    public function scopeCashAndBank($query)
    {
        return $query->where(function ($q) {
            $q->where('is_cash_bank', true)
              ->orWhere('code', 'LIKE', '1-11%');
        })->where('is_active', true);
    }
}
