@extends('layouts.app')
@section('title', isset($warehouse) ? 'Edit Gudang' : 'Tambah Gudang')
@section('page-title', isset($warehouse) ? 'Edit Gudang' : 'Tambah Gudang')

@section('content')
<div class="animate-in" x-data="{
    clientErrors: {},
    clearError(field) {
        if (this.clientErrors[field]) {
            delete this.clientErrors[field];
        }
    },
    validateForm(e) {
        const form = this.$refs.warehouseForm;
        const errs = {};
        const getVal = (name) => (form.querySelector(`[name='${name}']`)?.value || '').trim();

        if (!getVal('name')) errs.name = 'Nama gudang wajib diisi.';

        window.dispatchEvent(new CustomEvent('validate-address'));
        if (getVal('address_complete') !== '1') {
            errs.address = 'Lengkapi seluruh wilayah administratif (Provinsi, Kab/Kota, Kecamatan, Kelurahan, Kode Pos) dan detail alamat jalan.';
        }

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
        :title="isset($warehouse) ? 'Edit Gudang' : 'Tambah Gudang Baru'" 
        subtitle="Lengkapi data lokasi penyimpanan barang di bawah ini" 
        :back-url="route('master.warehouses.index')" 
    />

    <div class="card w-full">
        <div class="card-header"><h3>Informasi Gudang</h3></div>
        <div class="card-body">
            <form x-ref="warehouseForm" novalidate @submit="validateForm($event)" method="POST" action="{{ isset($warehouse) ? route('master.warehouses.update', $warehouse) : route('master.warehouses.store') }}">
                @csrf
                @if(isset($warehouse)) @method('PUT') @endif

                <!-- Row 1: 3 Kolom (Kode, Nama Gudang, Status Gudang) -->
                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label class="form-label">Kode Gudang <span class="text-xs text-slate-400 font-normal lowercase">(otomatis sistem)</span></label>
                        @if(isset($warehouse))
                            <input type="text" name="code" value="{{ $warehouse->code }}" class="form-control bg-slate-100 font-bold text-[#0e1b35]" readonly title="Kode gudang tetap">
                        @else
                            <input type="text" value="[Dibuat Otomatis oleh Sistem]" class="form-control bg-slate-100 font-semibold text-slate-500 cursor-not-allowed" readonly style="border-style:dashed;">
                            <span class="form-text" style="font-size:11px; color:var(--text-secondary); margin-top:3px;">Format: WH-XXX digenerate saat disimpan.</span>
                        @endif
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nama Gudang <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $warehouse->name ?? '') }}"
                            @input="clearError('name')"
                            :class="clientErrors.name ? 'is-invalid' : ''"
                            class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" required placeholder="Contoh: Gudang Utama Jakarta">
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
                        <label class="form-label">Status Gudang</label>
                        <select name="is_active" class="form-control">
                            <option value="1" {{ (string) old('is_active', isset($warehouse) ? ($warehouse->is_active ? '1' : '0') : '1') === '1' ? 'selected' : '' }}>Aktif</option>
                            <option value="0" {{ (string) old('is_active', isset($warehouse) ? ($warehouse->is_active ? '1' : '0') : '1') === '0' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <!-- Row 2: Alamat Lengkap Bertingkat (Cascading) -->
                <div class="mb-5" @input="clearError('address')" @change="clearError('address')">
                    <x-address-cascading 
                        name="address" 
                        :value="$warehouse->address ?? ''" 
                        label="Alamat Lengkap Gudang" 
                        :required="true"
                    />
                    <template x-if="clientErrors.address">
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span x-text="clientErrors.address"></span>
                        </div>
                    </template>
                </div>

                <x-form-actions 
                    :cancel-url="route('master.warehouses.index')" 
                    :submit-label="isset($warehouse) ? 'Perbarui Gudang' : 'Simpan Gudang'" 
                />
            </form>
        </div>
    </div>
</div>
@endsection
