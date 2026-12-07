@props(['status' => 'draft', 'label' => null])

@php
    $rawStatus = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $s = strtolower(trim($rawStatus));
    $enumLabel = ($status instanceof \BackedEnum && method_exists($status, 'label')) ? $status->label() : null;
    
    // Mapping warna & kelas Tailwind per status enum
    $badgeClasses = match($s) {
        // Success (Hijau)
        'done', 'completed', 'paid', 'approved', 'passed', 'baik', 'posted', 'in', 'pkp' => 
            'bg-status-success-bg text-status-success-text border border-status-success-text/20',
        
        // Active / Sent / Confirmed (Biru)
        'confirmed', 'sent', 'received', 'out' => 
            'bg-status-active-bg text-status-active-text border border-status-active-text/20',
        
        // Pending / Warning (Oranye / Amber)
        'waiting_approval', 'in_approval', 'in_process', 'pending', 'partially_received', 'partially_delivered', 'partial', 'in_progress', 'sold_as_reject', 'return_out', 'revised' => 
            'bg-status-pending-bg text-status-pending-text border border-status-pending-text/30',
        
        // Danger / Cancelled / Rejected / Damage (Merah / Rose)
        'cancelled', 'rejected', 'failed', 'unpaid', 'rusak', 'write_off', 'return_in_damaged', 'reject_out' => 
            'bg-status-danger-bg text-status-danger-text border border-status-danger-text/20',
        
        // Info / In Transit / Transfer (Indigo / Cyan)
        'in_transit', 'transfer_in', 'transfer_out', 'return_in' => 
            'bg-primary-fixed-dim text-on-primary-fixed-variant border border-primary-fixed/40',
        
        // Adjustment / Special (Purple / Slate)
        'adjustment' => 
            'bg-purple-100 text-purple-800 border border-purple-200',

        // Neutral / Non-PKP / Draft
        'draft', 'non_pkp' => 
            'bg-status-neutral-bg text-status-neutral-text border border-border-medium',

        // Fallback Default Neutral (Gray)
        default => 
            'bg-status-neutral-bg text-status-neutral-text border border-border-medium'
    };

    // Formatted label jika tidak di-override
    $displayLabel = $label ?? $enumLabel ?? match($s) {
        'waiting_approval', 'in_approval', 'in_process' => 'IN APPROVE',
        'confirmed', 'approved' => 'APPROVE',
        'revised' => 'NEED REVISION',
        'rejected' => 'REJECTED',
        'partially_received' => 'PARTIALLY RECEIVED',
        'partially_delivered' => 'PARTIALLY DELIVERED',
        'return_in_damaged' => 'DAMAGED RETURN',
        'sold_as_reject' => 'SOLD AS REJECT',
        'in_transit' => 'IN TRANSIT',
        'in_progress' => 'IN PROGRESS',
        'write_off' => 'WRITE OFF',
        'pkp' => 'PKP',
        'non_pkp' => 'NON-PKP',
        default => strtoupper(str_replace('_', ' ', $s))
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold tracking-wider uppercase whitespace-nowrap ' . $badgeClasses]) }}>
    {{ $displayLabel }}
</span>
