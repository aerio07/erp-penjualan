@extends('layouts.app')
@section('title', isset($customer) ? 'Edit Customer' : 'Tambah Customer')
@section('page-title', isset($customer) ? 'Edit Customer' : 'Tambah Customer')

@section('content')
<div class="animate-in" x-data="{
    taxType: '{{ old('tax_type', $customer->tax_type ?? 'non_pkp') }}',
    clientErrors: {},
    clearError(field) {
        if (this.clientErrors[field]) {
            delete this.clientErrors[field];
        }
    },
    validateForm(e) {
        const form = this.$refs.customerForm;
        const errs = {};
        const getVal = (name) => (form.querySelector(`[name='${name}']`)?.value || '').trim();

        if (!getVal('name')) errs.name = 'Nama customer wajib diisi.';
        if (!getVal('payment_term')) errs.payment_term = 'Payment term wajib dipilih.';
        if (!getVal('phone')) errs.phone = 'No. Telepon / WA wajib diisi.';
        if (getVal('credit_limit') === '') errs.credit_limit = 'Credit limit wajib diisi.';
        if (!getVal('tax_type')) errs.tax_type = 'Tipe customer wajib dipilih.';

        if (this.taxType === 'pkp' && !getVal('npwp')) {
            errs.npwp = 'Nomor NPWP wajib diisi untuk customer PKP.';
        }

        const nikVal = getVal('nik');
        if (this.taxType === 'non_pkp') {
            if (!nikVal) {
                errs.nik = 'Nomor NIK (KTP) wajib diisi untuk customer Non-PKP.';
            } else if (!/^\d{16}$/.test(nikVal)) {
                errs.nik = 'Nomor NIK (KTP) harus tepat 16 digit angka.';
            }
        } else if (nikVal && !/^\d{16}$/.test(nikVal)) {
            errs.nik = 'Nomor NIK (KTP) harus tepat 16 digit angka.';
        }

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
        :title="isset($customer) ? 'Edit Customer' : 'Tambah Customer Baru'" 
        subtitle="Lengkapi formulir data pelanggan di bawah ini" 
        :back-url="route('master.customers.index')" 
    />

    <div class="card w-full">
        <div class="card-header"><h3>Informasi Customer</h3></div>
        <div class="card-body">
            <form x-ref="customerForm" novalidate @submit="validateForm($event)" method="POST" action="{{ isset($customer) ? route('master.customers.update', $customer) : route('master.customers.store') }}" enctype="multipart/form-data">
                @csrf
                @if(isset($customer)) @method('PUT') @endif

                <!-- Row 1: 4 Kolom (Kode, Nama, CP, Payment Term) -->
                <div class="form-row form-row-4">
                    <div class="form-group">
                        <label class="form-label">Kode Customer <span class="text-xs text-slate-400 font-normal lowercase">(otomatis sistem)</span></label>
                        @if(isset($customer))
                            <input type="text" name="code" value="{{ $customer->code }}" class="form-control bg-slate-100 font-bold text-[#0e1b35]" readonly title="Kode customer tetap">
                            <span class="form-text" style="font-size:11px; color:var(--text-secondary); margin-top:3px;">Kode pengenal permanen customer.</span>
                        @else
                            <input type="text" value="[Dibuat Otomatis oleh Sistem]" class="form-control bg-slate-100 font-semibold text-slate-500 cursor-not-allowed" readonly style="border-style:dashed;">
                            <span class="form-text" style="font-size:11px; color:var(--text-secondary); margin-top:3px;">Format: CUST-XXXX digenerate saat disimpan.</span>
                        @endif
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Customer <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $customer->name ?? '') }}"
                            @input="clearError('name')"
                            :class="clientErrors.name ? 'is-invalid' : ''"
                            class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" required placeholder="Contoh: Toko Berkah Jaya / PT. Maju Mandiri">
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
                        <label class="form-label">Contact Person</label>
                        <input type="text" name="contact_person" value="{{ old('contact_person', $customer->contact_person ?? '') }}" class="form-control" placeholder="Nama PIC / Kontak">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Payment Term <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="payment_term" @change="clearError('payment_term')" :class="clientErrors.payment_term ? 'is-invalid' : ''" class="form-control {{ $errors->has('payment_term') ? 'is-invalid' : '' }}" required>
                            <option value="">-- Pilih Syarat --</option>
                            @foreach(['COD','NET 7','NET 14','NET 30','NET 45','NET 60'] as $term)
                            <option value="{{ $term }}" {{ old('payment_term', $customer->payment_term ?? '') === $term ? 'selected' : '' }}>{{ $term }}</option>
                            @endforeach
                        </select>
                        <template x-if="clientErrors.payment_term">
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span x-text="clientErrors.payment_term"></span>
                            </div>
                        </template>
                        @error('payment_term')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>
                </div>

                <!-- Row 2: 4 Kolom (Telepon, Email, Credit Limit, Sales PIC) -->
                <div class="form-row form-row-4">
                    <div class="form-group">
                        <label class="form-label">No. Telepon / WA <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" name="phone" value="{{ old('phone', $customer->phone ?? '') }}" @input="clearError('phone')" :class="clientErrors.phone ? 'is-invalid' : ''" class="form-control {{ $errors->has('phone') ? 'is-invalid' : '' }}" required placeholder="08xx-xxxx-xxxx">
                        <template x-if="clientErrors.phone">
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span x-text="clientErrors.phone"></span>
                            </div>
                        </template>
                        @error('phone')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email', $customer->email ?? '') }}" class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}" placeholder="customer@example.com">
                        @error('email')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Credit Limit (Rp) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" inputmode="numeric" name="credit_limit" value="{{ old('credit_limit', isset($customer) && $customer->credit_limit !== null ? round($customer->credit_limit) : 0) }}"
                            @input="clearError('credit_limit')"
                            :class="clientErrors.credit_limit ? 'is-invalid' : ''"
                            class="form-control format-currency {{ $errors->has('credit_limit') ? 'is-invalid' : '' }}" required placeholder="0 = tanpa limit">
                        <span class="form-text" style="font-size:11px; color:var(--text-secondary); margin-top:3px;">Plafon piutang maksimal.</span>
                        <template x-if="clientErrors.credit_limit">
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span x-text="clientErrors.credit_limit"></span>
                            </div>
                        </template>
                        @error('credit_limit')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sales PIC</label>
                        <select name="sales_person_id" class="form-control {{ $errors->has('sales_person_id') ? 'is-invalid' : '' }}">
                            <option value="">-- Belum Ditentukan --</option>
                            @foreach($salesUsers as $su)
                            <option value="{{ $su->id }}" {{ (string) old('sales_person_id', $customer->sales_person_id ?? '') === (string) $su->id ? 'selected' : '' }}>
                                {{ $su->name }}
                            </option>
                            @endforeach
                        </select>
                        <span class="form-text" style="font-size:11px; color:var(--text-secondary); margin-top:3px;">Staff Sales penanggung jawab.</span>
                        @error('sales_person_id')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- INFORMASI PERPAJAKAN & IDENTITAS (SECTION) -->
                <!-- ========================================================= -->
                <div class="p-4 rounded-lg border border-border-light bg-[#FAF9FF] mb-5 w-full">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-sm font-bold text-[#0e1b35] font-sans">Informasi Perpajakan & Identitas</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#E0E7FF] text-[#3730A3] border border-[#3730A3]/20">Status Pajak</span>
                    </div>
                    <p class="text-xs text-on-surface-variant mb-4">Klasifikasi Pengusaha Kena Pajak (PKP), NPWP perusahaan, atau NIK untuk customer non-pajak/perorangan.</p>

                    <div class="form-row form-row-3 mb-3">
                        <!-- Tipe Customer (PKP / Non-PKP) -->
                        <div class="form-group mb-0">
                            <label class="form-label">Tipe Customer <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <select name="tax_type" x-model="taxType" @change="clearError('tax_type'); clearError('npwp'); clearError('nik');" :class="clientErrors.tax_type ? 'is-invalid' : ''" class="form-control {{ $errors->has('tax_type') ? 'is-invalid' : '' }}" required>
                                <option value="non_pkp">Non-PKP (Bukan Pengusaha Kena Pajak / Perorangan)</option>
                                <option value="pkp">PKP (Pengusaha Kena Pajak / Badan)</option>
                            </select>
                            <span class="form-text" style="font-size:11px; color:var(--text-secondary); margin-top:3px;">
                                Customer PKP akan dapat diterbitkan Faktur Pajak resmi pada invoice penjualan.
                            </span>
                            <template x-if="clientErrors.tax_type">
                                <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                    <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                    <span x-text="clientErrors.tax_type"></span>
                                </div>
                            </template>
                            @error('tax_type')
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- NPWP (Wajib jika PKP) -->
                        <div class="form-group mb-0">
                            <label class="form-label">
                                Nomor NPWP 
                                <span x-show="taxType === 'pkp'" style="color:#ef4444; font-weight:700;">*</span>
                            </label>
                            <input type="text" name="npwp" value="{{ old('npwp', $customer->npwp ?? '') }}" 
                                @input="clearError('npwp')"
                                :class="clientErrors.npwp ? 'is-invalid' : ''"
                                class="form-control {{ $errors->has('npwp') ? 'is-invalid' : '' }}" 
                                :required="taxType === 'pkp'"
                                placeholder="00.000.000.0-000.000">
                            <span class="form-text" style="font-size:11px; color:var(--text-secondary); margin-top:3px;">
                                <span x-show="taxType === 'pkp'" class="text-red-600 font-semibold">Wajib diisi untuk customer PKP.</span>
                                <span x-show="taxType !== 'pkp'">Opsional jika non-PKP.</span>
                            </span>
                            <template x-if="clientErrors.npwp">
                                <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                    <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                    <span x-text="clientErrors.npwp"></span>
                                </div>
                            </template>
                            @error('npwp')
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- NIK (Nomor Induk Kependudukan - Wajib untuk Non-PKP) -->
                        <div class="form-group mb-0">
                            <label class="form-label">
                                NIK (Nomor KTP)
                                <span x-show="taxType === 'non_pkp'" style="color:#ef4444; font-weight:700;">*</span>
                            </label>
                            <input type="text" name="nik" value="{{ old('nik', $customer->nik ?? '') }}" 
                                :class="clientErrors.nik ? 'is-invalid' : ''"
                                class="form-control {{ $errors->has('nik') ? 'is-invalid' : '' }}" 
                                :required="taxType === 'non_pkp'"
                                placeholder="16 digit angka NIK (contoh: 3201xxxxxxxxxxxx)"
                                minlength="16" maxlength="16" pattern="\d{16}" inputmode="numeric"
                                title="Nomor NIK harus tepat 16 digit angka"
                                @input="$event.target.value = $event.target.value.replace(/\D/g, '').slice(0, 16); clearError('nik');">
                            <span class="form-text" style="font-size:11px; color:var(--text-secondary); margin-top:3px;">
                                <span x-show="taxType === 'non_pkp'" class="text-red-600 font-semibold">Wajib diisi tepat 16 digit angka untuk customer Non-PKP (non-pajak).</span>
                                <span x-show="taxType === 'pkp'">Opsional untuk perwakilan PKP (16 digit angka jika diisi).</span>
                            </span>
                            <template x-if="clientErrors.nik">
                                <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                    <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                    <span x-text="clientErrors.nik"></span>
                                </div>
                            </template>
                            @error('nik')
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>
                    </div>

                    <!-- Upload Dokumen NPWP / NIK -->
                    <div class="pt-2 border-t border-slate-200/80">
                        <x-file-upload 
                            name="tax_document" 
                            label="Dokumen NPWP / NIK (KTP)" 
                            :value="$customer->tax_document ?? null"
                            helper-text="Unggah salinan dokumen NPWP (Badan/PKP) atau KTP/NIK (Perorangan) format PDF/JPG/PNG max 3MB"
                        />
                    </div>
                </div>

                <!-- Row 3: Alamat Lengkap Bertingkat (Cascading) -->
                <div class="mb-5" @input="clearError('address')" @change="clearError('address')">
                    <x-address-cascading 
                        name="address" 
                        :value="$customer->address ?? ''" 
                        label="Alamat Lengkap Customer" 
                        :required="true"
                    />
                    <template x-if="clientErrors.address">
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span x-text="clientErrors.address"></span>
                        </div>
                    </template>
                </div>

                <div class="form-group">
                    <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                        <input type="checkbox" name="is_active" value="1"
                            {{ old('is_active', $customer->is_active ?? true) ? 'checked' : '' }}
                            style="width:16px; height:16px; cursor:pointer;">
                        <span class="form-label" style="margin-bottom:0;">Customer Aktif</span>
                    </label>
                </div>

                <x-form-actions 
                    :cancel-url="route('master.customers.index')" 
                    :submit-label="isset($customer) ? 'Perbarui Customer' : 'Simpan Customer'" 
                />
            </form>
        </div>
    </div>
</div>
@endsection
