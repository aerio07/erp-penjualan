@extends('layouts.app')
@section('title', 'Detail Pembayaran Piutang - ' . ($payment->payment_number ?? $payment->voucher_number))
@section('page-title', 'Detail Pembayaran Piutang')

@section('content')
@php
    $inv = $invoice ?? $payment->salesInvoice;
    $paidOther = $otherPaid ?? 0;
    $maxAllow = $maxAllowed ?? ($inv ? max(0, $inv->effective_total_amount - $paidOther) : 0);
    $remainingAfter = max(0, $maxAllow - (float) $payment->amount);
    $paymentTypeLabel = $payment->payment_type === 'kas' ? 'Kas (BKM)' : 'Bank (BBM)';
    $methodLabel = match ($payment->method) {
        'transfer' => 'Bank Transfer (BBM)',
        'cek'      => 'Cek Bank (BBM)',
        'cash'     => 'Kas / Tunai (BKM)',
        default    => strtoupper((string) $payment->method) . ' (' . $payment->voucher_type . ')',
    };
@endphp
<div class="animate-in">
    {{-- Hidden Form for Post & Delete --}}
    @if($payment->status->isEditable())
    @can('sales.payments.post')
    <form id="form-post-payment" method="POST" action="{{ route('sales.payments.post', $payment) }}" style="display:none;">
        @csrf
    </form>
    @endcan
    @can('sales.payments.delete')
    <form id="form-delete-payment" method="POST" action="{{ route('sales.payments.destroy', $payment) }}" style="display:none;">
        @csrf
        @method('DELETE')
    </form>
    @endcan
    @endif

    <x-detail-header 
        :title="'Detail Penerimaan Piutang #' . ($payment->payment_number ?? $payment->voucher_number)" 
        :subtitle="'Ref. Invoice: ' . ($inv->invoice_number ?? '-') . ' · Customer: ' . ($inv->salesOrder->customer->name ?? '-')"
        :status="$payment->status"
        :back-url="route('sales.payments.index')"
    >
        <x-slot:actions>
            <x-unpost-button :document="$payment" />
            @if($payment->status->isEditable())
                @can('sales.payments.post')
                <button type="button" class="btn btn-primary"
                    data-confirm-swal="form-post-payment"
                    data-swal-title="Ajukan Approval Penerimaan Piutang"
                    data-swal-html="Ajukan penerimaan piutang sebesar <strong>Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong> ke menu Approval?<br><span style='font-size:12.5px; color:#64748b;'>Jurnal akuntansi akan tercatat setelah disetujui.</span>"
                    data-swal-icon="question"
                    data-swal-icon-color="#2563eb"
                    data-swal-btn-text="Ya, Ajukan Approval"
                    data-swal-btn-icon="fa-solid fa-paper-plane"
                    data-swal-btn-class="btn btn-primary"
                >
                    <i class="fa-solid fa-paper-plane"></i> Ajukan Approval
                </button>
                @endcan

                @can('sales.payments.delete')
                <button type="button" class="btn btn-danger"
                    data-confirm-swal="form-delete-payment"
                    data-swal-title="Hapus Draft Penerimaan"
                    data-swal-html="Hapus draft penerimaan piutang <strong>#{{ $payment->payment_number ?? $payment->voucher_number }}</strong>?"
                    data-swal-icon="warning"
                    data-swal-btn-text="Ya, Hapus Draft"
                    data-swal-btn-icon="fa-solid fa-trash"
                    data-swal-btn-class="btn btn-danger"
                >
                    <i class="fa-solid fa-trash"></i> Hapus Draft
                </button>
                @endcan
            @elseif($payment->isPosted())
                @can('sales.payments.print')
                <a href="{{ route('pdf.sales-payment', $payment) }}" target="_blank" class="btn btn-secondary">
                    <i class="fa-solid fa-file-pdf"></i> PDF
                </a>
                @endcan
            @endif
        </x-slot:actions>
    </x-detail-header>

    @if(session('success'))
    <div class="alert alert-success" style="margin-bottom: 16px; display: flex; align-items: center; gap: 10px;">
        <i class="fa-solid fa-circle-check" style="font-size: 18px;"></i>
        <div>{{ session('success') }}</div>
    </div>
    @endif

    @if($payment->status->isEditable() && !($piutangConfigured ?? true))
    <div style="margin-bottom: 16px; padding: 12px 16px; background: #fffbeb; border: 1px solid #f59e0b; border-radius: 10px; color: #92400e; display: flex; align-items: flex-start; gap: 10px; font-size: 13px;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size: 18px; color: #d97706; margin-top: 2px;"></i>
        <div>
            <strong>Peringatan Interface Akuntansi:</strong> Variabel <code>var_ar</code> belum di-setting pada Interface Akuntansi. Penerimaan tidak dapat diposting sebelum diatur di
            <a href="{{ route('accounting.interfaces.index') }}" style="color: #b45309; font-weight: 700; text-decoration: underline;">Menu Interface Akuntansi</a>.
        </div>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger" style="margin-bottom: 16px; display: flex; align-items: center; gap: 10px;">
        <i class="fa-solid fa-circle-exclamation" style="font-size: 18px;"></i>
        <div>{{ session('error') }}</div>
    </div>
    @endif

    <div class="grid grid-3" style="margin-bottom:20px;">
        {{-- Left: Detail Penerimaan (2 Columns, sama seperti layout Edit) --}}
        <div class="card" style="grid-column:span 2;">
            <div class="card-header">
                <h3>Detail Penerimaan</h3>
                <x-status-badge :status="$payment->status" />
            </div>
            <div class="card-body">
                <div class="form-row form-row-2" style="margin-bottom:14px;">
                    <div class="form-group">
                        <label class="form-label">No. Pembayaran</label>
                        <input type="text" class="form-control" value="{{ $payment->payment_number ?? $payment->voucher_number }}" readonly style="background:var(--bg-muted, #f1f5f9); color:var(--primary); font-weight:700; height:42px;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal Diterima</label>
                        <input type="text" class="form-control" value="{{ $payment->payment_date ? $payment->payment_date->format('d/m/Y') : '-' }}" readonly style="background:var(--bg-muted, #f1f5f9); font-weight:600; height:42px;">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">No. Invoice</label>
                    <input type="text" class="form-control" value="{{ $inv->invoice_number ?? '-' }}" readonly style="background:var(--bg-muted, #f1f5f9); color:var(--primary); font-weight:700; height:42px;">
                </div>

                <div class="form-group">
                    <label class="form-label">Nominal Diterima (Rp)</label>
                    <input type="text" class="form-control" value="Rp {{ number_format($payment->amount, 0, ',', '.') }}" readonly style="background:var(--bg-muted, #f1f5f9); color:var(--success); font-weight:700; font-size:15px; height:42px;">
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label class="form-label">Tipe Pembayaran</label>
                        <input type="text" class="form-control" value="{{ $paymentTypeLabel }}" readonly style="background:var(--bg-muted, #f1f5f9); font-weight:600; height:42px;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Metode Pembayaran</label>
                        <input type="text" class="form-control" value="{{ $methodLabel }}" readonly style="background:var(--bg-muted, #f1f5f9); font-weight:600; height:42px;">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Akun Kas / Bank (COA)</label>
                    <input type="text" class="form-control" value="{{ $payment->chartOfAccount ? '[' . $payment->chartOfAccount->code . '] ' . $payment->chartOfAccount->name : '-' }}" readonly style="background:var(--bg-muted, #f1f5f9); font-weight:600; height:42px;">
                </div>

                <div class="form-group">
                    <label class="form-label">No. Referensi / Bukti Transfer</label>
                    <input type="text" class="form-control" value="{{ $payment->reference_number ?: '-' }}" readonly style="background:var(--bg-muted, #f1f5f9); height:42px;">
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Catatan</label>
                    <textarea class="form-control" rows="2" readonly style="background:var(--bg-muted, #f1f5f9);">{{ $payment->notes ?: '-' }}</textarea>
                </div>
            </div>
        </div>

        {{-- Right: Status Tagihan & Sisa Card (sama seperti layout Edit) --}}
        <div class="card">
            <div class="card-header"><h3>Status Tagihan & Sisa</h3></div>
            <div class="card-body">
                <div style="display:flex; flex-direction:column; gap:12px; font-size:14px;">
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary);">Customer</div>
                        <div style="font-weight:600;">{{ $inv->salesOrder->customer->name ?? '-' }}</div>
                        @if($inv?->salesOrder?->customer?->phone)
                            <div style="font-size:11.5px; color:var(--text-secondary); margin-top:2px;">
                                <i class="fa-solid fa-phone" style="font-size:10px;"></i> {{ $inv->salesOrder->customer->phone }}
                            </div>
                        @endif
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary);">Jatuh Tempo</div>
                        <div style="font-weight:600;">{{ $inv?->due_date ? $inv->due_date->format('d F Y') : '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary);">Dicatat Oleh</div>
                        <div style="font-weight:600;">{{ $payment->user->name ?? 'Staff Finance' }}</div>
                    </div>
                    <hr style="border:none; border-top:1px solid var(--border);">
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:var(--text-secondary);">Total Tagihan Efektif</span>
                        <span style="font-weight:600;">Rp {{ number_format($inv->effective_total_amount ?? 0, 0, ',', '.') }}</span>
                    </div>
                    @if(($inv->total_reversed_amount ?? 0) > 0)
                        <div style="display:flex; justify-content:space-between; color:var(--danger);">
                            <span>Pengurang Retur</span>
                            <span style="font-weight:600;">- Rp {{ number_format($inv->total_reversed_amount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if($paidOther > 0)
                        <div style="display:flex; justify-content:space-between; color:var(--success);">
                            <span>Pembayaran Lain Lalu</span>
                            <span style="font-weight:600;">Rp {{ number_format($paidOther, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div style="display:flex; justify-content:space-between; color:var(--primary); font-size:14.5px; font-weight:600;">
                        <span>Nominal Pembayaran Ini</span>
                        <span>Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
                    </div>
                    <hr style="border:none; border-top:1px dashed var(--border);">
                    <div style="display:flex; justify-content:space-between; font-size:14px;">
                        <span style="font-weight:600;">Sisa Piutang Akhir</span>
                        <span style="color:{{ $remainingAfter <= 0.01 ? 'var(--success)' : 'var(--danger)' }}; font-weight:700; font-size:15.5px;">
                            Rp {{ number_format($remainingAfter, 0, ',', '.') }}
                        </span>
                    </div>

                    <div style="margin-top:6px;">
                        @if($remainingAfter <= 0.01 && $payment->amount > 0)
                            <span class="badge badge-done" style="font-size:12px; padding:6px 12px; display:inline-block;">
                                <i class="fa-solid fa-circle-check"></i> Status Tagihan: Lunas Penuh
                            </span>
                        @else
                            <span class="badge badge-pending" style="font-size:12px; padding:6px 12px; display:inline-block;">
                                <i class="fa-solid fa-clock-rotate-left"></i> Status Tagihan: Cicilan
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
