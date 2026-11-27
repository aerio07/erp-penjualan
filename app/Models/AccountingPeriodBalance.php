<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingPeriodBalance extends Model
{
    protected $fillable = [
        'accounting_period_id',
        'chart_of_account_id',
        'opening_balance',
        'period_debit',
        'period_credit',
        'closing_balance',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'period_debit'    => 'decimal:2',
        'period_credit'   => 'decimal:2',
        'closing_balance' => 'decimal:2',
    ];

    public function accountingPeriod(): BelongsTo
    {
        return $this->belongsTo(AccountingPeriod::class);
    }

    public function chartOfAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class);
    }
}
