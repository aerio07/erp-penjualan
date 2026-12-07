@extends('layouts.app')
@section('title', 'Detail Transfer - ' . $transfer->transfer_number)
@section('page-title', 'Detail Transfer Gudang')

@section('content')
<div class="animate-in">
    @if(in_array($transfer->status, ['draft', 'revised', 'rejected']))
    @can('inventory.transfers.ship')
    <form id="form-ship-transfer" method="POST" action="{{ route('inventory.transfers.ship', $transfer) }}" style="display:none;">
        @csrf @method('PATCH')
    </form>
    @endcan
    @elseif($transfer->status === 'in_transit')
    @can('inventory.transfers.receive')
    <form id="form-receive-transfer" method="POST" action="{{ route('inventory.transfers.receive', $transfer) }}" style="display:none;">
        @csrf @method('PATCH')
    </form>
    @endcan
    @endif

    <x-page-header 
        :title="$transfer->transfer_number"
        subtitle="Pemindahan persediaan barang antar gudang"
        :back-url="route('inventory.transfers.index')"
    >
        @if(in_array($transfer->status, ['draft', 'revised', 'rejected']))
        <x-slot:actions>
            @can('inventory.transfers.ship')
            <button type="button" class="btn btn-primary"
                data-confirm-swal="form-ship-transfer"
                data-swal-title="Ajukan Approval Transfer"
                data-swal-html="Ajukan transfer barang <strong>{{ $transfer->transfer_number }}</strong> ke menu Approval?<br><span style='font-size:12.5px; color:#64748b;'>Stok gudang asal akan dikurangi setelah disetujui.</span>"
                data-swal-icon="question"
                data-swal-icon-color="#2563eb"
                data-swal-btn-text="Ya, Ajukan Approval"
                data-swal-btn-icon="fa-solid fa-paper-plane"
                data-swal-btn-class="btn btn-primary"
            >
                <i class="fa-solid fa-paper-plane"></i> Ajukan Approval
            </button>
            @endcan
        </x-slot:actions>
        @elseif($transfer->status === 'in_transit')
        <x-slot:actions>
            @can('inventory.transfers.receive')
            <button type="button" class="btn btn-success"
                data-confirm-swal="form-receive-transfer"
                data-swal-title="Konfirmasi Penerimaan"
                data-swal-html="Konfirmasi penerimaan barang untuk transfer <strong>{{ $transfer->transfer_number }}</strong> di gudang tujuan?<br><span style='font-size:12.5px; color:#64748b;'>Stok gudang tujuan akan otomatis bertambah.</span>"
                data-swal-icon="question"
                data-swal-icon-color="#16a34a"
                data-swal-btn-text="Ya, Konfirmasi Diterima"
                data-swal-btn-icon="fa-solid fa-boxes-packing"
                data-swal-btn-class="btn btn-success"
            >
                <i class="fa-solid fa-boxes-packing"></i> Konfirmasi Diterima (Receive)
            </button>
            @endcan
        </x-slot:actions>
        @endif
    </x-page-header>

    <div class="grid grid-3" style="margin-bottom:20px;">
        <div class="card" style="grid-column:span 2;">
            <div class="card-header">
                <h3>Informasi Rute Transfer</h3>
                @if($transfer->status === 'draft')
                    <span class="badge badge-draft" style="font-size:13px; font-weight:700;"><i class="fa-solid fa-pen"></i> DRAFT (BELUM DI-POST)</span>
                @elseif($transfer->status === 'in_transit')
                    <span class="badge badge-confirmed" style="font-size:13px; font-weight:700; background:#dbeafe; color:#1d4ed8;"><i class="fa-solid fa-truck-fast"></i> IN TRANSIT (SUDAH DI-POST/DIKIRIM)</span>
                @elseif($transfer->status === 'completed')
                    <span class="badge badge-done" style="font-size:13px; font-weight:700; background:#d1fae5; color:#065f46;"><i class="fa-solid fa-circle-check"></i> COMPLETED (SELESAI DITERIMA)</span>
                @else
                    <span class="badge badge-cancelled" style="font-size:13px; font-weight:700;"><i class="fa-solid fa-circle-xmark"></i> CANCELLED</span>
                @endif
            </div>
            <div class="card-body">
                <div class="form-row form-row-2">
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Gudang Asal (Pengirim)</div>
                        <div style="font-size:16px; font-weight:700; color:var(--danger);">
                            {{ $transfer->fromWarehouse->name ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Gudang Tujuan (Penerima)</div>
                        <div style="font-size:16px; font-weight:700; color:var(--success);">
                            {{ $transfer->toWarehouse->name ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Tanggal Dokumen</div>
                        <div style="font-weight:600;">{{ $transfer->transfer_date ? $transfer->transfer_date->format('d/m/Y') : '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Dibuat Oleh</div>
                        <div style="font-weight:600;">{{ $transfer->user->name ?? '-' }}</div>
                    </div>
                </div>

                @if($transfer->notes)
                <div style="margin-top:16px; padding:12px; background:#f8fafc; border-radius:10px; font-size:13.5px; color:var(--text-secondary);">
                    <i class="fa-solid fa-note-sticky" style="margin-right:6px;"></i> {{ $transfer->notes }}
                </div>
                @endif
            </div>
        </div>

        {{-- Audit Trail & Status Card --}}
        <div class="card">
            <div class="card-header"><h3>Riwayat Transfer</h3></div>
            <div class="card-body" style="font-size:13px;">
                <div style="margin-bottom:12px;">
                    <div style="color:var(--text-secondary); font-size:11.5px;">1. Posting / Pengirim (Ship)</div>
                    @if($transfer->shippedBy)
                        <div style="font-weight:600; color:var(--text-primary);"><i class="fa-solid fa-user-check"></i> {{ $transfer->shippedBy->name }}</div>
                        <div style="font-size:11px; color:var(--text-secondary);">{{ $transfer->shipped_at ? $transfer->shipped_at->format('d/m/Y H:i') : '-' }}</div>
                    @else
                        <div style="color:var(--text-secondary); font-style:italic;">Belum diposting / dikirim</div>
                    @endif
                </div>

                <hr style="border:none; border-top:1px dashed var(--border); margin:12px 0;">

                <div style="margin-bottom:12px;">
                    <div style="color:var(--text-secondary); font-size:11.5px;">2. Penerima (Receive)</div>
                    @if($transfer->receivedBy)
                        <div style="font-weight:600; color:var(--success);"><i class="fa-solid fa-box-open"></i> {{ $transfer->receivedBy->name }}</div>
                        <div style="font-size:11px; color:var(--text-secondary);">{{ $transfer->received_at ? $transfer->received_at->format('d/m/Y H:i') : '-' }}</div>
                    @else
                        <div style="color:var(--text-secondary); font-style:italic;">Belum diterima di gudang tujuan</div>
                    @endif
                </div>

                <hr style="border:none; border-top:1px dashed var(--border); margin:12px 0;">

                <div>
                    <div style="font-size:11.5px; color:var(--text-secondary);">Total Barang Ditransfer</div>
                    <div style="font-size:22px; font-weight:800; color:var(--primary); margin-top:2px;">
                        {{ number_format($transfer->items->sum('qty')) }} <span style="font-size:13px; font-weight:500;">pcs</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Items Table --}}
    <div class="card">
        <div class="card-header"><h3>Detail Barang Ditransfer</h3></div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th style="width:50px;">#</th>
                        <th>Kode Item (SKU)</th>
                        <th>Nama Item</th>
                        <th style="text-align:right;">Stok Tersedia (Gudang Asal)</th>
                        <th style="text-align:center;">Jumlah Transfer (Qty)</th>
                        <th style="text-align:left;">Satuan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transfer->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td style="font-weight:700;">
                            <span class="badge" style="background:#eff6ff; color:#1d4ed8; font-size:12px; font-weight:700;">
                                {{ $item->product->sku ?? '-' }}
                            </span>
                        </td>
                        <td style="font-weight:600; color:var(--text-primary);">
                            {{ $item->product->name ?? '-' }}
                        </td>
                        <td style="text-align:right; font-weight:600;">
                            <span class="badge" style="{{ ($item->available_stock ?? 0) > 0 ? 'background:#ecfdf5; color:#047857;' : 'background:#fef2f2; color:#b91c1c;' }}">
                                {{ number_format($item->available_stock ?? 0) }}
                            </span>
                        </td>
                        <td style="text-align:center; font-weight:800; font-size:15px; color:var(--primary);">
                            {{ number_format($item->qty) }}
                        </td>
                        <td style="color:var(--text-secondary); font-weight:500;">
                            {{ $item->product->unit ?? 'pcs' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
