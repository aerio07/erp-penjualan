@extends('layouts.app')
@section('title', 'Detail Master Asset - ' . $fixedAsset->asset_code)
@section('page-title', 'Detail Master Asset')

@section('content')
<div class="animate-in">
    <x-detail-header
        :title="$fixedAsset->asset_code . ' - ' . $fixedAsset->name"
        :subtitle="'Master Asset • ' . ($fixedAsset->category ? $fixedAsset->category->name : '-')"
        :badge-text="$fixedAsset->status_label"
        :badge-class="$fixedAsset->status_badge_class"
        :back-url="route('accounting.fixed-assets.index')"
    />

    <div class="card">
        <div class="card-header">
            <h3>Informasi Master Asset</h3>
        </div>
        <div class="card-body">
            <div class="form-row form-row-2" style="gap: 16px 24px;">
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Kode Asset</div>
                    <div style="font-weight:700; font-family:monospace; font-size:15px; color:var(--primary);">{{ $fixedAsset->asset_code }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Tipe Asset</div>
                    <div style="font-weight:600;">
                        {{ $fixedAsset->category ? $fixedAsset->category->name : '-' }}
                    </div>
                    @if($fixedAsset->category?->account)
                        <div style="font-size:11.5px; color:var(--text-secondary);">
                            CoA Aset: [{{ $fixedAsset->category->account->code }}] {{ $fixedAsset->category->account->name }}
                        </div>
                    @endif
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Nama Asset</div>
                    <div style="font-weight:700; font-size:14px;">{{ $fixedAsset->name }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Foto Asset</div>
                    @if($fixedAsset->photo_path)
                        <a href="{{ Storage::url($fixedAsset->photo_path) }}" target="_blank" style="color:var(--primary); font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:5px; font-size:13.5px;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat File ({{ basename($fixedAsset->photo_path) }})
                        </a>
                    @else
                        <div>-</div>
                    @endif
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Catatan</div>
                    <div style="white-space: pre-line;">{{ $fixedAsset->notes ?: '-' }}</div>
                </div>
            </div>

            @if($fixedAsset->purchase_date || (float) $fixedAsset->purchase_cost > 0)
            <hr style="border:none; border-top:1px solid var(--border); margin: 20px 0;">
            <div style="font-size:13px; font-weight:700; color:var(--text-primary); margin-bottom:12px;">Informasi Perolehan & Penyusutan (Dikonfirmasi)</div>
            <div class="form-row form-row-2" style="gap: 16px 24px;">
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Tanggal Perolehan</div>
                    <div style="font-weight:600;">{{ $fixedAsset->purchase_date ? $fixedAsset->purchase_date->format('d/m/Y') : '-' }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Harga Perolehan</div>
                    <div style="font-weight:700; color:var(--primary);">Rp {{ number_format((float) $fixedAsset->purchase_cost, 0, ',', '.') }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Nilai Residu</div>
                    <div style="font-weight:600;">Rp {{ number_format((float) $fixedAsset->salvage_value, 0, ',', '.') }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Masa Manfaat & Metode</div>
                    <div style="font-weight:600;">{{ $fixedAsset->useful_life_months ?? 0 }} bulan ({{ $fixedAsset->depreciation_method ?? '-' }})</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Lokasi</div>
                    <div style="font-weight:600;">{{ $fixedAsset->location ?: '-' }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Nomor Seri</div>
                    <div style="font-weight:600;">{{ $fixedAsset->serial_number ?: '-' }}</div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
