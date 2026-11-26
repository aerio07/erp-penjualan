@extends('layouts.app')
@section('title', isset($chartOfAccount) ? 'Edit Akun CoA' : 'Tambah Akun CoA')
@section('page-title', isset($chartOfAccount) ? 'Edit Akun CoA' : 'Tambah Akun CoA')

@php
    $selectedParentId = old('parent_id', $chartOfAccount->parent_id ?? '');
    $selectedParent = isset($parentAccounts) && $selectedParentId ? $parentAccounts->firstWhere('id', $selectedParentId) : null;
    $initialParentName = $selectedParent ? $selectedParent->name : (isset($chartOfAccount) && $chartOfAccount->parent ? $chartOfAccount->parent->name : '');
    $initialParentCode = $selectedParent ? $selectedParent->code : (isset($chartOfAccount) && $chartOfAccount->parent ? $chartOfAccount->parent->code : '');
    $initialType = old('type', $selectedParent ? $selectedParent->type : ($chartOfAccount->type ?? request('type', 'asset')));
    $initialActive = old('is_active', isset($chartOfAccount) ? ($chartOfAccount->is_active ? '1' : '0') : '1');
    $initialBalance = old('normal_balance', $chartOfAccount->normal_balance ?? ($initialType === 'asset' || $initialType === 'expense' ? 'debit' : 'credit'));

    $parentsList = [];
    if (isset($parentAccounts)) {
        foreach ($parentAccounts as $p) {
            $parentsList[] = [
                'id'      => $p->id,
                'code'    => $p->code,
                'name'    => $p->name,
                'type'    => $p->type,
                'balance' => $p->normal_balance,
            ];
        }
    }
@endphp

@section('content')
<div class="animate-in" x-data="coaFormData()">
    <x-page-header 
        :title="isset($chartOfAccount) ? 'Edit Akun CoA' : 'Tambah Akun CoA'" 
        subtitle="Kelola konfigurasi akun Chart of Accounts sistem akuntansi" 
        :back-url="route('master.chart-of-accounts.index')" 
    />

    <div class="card w-full">
        <div class="card-header">
            <h3>Informasi Akun CoA</h3>
        </div>
        <div class="card-body">
            <form x-ref="coaForm" novalidate @submit="validateForm($event)" method="POST" action="{{ isset($chartOfAccount) ? route('master.chart-of-accounts.update', $chartOfAccount) : route('master.chart-of-accounts.store') }}" id="coaForm">
                @csrf
                @if(isset($chartOfAccount)) @method('PUT') @endif

                <!-- Row 1: Tipe Akun, Akun Induk -->
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label class="form-label">Tipe Akun <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="type" x-model="type" @change="onTypeChange($event.target.value); clearError('type');" :class="clientErrors.type ? 'is-invalid' : ''" class="form-control {{ $errors->has('type') ? 'is-invalid' : '' }}" required>
                            <option value="asset">Aset (Aktiva)</option>
                            <option value="liability">Kewajiban (Hutang)</option>
                            <option value="equity">Ekuitas (Modal)</option>
                            <option value="revenue">Pendapatan (Penjualan)</option>
                            <option value="expense">Beban (Biaya Operasional)</option>
                        </select>
                        <template x-if="clientErrors.type">
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span x-text="clientErrors.type"></span>
                            </div>
                        </template>
                        @error('type')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Akun Induk</label>
                        <select name="parent_id" x-ref="parentSelect" class="form-control {{ $errors->has('parent_id') ? 'is-invalid' : '' }}" @change="onParentChange($event)">
                            <option value="">-- Tidak Ada (Akun Induk Utama) --</option>
                        </select>
                        @error('parent_id')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>
                </div>

                <!-- Row 2: Kode Akun, Debit/Kredit -->
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label class="form-label">Kode Akun <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="hidden" name="code" :value="code">
                        <div class="flex">
                            <span class="inline-flex items-center px-3 text-xs font-mono font-bold text-slate-700 bg-slate-100 border border-r-0 border-slate-300 rounded-l-lg select-none whitespace-nowrap"
                                  x-text="activePrefix">
                            </span>
                            <input type="text" x-ref="subCodeInput" x-model="subCode" @input="updateFullCode(); clearError('code');"
                                :class="clientErrors.code ? 'is-invalid' : ''"
                                class="form-control font-mono font-bold uppercase {{ $errors->has('code') ? 'is-invalid' : '' }}"
                                style="border-top-left-radius: 0 !important; border-bottom-left-radius: 0 !important;"
                                required :placeholder="parentCode ? 'Contoh: 01 atau 01-01' : 'Contoh: 1000 atau 1100'">
                        </div>
                        <span class="form-text" style="font-size:11px; color:var(--text-secondary); margin-top:3px;">
                            Kode lengkap: <strong class="font-mono text-slate-800" x-text="code || '-'"></strong>
                        </span>
                        <template x-if="clientErrors.code">
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span x-text="clientErrors.code"></span>
                            </div>
                        </template>
                        @error('code')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Debit / Kredit (Saldo Normal) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="normal_balance" x-model="normalBalance" @change="clearError('normal_balance')" :class="clientErrors.normal_balance ? 'is-invalid' : ''" class="form-control {{ $errors->has('normal_balance') ? 'is-invalid' : '' }}" required>
                            <option value="debit">Debit</option>
                            <option value="credit">Kredit</option>
                        </select>
                        <template x-if="clientErrors.normal_balance">
                            <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                                <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                                <span x-text="clientErrors.normal_balance"></span>
                            </div>
                        </template>
                        @error('normal_balance')
                        <div class="invalid-feedback" style="display:flex; align-items:flex-start; gap:6px; color:#b91c1c; font-size:12px; margin-top:6px; background:#fef2f2; padding:8px 10px; border-radius:6px; border:1px solid #fecaca; line-height:1.4;">
                            <i class="fa-solid fa-circle-exclamation" style="margin-top:2px; flex-shrink:0;"></i>
                            <span>{{ $message }}</span>
                        </div>
                        @enderror
                    </div>
                </div>

                <!-- Row 3: Nama Akun, Status Akun -->
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label class="form-label">Nama Akun <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" name="name" x-model="name" @input="clearError('name')"
                            :class="clientErrors.name ? 'is-invalid' : ''"
                            class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}"
                            required placeholder="Contoh: Kas Toko, Bank BCA, Piutang Usaha">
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
                        <label class="form-label">Status Akun</label>
                        <select name="is_active" x-model="isActive" class="form-control">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <!-- Row 4: Keterangan -->
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="description" x-model="description" rows="2" placeholder="Catatan atau fungsi akun..." class="form-control"></textarea>
                </div>

                <x-form-actions 
                    :cancel-url="route('master.chart-of-accounts.index')" 
                    :submit-label="isset($chartOfAccount) ? 'Perbarui Akun' : 'Simpan Akun CoA'" 
                />
            </form>
        </div>
    </div>
</div>

<script>
function coaFormData() {
    return {
        allParents: @js($parentsList),
        code: @js(old('code', $chartOfAccount->code ?? '')),
        subCode: '',
        name: @js(old('name', $chartOfAccount->name ?? '')),
        type: @js($initialType),
        normalBalance: @js($initialBalance),
        parentId: @js((string) $selectedParentId),
        parentName: @js($initialParentName),
        parentCode: @js($initialParentCode),
        description: @js(old('description', $chartOfAccount->description ?? '')),
        isActive: @js((string) $initialActive),
        clientErrors: {},

        clearError(field) {
            if (this.clientErrors[field]) {
                delete this.clientErrors[field];
            }
        },

        validateForm(e) {
            const errs = {};
            if (!this.type) errs.type = 'Tipe akun wajib dipilih.';
            if (!this.code || !this.code.trim()) errs.code = 'Kode akun wajib diisi.';
            if (!this.normalBalance) errs.normal_balance = 'Saldo normal wajib dipilih.';
            if (!this.name || !this.name.trim()) errs.name = 'Nama akun wajib diisi.';

            this.clientErrors = errs;
            if (Object.keys(errs).length > 0) {
                e.preventDefault();
                this.$nextTick(() => {
                    const firstKey = Object.keys(errs)[0];
                    if (firstKey === 'code' && this.$refs.subCodeInput) {
                        this.$refs.subCodeInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        this.$refs.subCodeInput.focus();
                    } else {
                        const el = this.$refs.coaForm.querySelector(`[name='${firstKey}']`);
                        if (el) {
                            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            el.focus?.();
                        }
                    }
                });
                return false;
            }
            return true;
        },

        get categoryPrefix() {
            switch (this.type) {
                case 'asset': return '1';
                case 'liability': return '2';
                case 'equity': return '3';
                case 'revenue': return '4';
                case 'expense': return '5';
                default: return '1';
            }
        },

        get activePrefix() {
            if (this.parentCode) {
                return this.parentCode + '-';
            }
            return this.categoryPrefix + '-';
        },

        init() {
            this.renderParentOptions();
            const prefix = this.activePrefix;
            if (this.code) {
                if (this.code.startsWith(prefix)) {
                    this.subCode = this.code.substring(prefix.length);
                } else if (this.parentCode && this.code.startsWith(this.parentCode + '-')) {
                    this.subCode = this.code.substring((this.parentCode + '-').length);
                } else if (this.code.startsWith(this.categoryPrefix + '-')) {
                    this.subCode = this.code.substring((this.categoryPrefix + '-').length);
                } else {
                    this.subCode = this.code;
                }
            }
            this.updateFullCode();
        },

        renderParentOptions() {
            const sel = this.$refs.parentSelect;
            if (!sel) return;
            const currentVal = this.parentId;
            sel.innerHTML = '<option value="">-- Tidak Ada (Akun Induk Utama) --</option>';
            const filtered = this.allParents.filter(p => p.type === this.type);
            filtered.forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = `[${p.code}] ${p.name}`;
                if (String(p.id) === String(currentVal)) {
                    opt.selected = true;
                }
                sel.appendChild(opt);
            });
        },

        onTypeChange(newType) {
            this.type = newType;
            if (newType === 'asset' || newType === 'expense') {
                this.normalBalance = 'debit';
            } else {
                this.normalBalance = 'credit';
            }

            const currentParent = this.allParents.find(p => String(p.id) === String(this.parentId));
            if (currentParent && currentParent.type !== newType) {
                this.parentId = '';
                this.parentName = '';
                this.parentCode = '';
            }

            this.updateFullCode();
            this.renderParentOptions();
        },

        onParentChange(e) {
            const sel = e.target;
            this.parentId = sel.value;
            const selected = this.allParents.find(p => String(p.id) === String(this.parentId));
            if (selected) {
                this.parentName = selected.name;
                this.parentCode = selected.code;
                if (selected.balance) {
                    this.normalBalance = selected.balance;
                }
            } else {
                this.parentName = '';
                this.parentCode = '';
            }
            this.updateFullCode();
        },

        updateFullCode() {
            const prefix = this.activePrefix;
            let raw = (this.subCode || '').trim().toUpperCase();

            if (raw.startsWith(prefix)) {
                raw = raw.substring(prefix.length);
                this.subCode = raw;
            } else if (raw.startsWith(this.categoryPrefix + '-')) {
                raw = raw.substring((this.categoryPrefix + '-').length);
                this.subCode = raw;
            }

            const cleanSub = raw.replace(/^[-.]+/, '');
            this.code = cleanSub ? prefix + cleanSub : (raw ? prefix + raw : '');
        }
    };
}
</script>
@endsection
