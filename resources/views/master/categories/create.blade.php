@extends('layouts.app')
@section('title', isset($category) ? 'Edit Kategori — ' . $category->name : 'Tambah Kategori Produk')
@section('page-title', isset($category) ? 'Edit Kategori Produk' : 'Tambah Kategori Produk')

@section('content')
<div class="animate-in" x-data="{
    clientErrors: {},
    clearError(field) {
        if (this.clientErrors[field]) {
            delete this.clientErrors[field];
        }
    },
    validateForm(e) {
        const form = this.$refs.categoryForm;
        const errs = {};
        const getVal = (name) => (form.querySelector(`[name='${name}']`)?.value || '').trim();

        if (!getVal('name')) errs.name = 'Nama kategori wajib diisi.';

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
        :title="isset($category) ? 'Edit Kategori Produk' : 'Tambah Kategori Baru'" 
        :subtitle="isset($category) ? 'Perbarui informasi data kategori produk' : 'Buat kategori baru untuk pengelompokan master produk'" 
        :back-url="route('master.categories.index')" 
    />

    <div class="card w-full">
        <div class="card-header">
            <h3>Informasi Kategori</h3>
        </div>
        <div class="card-body">
            <form x-ref="categoryForm" novalidate @submit="validateForm($event)" method="POST" action="{{ isset($category) ? route('master.categories.update', $category) : route('master.categories.store') }}">
                @csrf
                @if(isset($category)) @method('PUT') @endif

                <!-- Row 1: 3 Kolom (Kode, Nama Kategori, Status Kategori) -->
                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label class="form-label">Kode Kategori <span class="text-xs text-slate-400 font-normal lowercase">(otomatis sistem)</span></label>
                        @if(isset($category))
                            <input type="text" name="code" value="{{ $category->code }}" class="form-control bg-slate-100 font-bold text-[#0e1b35]" readonly title="Kode kategori tetap">
                        @else
                            <input type="text" value="[Dibuat Otomatis oleh Sistem]" class="form-control bg-slate-100 font-semibold text-slate-500 cursor-not-allowed" readonly style="border-style:dashed;">
                            <span class="form-text" style="font-size:11px; color:var(--text-secondary); margin-top:3px;">Format: CAT-XXX digenerate saat disimpan.</span>
                        @endif
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nama Kategori <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $category->name ?? '') }}" @input="clearError('name')" :class="clientErrors.name ? 'is-invalid' : ''" class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" required placeholder="Contoh: Elektronik, Aksesoris Komputer, Makanan & Minuman">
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
                        <label class="form-label">Status Kategori</label>
                        <select name="is_active" class="form-control">
                            <option value="1" {{ (string) old('is_active', isset($category) ? ($category->is_active ? '1' : '0') : '1') === '1' ? 'selected' : '' }}>Aktif</option>
                            <option value="0" {{ (string) old('is_active', isset($category) ? ($category->is_active ? '1' : '0') : '1') === '0' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <!-- Row 2: Deskripsi Kategori -->
                <div class="form-group">
                    <label class="form-label">Deskripsi / Keterangan</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Penjelasan singkat mengenai kategori produk ini...">{{ old('description', $category->description ?? '') }}</textarea>
                </div>

                <x-form-actions 
                    :cancel-url="route('master.categories.index')" 
                    :submit-label="isset($category) ? 'Perbarui Kategori' : 'Simpan Kategori'" 
                />
            </form>
        </div>
    </div>
</div>
@endsection
