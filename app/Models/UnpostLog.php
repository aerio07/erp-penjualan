<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnpostLog extends Model
{
    protected $fillable = [
        'document_type', 'reference_type', 'reference_id', 'document_number', 'document_date',
        'previous_status', 'journal_entry_number', 'journal_snapshot', 'reason',
        'unposted_by', 'unposted_at',
    ];

    protected $casts = [
        'document_date'    => 'date',
        'journal_snapshot' => 'array',
        'unposted_at'      => 'datetime',
    ];

    public function unpostedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unposted_by');
    }
}
