@extends('layouts.app')
@section('title', isset($supplier) ? 'Edit Supplier' : 'Tambah Supplier')
@section('page-title', isset($supplier) ? 'Edit Supplier' : 'Tambah Supplier')

@section('content')
<div class="animate-in" x-data="{
    clientErrors: {},
    clearError(field) {
        if (this.clientErrors[field]) {
            delete this.clientErrors[field];
        }
    },
    validateForm(e) {
        const form = this.$refs.supplierForm;
        const errs = {};
        const getVal = (name) => (form.querySelector(`[name='${name}']`)?.value || '').trim();

        if (!getVal('name')) errs.name = 'Nama supplier wajib diisi.';
        if (!getVal('payment_term')) errs.payment_term = 'Payment term wajib dipilih.';
        if (!getVal('phone')) errs.phone = 'No. Telepon / WA wajib diisi.';

        const ktpVal = getVal('ktp_number');
        if (!ktpVal) {
            errs.ktp_number = 'Nomor KTP / NIK wajib diisi.';
        } else if (!/^\d{16}$/.test(ktpVal)) {
            errs.ktp_number = 'Nomor KTP / NIK harus tepat 16 digit angka.';
        }

        window.dispatchEvent(new CustomEvent('validate-address'));
        if (getVal('address_complete') !== '1') {
            errs.address = 'Lengkapi seluruh wilayah administratif (Provinsi, Kab/Kota, Kecamatan, Kelurahan, Kode Pos) dan detail alamat jalan.';
        }

        if (!getVal('bank_name')) errs.bank_name = 'Nama bank wajib dipilih.';
        if (!getVal('bank_account_number')) errs.bank_account_number = 'Nomor rekening wajib diisi.';
        if (!getVal('bank_account_holder')) errs.bank_account_holder = 'Nama pemilik rekening wajib diisi.';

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
        :title="isset($supplier) ? 'Edit Supplier' : 'Tambah Supplier Baru'" 
        subtitle="Lengkapi formulir data pemasok barang di bawah ini" 
        :back-url="route('master.suppliers.index')" 
    />

    <div class="card w-full">
        <div class="card-header"><h3>Informasi Supplier</h3></div>
        <div class="card-body">
            <form x-ref="supplierForm" novalidate @submit="validateForm($event)" method="POST" action="{{ isset($supplier) ? route('master.suppliers.update', $supplier) : route('master.suppliers.store') }}" enctype="multipart/form-data">
                @csrf
                @if(isset($supplier)) @method('PUT') @endif

                <!-- Row 1: 4 Kolom (Kode, Nama, CP, Payment Term) -->
                <div class="form-row form-row-4">
                    <div class="form-group">
                        <label class="form-label">Kode Supplier <span class="text-xs text-slate-400 font-normal lowercase">(otomatis sistem)</span></label>
                        @if(isset($supplier))
                            <input type="text" name="code" value="{{ $supplier->code }}" class="form-control bg-slate-100 font-bold text-[#0e1b35]" readonly title="Kode supplier tetap">
                        @else
                            <input type="text" value="[Dibuat Otomatis oleh Sistem]" class="form-control bg-slate-100 font-semibold text-slate-500 cursor-not-allowed" readonly style="border-style:dashed;">
                            <span class="form-text" style="font-size:11px; color:var(--text-secondary); margin-top:3px;">Format: SUP-XXXX digenerate saat disimpan.</span>
                        @endif
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Supplier <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $supplier->name ?? '') }}"
                            @input="clearError('name')"
                            :class="clientErrors.name ? 'is-invalid' : ''"
                            class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" required placeholder="Contoh: PT. Sumber Makmur Abadi">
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
                        <input type="text" name="contact_person" value="{{ old('contact_person', $supplier->contact_person ?? '') }}" class="form-control" placeholder="Nama PIC / Kontak">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Payment Term <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="payment_term" @change="clearError('payment_term')" :class="clientErrors.payment_term ? 'is-invalid' : ''" class="form-control {{ $errors->has('payment_term') ? 'is-invalid' : '' }}" required>
                            <option value="">-- Pilih Syarat --</option>
                            @foreach(['COD','NET 7','NET 14','NET 30','NET 45','NET 60'] as $term)
                            <option value="{{ $term }}" {{ old('payment_term', $supplier->payment_term ?? '') === $term ? 'selected' : '' }}>{{ $term }}</option>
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

                <!-- Row 2: 3 Kolom (Telepon, Email, Status Supplier) -->
                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label class="form-label">No. Telepon / WA <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" name="phone" value="{{ old('phone', $supplier->phone ?? '') }}" @input="clearError('phone')" :class="clientErrors.phone ? 'is-invalid' : ''" class="form-control {{ $errors->has('phone') ? 'is-invalid' : '' }}" required placeholder="08xx-xxxx-xxxx">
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
                        <input type="email" name="email" value="{{ old('email', $supplier->email ?? '') }}" class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}" placeholder="supplier@example.com">
                        @error('email')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status Supplier</label>
                        <select name="is_active" class="form-control">
                            <option value="1" {{ (string) old('is_active', isset($supplier) ? ($supplier->is_active ? '1' : '0') : '1') === '1' ? 'selected' : '' }}>Aktif</option>
                            <option value="0" {{ (string) old('is_active', isset($supplier) ? ($supplier->is_active ? '1' : '0') : '1') === '0' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <!-- INFORMASI PERPAJAKAN & IDENTITAS SUPPLIER -->
                <div class="p-4 rounded-lg border border-border-light bg-[#FAF9FF] mb-5 w-full">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="text-sm font-bold text-[#0e1b35] font-sans">Informasi Identitas &amp; Perpajakan</span>
                    </div>

                    <div class="form-row form-row-2 mb-3">
                        <!-- Nomor KTP / NIK (WAJIB) -->
                        <div class="form-group mb-0">
                            <label class="form-label">
                                Nomor KTP / NIK <span style="color:#ef4444; font-weight:700;">*</span>
                            </label>
                            <input type="text" name="ktp_number" value="{{ old('ktp_number', $supplier->ktp_number ?? '') }}" 
                                :class="clientErrors.ktp_number ? 'is-invalid' : ''"
                                class="form-control {{ $errors->has('ktp_number') ? 'is-invalid' : '' }}" 
                                required
                                placeholder="16 digit angka NIK / KTP"
                                minlength="16" maxlength="16" pattern="\d{16}" inputmode="numeric"
                                title="Nomor NIK harus tepat 16 digit angka"
                                @input="$event.target.value = $event.target.value.replace(/\D/g, '').slice(0, 16); clearError('ktp_number');">
                            <template x-if="clientErrors.ktp_number">
                                <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                    <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                    <span x-text="clientErrors.ktp_number"></span>
                                </div>
                            </template>
                            @error('ktp_number')
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- Nomor NPWP -->
                        <div class="form-group mb-0">
                            <label class="form-label">Nomor NPWP</label>
                            <input type="text" name="npwp" value="{{ old('npwp', $supplier->npwp ?? '') }}" 
                                class="form-control {{ $errors->has('npwp') ? 'is-invalid' : '' }}" 
                                placeholder="00.000.000.0-000.000">
                            @error('npwp')
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>
                    </div>

                    <!-- Upload Dokumen NPWP / NIK (KTP) -->
                    <div class="mt-4 pt-3 border-t border-border-light">
                        <x-file-upload 
                            name="tax_document" 
                            label="Unggah Salinan Dokumen KTP/NIK atau NPWP" 
                            :value="$supplier->tax_document ?? null"
                            helper-text="Format file yang didukung: PDF, JPG, JPEG, PNG, WEBP (maksimal 3MB)"
                        />
                    </div>
                </div>

                <!-- Row 3: Alamat Lengkap Bertingkat (Cascading) -->
                <div class="mb-5" @input="clearError('address')" @change="clearError('address')">
                    <x-address-cascading 
                        name="address" 
                        :value="$supplier->address ?? ''" 
                        label="Alamat Lengkap Supplier" 
                        :required="true"
                    />
                    <template x-if="clientErrors.address">
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span x-text="clientErrors.address"></span>
                        </div>
                    </template>
                </div>

                <!-- INFORMASI REKENING BANK -->
                <div class="p-4 rounded-lg border border-border-light bg-[#FAF9FF] mb-5 w-full" 
                     x-data="{
                        open: false,
                        search: '',
                        selectedBank: '{{ old('bank_name', $supplier->bank_name ?? '') }}',
                        banks: [
                            'Bank Central Asia (BCA)',
                            'Bank Mandiri',
                            'Bank Rakyat Indonesia (BRI)',
                            'Bank Negara Indonesia (BNI)',
                            'Bank Syariah Indonesia (BSI)',
                            'Bank CIMB Niaga',
                            'Bank Permata',
                            'Bank Danamon',
                            'Bank Tabungan Negara (BTN)',
                            'Bank OCBC NISP',
                            'Bank Panin',
                            'Bank Mega',
                            'Bank Maybank Indonesia',
                            'Bank BTPN / Jenius',
                            'Bank Jago',
                            'SeaBank Indonesia',
                            'Bank Neo Commerce (BNC)',
                            'Bank Sinarmas',
                            'Bank UOB Indonesia',
                            'Bank Commonwealth',
                            'Bank Muamalat',
                            'Bank BCA Syariah',
                            'Bank DKI',
                            'Bank BJB',
                            'Bank Jateng',
                            'Bank Jatim'
                        ],
                        get filteredBanks() {
                            if (!this.search.trim()) return this.banks;
                            const q = this.search.toLowerCase();
                            return this.banks.filter(b => b.toLowerCase().includes(q));
                        },
                        selectBank(bank) {
                            this.selectedBank = bank;
                            this.open = false;
                            this.search = '';
                            clearError('bank_name');
                        },
                        clearBank() {
                            this.selectedBank = '';
                            this.search = '';
                        }
                     }">
                    
                    <div class="flex items-center gap-2 mb-3">
                        <span class="text-sm font-bold text-[#0e1b35] font-sans">Informasi Rekening Bank</span>
                    </div>

                    <input type="hidden" name="bank_name" :value="selectedBank" required>

                    <div class="form-row form-row-3 mb-0">
                        <!-- Nama Bank -->
                        <div class="form-group mb-0 relative">
                            <label class="form-label">Nama Bank <span style="color:#ef4444; font-weight:700;">*</span></label>
                            
                            <div class="relative">
                                <button type="button" 
                                        @click="open = !open; if(open) $nextTick(() => $refs.bankSearchInput.focus())"
                                        :class="clientErrors.bank_name ? 'is-invalid border-red-500' : ''"
                                        class="w-full h-[40px] px-3.5 rounded bg-white border border-[#CBD5E1] text-left text-sm text-[#0e1b35] flex items-center justify-between focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all {{ $errors->has('bank_name') ? 'border-red-500' : '' }}">
                                    <span x-text="selectedBank ? selectedBank : '-- Pilih / Cari Nama Bank --'" 
                                          :class="!selectedBank ? 'text-[#6B7280]' : 'font-medium text-[#0e1b35]'"></span>
                                    <div class="flex items-center gap-1">
                                        <template x-if="selectedBank">
                                            <span @click.stop="clearBank()" class="material-symbols-outlined text-[16px] text-gray-400 hover:text-red-500 cursor-pointer p-0.5">close</span>
                                        </template>
                                        <span class="material-symbols-outlined text-[20px] text-gray-500 transition-transform duration-200" :class="open ? 'rotate-180' : ''">expand_more</span>
                                    </div>
                                </button>

                                <div x-show="open" 
                                     x-transition 
                                     @click.outside="open = false" 
                                     style="display: none;"
                                     class="absolute left-0 top-full mt-1 w-full bg-white rounded-lg shadow-xl border border-[#E2E8F0] z-50 overflow-hidden">
                                    
                                    <div class="p-2 border-b border-[#E2E8F0] bg-[#F8FAFC]">
                                        <div class="relative flex items-center">
                                            <span class="material-symbols-outlined absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-[18px] pointer-events-none">search</span>
                                            <input type="text" 
                                                   x-ref="bankSearchInput"
                                                   x-model="search" 
                                                   placeholder="Ketik untuk mencari bank..." 
                                                   class="search-input w-full h-[34px] rounded border border-[#CBD5E1] bg-white text-xs text-[#0e1b35] focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                                                   style="padding-left: 2rem !important; height: 34px !important;"
                                                   @keydown.escape="open = false"
                                                   @keydown.enter.prevent="if(filteredBanks.length > 0) selectBank(filteredBanks[0]); else if(search.trim()) selectBank(search.trim())">
                                        </div>
                                    </div>

                                    <div class="max-h-56 overflow-y-auto py-1 text-sm divide-y divide-gray-50">
                                        <template x-for="b in filteredBanks" :key="b">
                                            <button type="button" 
                                                    @click="selectBank(b)"
                                                    class="w-full text-left px-3.5 py-2 hover:bg-[#F1F5F9] flex items-center justify-between text-xs text-[#0e1b35] transition-colors"
                                                    :class="selectedBank === b ? 'bg-blue-50 font-bold text-primary' : ''">
                                                <span x-text="b"></span>
                                                <template x-if="selectedBank === b">
                                                    <span class="material-symbols-outlined text-[16px] text-primary">check</span>
                                                </template>
                                            </button>
                                        </template>

                                        <template x-if="filteredBanks.length === 0 && search.trim()">
                                            <div class="p-3 text-center">
                                                <p class="text-xs text-gray-500 mb-2">Bank tidak ada di daftar?</p>
                                                <button type="button" 
                                                        @click="selectBank(search.trim())"
                                                        class="btn btn-secondary btn-sm w-full text-xs font-semibold">
                                                    Gunakan: "<span x-text="search.trim()"></span>"
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <template x-if="clientErrors.bank_name">
                                <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                    <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                    <span x-text="clientErrors.bank_name"></span>
                                </div>
                            </template>
                            @error('bank_name')
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- Nomor Rekening -->
                        <div class="form-group mb-0">
                            <label class="form-label">Nomor Rekening <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <input type="text" 
                                   name="bank_account_number" 
                                   value="{{ old('bank_account_number', $supplier->bank_account_number ?? '') }}" 
                                   @input="clearError('bank_account_number')"
                                   :class="clientErrors.bank_account_number ? 'is-invalid' : ''"
                                   class="form-control {{ $errors->has('bank_account_number') ? 'is-invalid' : '' }}" 
                                   required
                                   placeholder="Contoh: 0123456789">
                            <template x-if="clientErrors.bank_account_number">
                                <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                    <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                    <span x-text="clientErrors.bank_account_number"></span>
                                </div>
                            </template>
                            @error('bank_account_number')
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>

                        <!-- Nama Pemilik Rekening -->
                        <div class="form-group mb-0">
                            <label class="form-label">Nama Pemilik Rekening <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <input type="text" 
                                   name="bank_account_holder" 
                                   value="{{ old('bank_account_holder', $supplier->bank_account_holder ?? '') }}" 
                                   @input="clearError('bank_account_holder')"
                                   :class="clientErrors.bank_account_holder ? 'is-invalid' : ''"
                                   class="form-control {{ $errors->has('bank_account_holder') ? 'is-invalid' : '' }}" 
                                   required
                                   placeholder="Nama a/n di buku tabungan">
                            <template x-if="clientErrors.bank_account_holder">
                                <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                    <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                    <span x-text="clientErrors.bank_account_holder"></span>
                                </div>
                            </template>
                            @error('bank_account_holder')
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span>{{ $message }}</span>
                            </div>
                            @enderror
                        </div>
                    </div>
                </div>

                <x-form-actions 
                    :cancel-url="route('master.suppliers.index')" 
                    :submit-label="isset($supplier) ? 'Perbarui Supplier' : 'Simpan Supplier'" 
                />
            </form>
        </div>
    </div>
</div>
@endsection
