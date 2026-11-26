@extends('layouts.app')
@section('title', 'Detail Produk — ' . $product->name)
@section('page-title', 'Detail Produk')

@section('content')
<div class="animate-in">
    <x-page-header
        :title="'Detail Produk — ' . $product->name"
        subtitle="Tampilan detail informasi produk (hanya lihat)"
        :back-url="route('master.products.index')"
    />

    <div class="card w-full">
        <div class="card-header">
            <h3>Informasi Produk</h3>
        </div>
        <div class="card-body">
            <!-- Row 1: 4 Kolom (SKU, Nama Produk, Kategori, Satuan) -->
            <div class="form-row form-row-4">
                <div class="form-group">
                    <label class="form-label">Kode SKU</label>
                    <input type="text" value="{{ $product->sku }}" class="form-control bg-slate-100 font-bold text-[#0e1b35]" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Produk</label>
                    <input type="text" value="{{ $product->name }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Kategori Produk</label>
                    <input type="text" value="{{ $product->productCategory ? $product->productCategory->name . ' (' . $product->productCategory->code . ')' : ($product->category ?? '-') }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Satuan Unit</label>
                    <input type="text" value="{{ $product->unit ?? '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
            </div>

            <!-- Row 2: Harga Beli, Harga Jual Umum, Min Stok, Status Produk -->
            <div class="form-row form-row-4">
                <div class="form-group">
                    <label class="form-label">Harga Beli / HPP (Rp)</label>
                    <input type="text" value="{{ $product->purchase_price !== null ? number_format($product->purchase_price, 0, ',', '.') : '0' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Harga Jual Umum / Default (Rp)</label>
                    <input type="text" value="{{ $product->sell_price !== null ? number_format($product->sell_price, 0, ',', '.') : '0' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Min Stok (Restock Alert)</label>
                    <input type="text" value="{{ $product->min_stock !== null ? number_format($product->min_stock, 0, ',', '.') : '0' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Status Produk</label>
                    <select class="form-control bg-slate-50" disabled>
                        <option value="1" {{ $product->is_active ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ !$product->is_active ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <!-- Row 2b: Channel Pricing (Online & Offline) -->
            <div class="form-row form-row-2" style="background:#f8fafc; padding:16px; border-radius:8px; border:1px solid #e2e8f0; margin-bottom:20px;">
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label" style="display:flex; align-items:center; gap:6px;">
                        <i class="fa-solid fa-globe" style="color:#2563eb;"></i>
                        <span>Harga Online (Rp)</span>
                    </label>
                    <input type="text" value="{{ $product->price_online !== null ? number_format($product->price_online, 0, ',', '.') : '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label" style="display:flex; align-items:center; gap:6px;">
                        <i class="fa-solid fa-store" style="color:#16a34a;"></i>
                        <span>Harga Offline (Rp)</span>
                    </label>
                    <input type="text" value="{{ $product->price_offline !== null ? number_format($product->price_offline, 0, ',', '.') : '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
            </div>

            <!-- Row 2c: Dimensi & Berat Produk -->
            <div style="background:#f8fafc; padding:16px; border-radius:8px; border:1px solid #e2e8f0; margin-bottom:20px;">
                <div style="font-weight:600; font-size:13px; color:#1e293b; margin-bottom:12px; display:flex; align-items:center; gap:6px;">
                    <i class="fa-solid fa-box-open" style="color:var(--primary);"></i>
                    <span>Dimensi &amp; Berat Produk (Perhitungan Ongkos Kirim / Ekspedisi)</span>
                </div>
                <div class="form-row form-row-4">
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Panjang (cm)</label>
                        <input type="text" value="{{ $product->length_cm !== null ? str_replace('.', ',', (float) $product->length_cm) : '-' }}" class="form-control bg-slate-50" readonly disabled>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Lebar (cm)</label>
                        <input type="text" value="{{ $product->width_cm !== null ? str_replace('.', ',', (float) $product->width_cm) : '-' }}" class="form-control bg-slate-50" readonly disabled>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Tinggi (cm)</label>
                        <input type="text" value="{{ $product->height_cm !== null ? str_replace('.', ',', (float) $product->height_cm) : '-' }}" class="form-control bg-slate-50" readonly disabled>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Berat (kg)</label>
                        <input type="text" value="{{ $product->weight_kg !== null ? str_replace('.', ',', (float) $product->weight_kg) : '-' }}" class="form-control bg-slate-50" readonly disabled>
                    </div>
                </div>
            </div>

            <!-- Row 3: 2 Kolom (Foto Produk & Catatan) -->
            <div class="form-row form-row-2">
                <div class="form-group">
                    <label class="form-label">Foto Produk</label>
                    <div style="display:flex; gap:14px; align-items:center;">
                        <div style="width:84px; height:84px; border-radius:8px; border:2px dashed #cbd5e1; background:#f8fafc; display:flex; align-items:center; justify-content:center; overflow:hidden; flex-shrink:0;">
                            @if($product->image_url)
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" style="width:100%; height:100%; object-fit:cover;">
                            @else
                                <div style="text-align:center; color:#94a3b8;">
                                    <i class="fa-solid fa-image" style="font-size:22px; margin-bottom:2px; display:block;"></i>
                                    <span style="font-size:10px;">Tidak ada foto</span>
                                </div>
                            @endif
                        </div>
                        <div style="font-size:12px; color:var(--text-secondary);">
                            {{ $product->image_url ? 'Foto produk tersimpan.' : 'Belum ada foto produk yang diunggah.' }}
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan / Spesifikasi Singkat</label>
                    <textarea class="form-control bg-slate-50" rows="2" readonly disabled>{{ $product->notes ?: '-' }}</textarea>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
