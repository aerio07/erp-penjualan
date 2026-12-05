@extends('layouts.app')
@section('title', 'Detail Stock Opname - ' . $stockOpname->opname_number)
@section('page-title', 'Detail Stock Opname')

@section('content')
<div class="animate-in">
    @if($stockOpname->canSubmitApproval())
    <form id="form-confirm-stock-opname" method="POST" action="{{ route('inventory.stock-opnames.confirm', $stockOpname) }}" style="display:none;">
        @csrf @method('PATCH')
    </form>
    @endif

    <x-page-header
        :title="$stockOpname->opname_number"
        :back-url="route('inventory.stock-opnames.index')"
    >
        <x-slot:subtitle>
            Gudang: <strong>{{ $stockOpname->warehouse->name ?? '-' }}</strong> &bull; Tgl Opname: {{ $stockOpname->opname_date ? $stockOpname->opname_date->format('d/m/Y') : '-' }}
        </x-slot:subtitle>
        <x-slot:actions>
            @if($stockOpname->canSubmitApproval())
            <button type="button" class="btn btn-primary"
                data-confirm-swal="form-confirm-stock-opname"
                data-swal-title="Ajukan Approval"
                data-swal-html="Ajukan Stock Opname <strong>{{ $stockOpname->opname_number }}</strong> untuk persetujuan (approval)?<br><span style='font-size:12.5px; color:#64748b;'>Dokumen akan dikirim ke Menu Approval. Stok akan ditambahkan ke gudang setelah disetujui.</span>"
                data-swal-icon="question"
                data-swal-icon-color="#2563eb"
                data-swal-btn-text="Ya, Ajukan Approval"
                data-swal-btn-icon="fa-solid fa-paper-plane"
                data-swal-btn-class="btn btn-primary"
            >
                <i class="fa-solid fa-paper-plane"></i> Ajukan Approval
            </button>
            @elseif($stockOpname->isConfirmed())
            <a href="{{ route('inventory.stock-opnames.pdf', $stockOpname) }}" target="_blank" class="btn btn-secondary">
                <i class="fa-solid fa-file-pdf"></i> Cetak PDF
            </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if($stockOpname->isRevised() && $stockOpname->rejection_reason)
    <div class="card" style="margin-bottom:20px; border-left: 4px solid #f59e0b; background: #fffdf7;">
        <div class="card-body" style="display:flex; gap:12px; align-items:flex-start;">
            <i class="fa-solid fa-rotate-left" style="color:#d97706; font-size:18px; margin-top:2px;"></i>
            <div>
                <div style="font-weight:700; color:#92400e;">Dokumen Perlu Revisi</div>
                <div style="font-size:13px; color:#78350f; margin-top:2px;">Catatan Revisi: {{ $stockOpname->rejection_reason }}</div>
            </div>
        </div>
    </div>
    @elseif($stockOpname->isRejected() && $stockOpname->rejection_reason)
    <div class="card" style="margin-bottom:20px; border-left: 4px solid #ef4444; background: #fef2f2;">
        <div class="card-body" style="display:flex; gap:12px; align-items:flex-start;">
            <i class="fa-solid fa-circle-xmark" style="color:#dc2626; font-size:18px; margin-top:2px;"></i>
            <div>
                <div style="font-weight:700; color:#991b1b;">Pengajuan Ditolak</div>
                <div style="font-size:13px; color:#7f1d1d; margin-top:2px;">Alasan: {{ $stockOpname->rejection_reason }}</div>
            </div>
        </div>
    </div>
    @endif

    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <h3>Informasi Stock Opname</h3>
            <span class="badge {{ $stockOpname->status_badge_class }}">
                {{ $stockOpname->status_label }}
            </span>
        </div>
        <div class="card-body">
            <div class="form-row form-row-2">
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Gudang</div>
                    <div style="font-weight:600;">{{ $stockOpname->warehouse->name ?? '-' }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Petugas Hitung</div>
                    <div style="font-weight:600;">{{ $stockOpname->user->name ?? '-' }}</div>
                </div>
                @if($stockOpname->isConfirmed())
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Dikonfirmasi Oleh</div>
                    <div style="font-weight:600;">
                        {{ $stockOpname->confirmer->name ?? '-' }}
                        @if($stockOpname->confirmed_at)
                            ({{ $stockOpname->confirmed_at->format('d/m/Y H:i') }})
                        @endif
                    </div>
                </div>
                @endif
            </div>

            @if($stockOpname->notes)
            <div style="margin-top:16px; padding:12px; background:#f8fafc; border-radius:10px; font-size:13.5px; color:var(--text-secondary);">
                <i class="fa-solid fa-note-sticky" style="margin-right:6px;"></i> {{ $stockOpname->notes }}
            </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>Hasil Pencatatan Fisik</h3></div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th style="width:50px;">#</th>
                        <th>Produk</th>
                        <th style="text-align:center; width:100px;">Satuan</th>
                        <th style="text-align:right; width:120px;">Stok Sistem</th>
                        <th style="text-align:right; width:120px;">Stok Fisik</th>
                        <th style="text-align:right; width:120px;">Selisih</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stockOpname->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <div style="font-weight:600;">{{ $item->product->name ?? '-' }}</div>
                            <div style="font-size:12px; color:var(--text-secondary);">{{ $item->product->sku ?? '-' }}</div>
                        </td>
                        <td style="text-align:center;">{{ $item->product->unit ?? '-' }}</td>
                        <td style="text-align:right;">{{ number_format($item->system_qty) }}</td>
                        <td style="text-align:right; font-weight:600;">{{ number_format($item->physical_qty) }}</td>
                        <td style="text-align:right; font-weight:700; color:{{ $item->difference > 0 ? 'var(--success)' : ($item->difference < 0 ? 'var(--danger)' : 'var(--text-secondary)') }};">
                            {{ $item->difference > 0 ? '+' . number_format($item->difference) : number_format($item->difference) }}
                        </td>
                        <td>{{ $item->notes ?: '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
