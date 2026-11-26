@extends('layouts.app')
@section('title', isset($product) ? 'Edit Produk' : 'Tambah Produk')
@section('page-title', isset($product) ? 'Edit Produk' : 'Tambah Produk')

@section('content')
<div class="animate-in" x-data="{
    clientErrors: {},
    clearError(field) {
        if (this.clientErrors[field]) {
            delete this.clientErrors[field];
        }
    },
    validateForm(e) {
        const form = this.$refs.productForm;
        const errs = {};
        const getVal = (name) => (form.querySelector(`[name='${name}']`)?.value || '').trim();

        if (!getVal('name')) errs.name = 'Nama produk wajib diisi.';
        if (!getVal('category_id')) errs.category_id = 'Kategori produk wajib dipilih.';
        if (!getVal('unit')) errs.unit = 'Satuan unit produk wajib diisi.';
        if (getVal('sell_price') === '') errs.sell_price = 'Harga jual umum wajib diisi.';

        this.clientErrors = errs;
        if (Object.keys(errs).length > 0) {
            e.preventDefault();
            this.$nextTick(() => {
                const firstKey = Object.keys(errs)[0];
                const el = form.querySelector(`[name='${firstKey}']`);
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    el.focus?.();
                }
            });
            return false;
        }
        return true;
    }
}">
    <x-page-header 
        :title="isset($product) ? 'Edit Produk' : 'Tambah Produk Baru'" 
        subtitle="Lengkapi rincian informasi data produk di bawah ini" 
        :back-url="route('master.products.index')" 
    />

    <div class="card w-full">
        <div class="card-header"><h3>Informasi Produk</h3></div>
        <div class="card-body">
            <form x-ref="productForm" novalidate @submit="validateForm($event)" method="POST" action="{{ isset($product) ? route('master.products.update', $product) : route('master.products.store') }}" enctype="multipart/form-data">
                @csrf
                @if(isset($product)) @method('PUT') @endif

                <!-- Row 1: 4 Kolom (SKU, Nama Produk, Kategori, Satuan) -->
                <div class="form-row form-row-4">
                    <div class="form-group">
                        <label class="form-label">Kode SKU <span class="text-xs text-slate-400 font-normal lowercase">(otomatis sistem)</span></label>
                        @if(isset($product))
                            <input type="text" name="sku" value="{{ $product->sku }}" class="form-control bg-slate-100 font-bold text-[#0e1b35]" readonly title="Kode SKU produk tetap">
                        @else
                            <input type="text" value="[Dibuat Otomatis oleh Sistem]" class="form-control bg-slate-100 font-semibold text-slate-500 cursor-not-allowed" readonly style="border-style:dashed;">
                            <span class="form-text" style="font-size:11px; color:var(--text-secondary); margin-top:3px;">Format: PRD-XXXX digenerate saat disimpan.</span>
                        @endif
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Produk <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $product->name ?? '') }}" @input="clearError('name')" :class="clientErrors.name ? 'is-invalid' : ''" class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" required placeholder="Contoh: Keyboard Mechanical K2">
                        <template x-if="clientErrors.name">
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span x-text="clientErrors.name"></span>
                            </div>
                        </template>
                        @error('name')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kategori Produk <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="category_id" @change="clearError('category_id')" :class="clientErrors.category_id ? 'is-invalid' : ''" class="form-control {{ $errors->has('category_id') ? 'is-invalid' : '' }}" required>
                            <option value="">-- Pilih Kategori Produk --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (string) old('category_id', $product->category_id ?? '') === (string) $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }} ({{ $cat->code }})
                                </option>
                            @endforeach
                        </select>
                        <template x-if="clientErrors.category_id">
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span x-text="clientErrors.category_id"></span>
                            </div>
                        </template>
                        @error('category_id')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Satuan Unit <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" name="unit" value="{{ old('unit', $product->unit ?? '') }}" @input="clearError('unit')" :class="clientErrors.unit ? 'is-invalid' : ''" class="form-control {{ $errors->has('unit') ? 'is-invalid' : '' }}" required placeholder="pcs, box, unit...">
                        <template x-if="clientErrors.unit">
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span x-text="clientErrors.unit"></span>
                            </div>
                        </template>
                        @error('unit')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>
                </div>

                <!-- Row 2: Harga Beli, Harga Jual Umum, Min Stok, Status Produk -->
                <div class="form-row form-row-4">
                    <div class="form-group">
                        <label class="form-label">Harga Beli / HPP (Rp)</label>
                        <input type="text" inputmode="numeric" name="purchase_price" value="{{ old('purchase_price', isset($product) && $product->purchase_price !== null ? round($product->purchase_price) : 0) }}" class="form-control format-currency" placeholder="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Harga Jual Umum / Default (Rp) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" inputmode="numeric" name="sell_price" value="{{ old('sell_price', isset($product) && $product->sell_price !== null ? round($product->sell_price) : 0) }}" @input="clearError('sell_price')" :class="clientErrors.sell_price ? 'is-invalid' : ''" class="form-control format-currency {{ $errors->has('sell_price') ? 'is-invalid' : '' }}" placeholder="0" required>
                        <template x-if="clientErrors.sell_price">
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span x-text="clientErrors.sell_price"></span>
                            </div>
                        </template>
                        @error('sell_price')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Min Stok (Restock Alert)</label>
                        <input type="text" inputmode="numeric" name="min_stock" value="{{ old('min_stock', isset($product) && $product->min_stock !== null ? round($product->min_stock) : 0) }}" class="form-control format-integer" placeholder="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status Produk</label>
                        <select name="is_active" class="form-control">
                            <option value="1" {{ (string) old('is_active', isset($product) ? ($product->is_active ? '1' : '0') : '1') === '1' ? 'selected' : '' }}>Aktif</option>
                            <option value="0" {{ (string) old('is_active', isset($product) ? ($product->is_active ? '1' : '0') : '1') === '0' ? 'selected' : '' }}>Nonaktif</option>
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
                        <input type="text" inputmode="numeric" name="price_online" value="{{ old('price_online', isset($product) && $product->price_online !== null ? round($product->price_online) : '') }}" class="form-control format-currency" placeholder="Kosongkan jika sama dengan harga umum">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" style="display:flex; align-items:center; gap:6px;">
                            <i class="fa-solid fa-store" style="color:#16a34a;"></i>
                            <span>Harga Offline (Rp)</span>
                        </label>
                        <input type="text" inputmode="numeric" name="price_offline" value="{{ old('price_offline', isset($product) && $product->price_offline !== null ? round($product->price_offline) : '') }}" class="form-control format-currency" placeholder="Kosongkan jika sama dengan harga umum">
                    </div>
                </div>

                <!-- Row 2c: Dimensi & Berat Produk (Pengiriman & Ongkir) -->
                <div style="background:#f8fafc; padding:16px; border-radius:8px; border:1px solid #e2e8f0; margin-bottom:20px;">
                    <div style="font-weight:600; font-size:13px; color:#1e293b; margin-bottom:12px; display:flex; align-items:center; gap:6px;">
                        <i class="fa-solid fa-box-open" style="color:var(--primary);"></i>
                        <span>Dimensi & Berat Produk (Perhitungan Ongkos Kirim / Ekspedisi)</span>
                    </div>
                    <div class="form-row form-row-4">
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">Panjang (cm)</label>
                            <input type="text" inputmode="decimal" name="length_cm" value="{{ old('length_cm', isset($product) && $product->length_cm !== null ? str_replace('.', ',', (float)$product->length_cm) : '') }}" class="form-control format-decimal" placeholder="Contoh: 30">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">Lebar (cm)</label>
                            <input type="text" inputmode="decimal" name="width_cm" value="{{ old('width_cm', isset($product) && $product->width_cm !== null ? str_replace('.', ',', (float)$product->width_cm) : '') }}" class="form-control format-decimal" placeholder="Contoh: 20">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">Tinggi (cm)</label>
                            <input type="text" inputmode="decimal" name="height_cm" value="{{ old('height_cm', isset($product) && $product->height_cm !== null ? str_replace('.', ',', (float)$product->height_cm) : '') }}" class="form-control format-decimal" placeholder="Contoh: 5">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">Berat (kg)</label>
                            <input type="text" inputmode="decimal" name="weight_kg" value="{{ old('weight_kg', isset($product) && $product->weight_kg !== null ? str_replace('.', ',', (float)$product->weight_kg) : '') }}" class="form-control format-decimal" placeholder="Contoh: 1.25">
                        </div>
                    </div>
                </div>

                <!-- Row 3: 2 Kolom (Foto Produk & Catatan) -->
                <div class="form-row form-row-2">
                    <!-- Upload Foto Produk -->
                    <div class="form-group" x-data="{ 
                        previewUrl: '{{ isset($product) && $product->image_url ? $product->image_url : '' }}',
                        removeImage: false,
                        handleFileChange(event) {
                            const file = event.target.files[0];
                            if (file) {
                                this.previewUrl = URL.createObjectURL(file);
                                this.removeImage = false;
                            }
                        },
                        clearFile() {
                            this.previewUrl = '';
                            this.removeImage = true;
                            this.$refs.fileInput.value = '';
                        }
                    }">
                        <label class="form-label">Foto Produk</label>
                        <input type="hidden" name="remove_image" :value="removeImage ? '1' : '0'">
                        
                        <div style="display:flex; gap:14px; align-items:center;">
                            <!-- Preview Box -->
                            <div style="width:70px; height:70px; border-radius:8px; border:2px dashed #cbd5e1; background:#f8fafc; display:flex; align-items:center; justify-content:center; overflow:hidden; position:relative; flex-shrink:0;">
                                <template x-if="previewUrl">
                                    <div style="width:100%; height:100%; position:relative;">
                                        <img :src="previewUrl" alt="Preview Foto" style="width:100%; height:100%; object-fit:cover;">
                                        <button type="button" @click="clearFile()" style="position:absolute; top:2px; right:2px; background:rgba(220, 38, 38, 0.85); color:#fff; border:none; border-radius:50%; width:18px; height:18px; display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:9px;" title="Hapus foto">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </div>
                                </template>
                                <template x-if="!previewUrl">
                                    <div style="text-align:center; color:#94a3b8;">
                                        <i class="fa-solid fa-image" style="font-size:20px; margin-bottom:1px; display:block;"></i>
                                        <span style="font-size:9px;">Foto</span>
                                    </div>
                                </template>
                            </div>

                            <!-- File Input Controls -->
                            <div style="flex:1;">
                                <input type="file" name="image" x-ref="fileInput" @change="handleFileChange($event)" accept="image/jpeg,image/png,image/jpg,image/webp,image/svg+xml" class="form-control {{ $errors->has('image') ? 'is-invalid' : '' }}" style="padding:6px 10px; font-size:12px;">
                                <div style="font-size:11px; color:var(--text-secondary); margin-top:3px;">
                                    Format: JPG, PNG, WEBP (Maks. 3MB).
                                </div>
                                @error('image')
                                <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                    <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                    <span>{{ $message }}</span>
                                </div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan / Spesifikasi Singkat</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Catatan tambahan spesifikasi atau deskripsi produk...">{{ old('notes', $product->notes ?? '') }}</textarea>
                    </div>
                </div>

                <x-form-actions 
                    :cancel-url="route('master.products.index')" 
                    :submit-label="isset($product) ? 'Perbarui Produk' : 'Simpan Produk'" 
                />
            </form>
        </div>
    </div>
</div>
@endsection
