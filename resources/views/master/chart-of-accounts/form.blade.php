@extends('layouts.app')
@section('title', isset($chartOfAccount) ? 'Edit Akun CoA' : 'Tambah Akun CoA')
@section('page-title', isset($chartOfAccount) ? 'Edit Akun CoA' : 'Tambah Akun CoA')

@php
    $selectedParentId = old('parent_id', $chartOfAccount->parent_id ?? '');
    $selectedParent = isset($parentAccounts) && $selectedParentId ? $parentAccounts->firstWhere('id', $selectedParentId) : null;
    $initialParentName = $selectedParent ? $selectedParent->name : (isset($chartOfAccount) && $chartOfAccount->parent ? $chartOfAccount->parent->name : '');
    $initialParentCode = $selectedParent ? $selectedParent->code : (isset($chartOfAccount) && $chartOfAccount->parent ? $chartOfAccount->parent->code : '');
    $initialType = old('type', $selectedParent ? $selectedParent->type : ($chartOfAccount->type ?? 'asset'));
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
    $allParentsJson = json_encode($parentsList);
@endphp

@section('content')
<div class="animate-in max-w-4xl mx-auto" x-data="coaFormData()">
    <x-page-header 
        :title="isset($chartOfAccount) ? 'Edit Akun: ' . $chartOfAccount->name : 'Tambah Akun CoA'" 
        subtitle="Kelola konfigurasi akun Chart of Accounts sistem akuntansi" 
        :back-url="route('master.chart-of-accounts.index')" 
    />

    @if($errors->any())
        <div class="mb-4 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg">
            <div class="font-bold mb-1">Periksa kembali isian form:</div>
            <ul class="list-disc list-inside text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-slate-800">{{ isset($chartOfAccount) ? 'Form Edit Akun CoA' : 'Form Tambah Akun CoA' }}</h3>
                <p class="text-xs text-slate-500">Isi parameter akun Chart of Account dengan teliti</p>
            </div>
        </div>

        <form method="POST" action="{{ isset($chartOfAccount) ? route('master.chart-of-accounts.update', $chartOfAccount) : route('master.chart-of-accounts.store') }}" id="coaForm">
            @csrf
            @if(isset($chartOfAccount)) @method('PUT') @endif

            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Baris 1 - Kiri: Tipe Akun (Dipilih lebih dulu) -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Akun</label>
                        <select name="type" x-model="type" @change="onTypeChange($event.target.value)" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none {{ $errors->has('type') ? 'border-rose-500' : '' }}" required>
                            <option value="asset">Aset (Aktiva)</option>
                            <option value="liability">Kewajiban (Hutang)</option>
                            <option value="equity">Ekuitas (Modal)</option>
                            <option value="revenue">Pendapatan (Penjualan)</option>
                            <option value="expense">Beban (Biaya Operasional)</option>
                        </select>
                        @error('type')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Baris 1 - Kanan: Akun Induk (Otomatis difilter sesuai Tipe Akun) -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Akun Induk</label>
                        <select name="parent_id" x-ref="parentSelect" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none {{ $errors->has('parent_id') ? 'border-rose-500' : '' }}" @change="onParentChange($event)">
                            <option value="">-- Tidak Ada (Akun Induk Utama) --</option>
                        </select>
                        <span class="text-[11px] text-slate-400 mt-1 block">Daftar akun induk difilter otomatis sesuai tipe akun yang dipilih.</span>
                        @error('parent_id')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Baris 2 - Kiri: Kode Akun (Prefix Otomatis Berjenjang) -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Akun</label>
                        <input type="hidden" name="code" :value="code">
                        <div class="flex">
                            <span class="inline-flex items-center px-3 text-xs font-mono font-bold text-slate-700 bg-slate-100 border border-r-0 border-slate-300 rounded-l-lg select-none whitespace-nowrap"
                                  x-text="activePrefix">
                            </span>
                            <input type="text" x-model="subCode" @input="updateFullCode()"
                                class="w-full px-3 py-2 text-sm border border-slate-300 rounded-r-lg focus:ring-2 focus:ring-blue-500 focus:outline-none font-mono font-bold uppercase {{ $errors->has('code') ? 'border-rose-500' : '' }}"
                                required :placeholder="parentCode ? 'Contoh: 01 atau 01-01' : 'Contoh: 1000 atau 1100'">
                        </div>
                        <span class="text-[11px] text-slate-500 mt-1 block">
                            Kode lengkap: <strong class="font-mono text-slate-800" x-text="code || '(Belum diisi)'"></strong>
                        </span>
                        @error('code')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Baris 2 - Kanan: Saldo Normal (Debit / Kredit) -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Debit / Kredit (Saldo Normal)</label>
                        <select name="normal_balance" x-model="normalBalance" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none {{ $errors->has('normal_balance') ? 'border-rose-500' : '' }}" required>
                            <option value="debit">Debit</option>
                            <option value="credit">Kredit</option>
                        </select>
                        @error('normal_balance')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Baris 3 - Kiri: Nama Akun -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Akun</label>
                        <input type="text" name="name" x-model="name" value="{{ old('name', $chartOfAccount->name ?? '') }}"
                            class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none {{ $errors->has('name') ? 'border-rose-500' : '' }}"
                            required placeholder="Contoh: Kas Toko, Bank BCA, Piutang Usaha">
                        @error('name')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Baris 3 - Kanan: Status Aktif -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                        <select name="is_active" x-model="isActive" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                        @error('is_active')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Baris 4 - Full Width: Keterangan -->
                    <div class="col-span-1 md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan</label>
                        <textarea name="description" x-model="description" rows="3" placeholder="Catatan atau fungsi akun (opsional)..." class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('description', $chartOfAccount->description ?? '') }}</textarea>
                        @error('description')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('master.chart-of-accounts.index') }}" class="btn btn-secondary">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary">
                    {{ isset($chartOfAccount) ? 'Perbarui Akun' : 'Simpan Akun CoA' }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function coaFormData() {
    return {
        allParents: {!! $allParentsJson !!},
        code: '{{ old('code', $chartOfAccount->code ?? '') }}',
        subCode: '',
        name: '{{ old('name', $chartOfAccount->name ?? '') }}',
        type: '{{ $initialType }}',
        normalBalance: '{{ $initialBalance }}',
        parentId: '{{ $selectedParentId }}',
        parentName: '{{ $initialParentName }}',
        parentCode: '{{ $initialParentCode }}',
        description: '{{ old('description', $chartOfAccount->description ?? '') }}',
        isActive: '{{ $initialActive }}',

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

            // Jika akun induk saat ini tipenya berbeda, reset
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

            // Bersihkan jika user tak sengaja mengetik ulang awalan prefix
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
