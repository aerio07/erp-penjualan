@extends('layouts.app')
@section('title', 'Detail Pembayaran Piutang - ' . $payment->voucher_number)
@section('page-title', 'Detail Pembayaran Piutang')

@section('content')
<div class="animate-in">
    {{-- Hidden Form for Post & Delete --}}
    @if($payment->isDraft())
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
        :title="'Penerimaan Piutang #' . $payment->voucher_number" 
        :subtitle="'Ref. Invoice: ' . ($payment->salesInvoice->invoice_number ?? '-') . ' · Customer: ' . ($payment->salesInvoice->salesOrder->customer->name ?? '-')"
        :status="$payment->status"
        :back-url="route('sales.payments.index')"
    >
        <x-slot:actions>
            <x-unpost-button :document="$payment" />
            @if($payment->isDraft())
                
                @can('sales.payments.post')
                <button type="button" class="btn btn-primary"
                    data-confirm-swal="form-post-payment"
                    data-swal-title="Posting Penerimaan Piutang"
                    data-swal-html="Posting penerimaan piutang sebesar <strong>Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong> sekarang?<br><span style='font-size:12.5px; color:#64748b;'>Jurnal akuntansi otomatis terbentuk dan status tagihan invoice penjualan akan diperbarui.</span>"
                    data-swal-icon="question"
                    data-swal-icon-color="#2563eb"
                    data-swal-btn-text="Ya, Posting Pembayaran"
                    data-swal-btn-icon="fa-solid fa-check"
                    data-swal-btn-class="btn btn-primary"
                >
                    <i class="fa-solid fa-paper-plane"></i> Posting Pembayaran
                </button>
                @endcan

                @can('sales.payments.delete')
                <button type="button" class="btn btn-danger"
                    data-confirm-swal="form-delete-payment"
                    data-swal-title="Hapus Draft Penerimaan"
                    data-swal-html="Yakin ingin menghapus draft penerimaan piutang ini?<br><span style='font-size:12.5px; color:#64748b;'>Data draft penerimaan yang dihapus tidak dapat dikembalikan.</span>"
                    data-swal-icon="warning"
                    data-swal-btn-text="Ya, Hapus Draft"
                    data-swal-btn-icon="fa-solid fa-trash"
                    data-swal-btn-class="btn btn-danger"
                >
                    <i class="fa-solid fa-trash"></i> Hapus Draft
                </button>
                @endcan
            @elseif($payment->isPosted())
                {{-- Tombol Printout PDF: Hanya Muncul Setelah Status POSTED --}}
                @can('sales.payments.print')
                <a href="{{ route('pdf.sales-payment', $payment) }}" target="_blank" class="btn btn-secondary">
                    <i class="fa-solid fa-file-pdf"></i> PDF
                </a>
                @endcan
            @endif
        </x-slot:actions>
    </x-detail-header>

    @if(session('success'))
    <div class="alert alert-success" style="margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
        <i class="fa-solid fa-circle-check" style="font-size: 18px;"></i>
        <div>{{ session('success') }}</div>
    </div>
    @endif

    @if($payment->isDraft() && !($piutangConfigured ?? true))
    <div style="margin-bottom: 20px; padding: 12px 16px; background: #fffbeb; border: 1px solid #f59e0b; border-radius: 10px; color: #92400e; display: flex; align-items: flex-start; gap: 10px; font-size: 13px;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size: 18px; color: #d97706; margin-top: 2px;"></i>
        <div>
            <strong>Peringatan Interface Akuntansi:</strong> Variabel <code>var_ar</code> belum di-setting pada Interface Akuntansi. Posting penerimaan akan ditolak hingga akun piutang usaha diatur di
            <a href="{{ route('accounting.interfaces.index') }}" style="color: #b45309; font-weight: 700; text-decoration: underline;">Menu Interface Akuntansi</a>.
        </div>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger" style="margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size: 18px;"></i>
        <div>{{ session('error') }}</div>
    </div>
    @endif

    <div class="card w-full">
        <div class="card-header">
            <h3>Bukti Transaksi Penerimaan Kas / Bank</h3>
            <x-status-badge :status="$payment->status" />
        </div>
        <div class="card-body">
            <div class="form-row form-row-4" style="margin-bottom:16px;">
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">No. Pembayaran</div>
                    <div style="font-weight:700; font-size:14.5px; color:var(--primary); font-family: 'Inter', monospace;">
                        {{ $payment->payment_number ?? $payment->voucher_number }}
                    </div>
                    @if($payment->reference_number)
                        <div style="font-size:11.5px; color:var(--text-secondary); margin-top:2px;">
                            Ref: {{ $payment->reference_number }}
                        </div>
                    @endif
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Customer</div>
                    <div style="font-weight:600; font-size:14.5px; color:var(--text-primary);">
                        {{ $payment->salesInvoice->salesOrder->customer->name ?? '-' }}
                    </div>
                    @if($payment->salesInvoice->salesOrder->customer?->phone)
                        <div style="font-size:11.5px; color:var(--text-secondary); margin-top:2px;">
                            <i class="fa-solid fa-phone" style="font-size:10px;"></i> {{ $payment->salesInvoice->salesOrder->customer->phone }}
                        </div>
                    @endif
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Tipe & Metode Penerimaan</div>
                    <div>
                        <span class="badge" style="background:#f1f5f9; color:#334155; border:1px solid #cbd5e1; font-weight:700;">
                            <i class="fa-solid fa-credit-card" style="margin-right:4px;"></i> {{ strtoupper($payment->method) }} ({{ $payment->voucher_type }})
                        </span>
                        @if($payment->chartOfAccount)
                            <div style="margin-top:4px; font-size:12px; font-weight:600; color:#0f172a;">
                                <i class="fa-solid fa-wallet" style="color:var(--primary); margin-right:3px;"></i> [{{ $payment->chartOfAccount->code }}] {{ $payment->chartOfAccount->name }}
                            </div>
                        @endif
                    </div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Tanggal Diterima</div>
                    <div style="font-weight:600; font-size:14px; color:var(--text-primary);">
                        {{ $payment->payment_date ? $payment->payment_date->format('d/m/Y') : '-' }}
                    </div>
                </div>
            </div>

            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px 16px; margin-bottom:16px;">
                <div style="font-size:12px; font-weight:700; color:#475569; text-transform:uppercase; margin-bottom:8px;">
                    Informasi Tagihan Invoice Terkait
                </div>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                    <div>
                        <span style="font-size:13.5px; font-weight:700; color:var(--primary);">
                            {{ $payment->salesInvoice->invoice_number }}
                        </span>
                        @if($payment->salesInvoice->salesOrder?->so_number)
                            <span style="font-size:12px; color:var(--text-secondary); margin-left:6px;">
                                (Ref. SO: #{{ $payment->salesInvoice->salesOrder->so_number }})
                            </span>
                        @endif
                    </div>
                    <div style="display:flex; gap:10px; align-items:center;">
                        <span style="font-size:13px; color:var(--text-secondary);">Status Invoice:</span>
                        <x-status-badge :status="$payment->salesInvoice->status" />
                        @can('sales.invoices.view')
                        <a href="{{ route('sales.invoices.show', $payment->salesInvoice) }}" class="btn btn-secondary btn-sm" style="font-size:11px; padding:2px 8px;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Buka Invoice
                        </a>
                        @endcan
                    </div>
                </div>
            </div>

            <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">

            <div style="display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <span style="font-size:15px; color:var(--text-secondary);">Jumlah Pembayaran Diterima:</span>
                    <div style="font-size:11.5px; color:var(--text-secondary); margin-top:2px;">
                        Dicatat oleh: <strong>{{ $payment->user->name ?? 'Staff Finance' }}</strong>
                    </div>
                </div>
                <span style="font-size:24px; font-weight:700; color:var(--success); font-family: 'Inter', monospace;">
                    Rp {{ number_format($payment->amount, 0, ',', '.') }}
                </span>
            </div>

            @if($payment->notes)
            <div style="margin-top:16px; padding:12px; background:#f8fafc; border-radius:10px; font-size:13.5px; color:var(--text-secondary); border:1px solid #e2e8f0;">
                <i class="fa-solid fa-note-sticky" style="margin-right:6px; color:#64748b;"></i> {{ $payment->notes }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
