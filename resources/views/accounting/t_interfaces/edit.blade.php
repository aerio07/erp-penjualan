@extends('layouts.app')
@section('title', 'Edit Interface')
@section('page-title', 'Edit Interface')

@php
    $accountsData = $accounts->map(function ($a) {
        return [
            'id'   => (string) $a->id,
            'code' => $a->code,
            'name' => $a->name,
            'type' => $a->type,
        ];
    })->values();
    $accountsJson = json_encode($accountsData);

    $initialDetailsData = $interface->details->map(function ($d) {
        return [
            'key'                 => (string) $d->id,
            'chart_of_account_id' => (string) $d->chart_of_account_id,
            'code'                => $d->chartOfAccount?->code ?? '',
            'name'                => $d->chartOfAccount?->name ?? '',
            'type'                => $d->chartOfAccount?->type ?? '',
            'status'              => $d->status ? '1' : '0',
        ];
    })->values();
    $initialDetailsJson = json_encode($initialDetailsData);
@endphp

@section('content')
<div class="animate-in max-w-4xl mx-auto" x-data="interfaceEditComponent()">
    <x-page-header title="Edit Interface" subtitle="Perbarui pemetaan variabel sistem dan daftar akun COA">
        <x-slot:actions>
            @can('accounting.interfaces.view')
            <a href="{{ route('accounting.interfaces.index') }}" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Daftar
            </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if($errors->any())
        <div class="mb-4 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg">
            <div class="font-bold mb-1"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Periksa kembali isian form:</div>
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
                <h3 class="text-lg font-bold text-slate-800">Edit Interface Header & Details</h3>
                <p class="text-xs text-slate-500 font-mono">ID: {{ $interface->id }}</p>
            </div>
        </div>

        @can('accounting.interfaces.edit')
        <form action="{{ route('accounting.interfaces.update', $interface) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="p-6 space-y-6">
                <!-- Header Fields -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Left: Variable -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Variable <span class="text-rose-500">*</span></label>
                        @php
                            $variableOptions = $variables->map(fn ($var) => [
                                'value' => (string) $var->id,
                                'label' => $var->value1 ?: $var->code,
                            ])->values()->all();
                        @endphp
                        <x-searchable-select
                            name="variable_id"
                            :options="$variableOptions"
                            :value="old('variable_id', (string) $interface->variable_id)"
                            placeholder="-- Pilih Variable --"
                            search-placeholder="Cari nama variable..."
                        />
                    </div>

                    <!-- Right: Status -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                        <select name="status" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            <option value="1" {{ old('status', $interface->status ? '1' : '0') == '1' ? 'selected' : '' }}>Aktif</option>
                            <option value="0" {{ old('status', $interface->status ? '1' : '0') == '0' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>

                    <!-- Full Width: Notes -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Notes</label>
                        <textarea name="notes" rows="2" class="w-full px-3 py-1.5 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('notes', $interface->notes) }}</textarea>
                    </div>
                </div>

                <!-- Section: Interface Details -->
                <div class="border-t border-slate-200 pt-5">
                    <div style="margin-bottom: 12px;">
                        <h4 style="margin: 0 0 8px 0; font-size: 14px; font-weight: 700; color: #1e293b;">Interface Details</h4>
                        <button type="button" class="btn btn-primary btn-sm" @click="openCoaModal()"
                                style="font-size: 12px; padding: 6px 14px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; border-radius: 6px;">
                            <i class="fa-solid fa-list-check" style="font-size: 11px;"></i>
                            <span>Add CoA</span>
                        </button>
                    </div>

                    <!-- Tabel Daftar COA yang Terpilih (Sama seperti Debet Note) -->
                    <div class="table-responsive" style="margin-bottom: 0; border: 1px solid #e2e8f0; border-radius: 8px; overflow-x: auto;">
                        <table class="erp-table" style="width: 100%; margin: 0; border-collapse: collapse; font-size: 12.5px;">
                            <thead>
                                <tr>
                                    <th style="width: 45px; text-align: center; white-space: nowrap;">No</th>
                                    <th style="white-space: nowrap;">Akun COA (Kode & Nama)</th>
                                    <th style="text-align: center; white-space: nowrap; width: 140px;">Status</th>
                                    <th style="text-align: center; white-space: nowrap; width: 70px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(item, idx) in details" :key="item.key">
                                    <tr>
                                        <td style="text-align: center; color: #64748b; font-family: monospace;" x-text="idx + 1"></td>
                                        <td>
                                            <input type="hidden" :name="'details[' + idx + '][chart_of_account_id]'" :value="item.chart_of_account_id">
                                            <span style="font-family: monospace; font-weight: 700; color: #03193c;" x-text="'[' + item.code + ']'"></span>
                                            <span style="font-weight: 500; color: #1e293b; margin-left: 4px;" x-text="item.name"></span>
                                            <span style="font-size: 11px; color: #64748b; margin-left: 4px;" x-text="'(' + item.type + ')'"></span>
                                        </td>
                                        <td style="text-align: center;">
                                            <select :name="'details[' + idx + '][status]'" x-model="item.status" class="form-control form-control-sm" style="text-align: center; font-size: 12px; height: 30px; width: 100px; margin: 0 auto; display: inline-block;">
                                                <option value="1">Active</option>
                                                <option value="0">Inactive</option>
                                            </select>
                                        </td>
                                        <td style="text-align: center;">
                                            <button type="button" @click="removeRow(idx)" class="btn btn-danger btn-sm btn-icon" title="Hapus baris">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                                <template x-if="details.length === 0">
                                    <tr>
                                        <td colspan="4" style="text-align: center; padding: 24px; color: #64748b; font-style: italic;">
                                            Belum ada akun COA yang dipilih. Silakan klik tombol <strong>Add CoA</strong> di atas untuk memilih akun.
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end">
                <button type="submit" class="btn btn-primary" :disabled="details.length === 0">
                    <i class="fa-solid fa-check mr-1"></i> Update Interface
                </button>
            </div>
        </form>
        @endcan
    </div>

    {{-- Modal List CoA (Sama persis dengan format Debet Note) --}}
    <div x-cloak class="modal-backdrop"
         :style="showCoaModal ? 'display:flex; position:fixed; inset:0; background:rgba(15,23,42,0.6); z-index:1000; align-items:center; justify-content:center;' : 'display:none;'">
        <div style="background:#fff; border-radius:10px; width:95%; max-width:850px; box-shadow:0 20px 25px -5px rgba(0,0,0,0.2); overflow:hidden;">
            <div style="padding:16px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; background:#f8fafc;">
                <div>
                    <h3 style="margin:0; font-size:15px; font-weight:700; color:#1e293b;">Select Chart of Accounts</h3>
                    <div style="font-size:12px; color:#64748b; margin-top:2px;">Centang akun COA yang akan ditambahkan ke Interface</div>
                </div>
                <button type="button" @click="showCoaModal = false" style="background:transparent; border:none; cursor:pointer; font-size:18px; color:#64748b;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            {{-- Search bar --}}
            <div style="padding: 10px 20px; border-bottom: 1px solid #e2e8f0; background: #ffffff;">
                <div style="position: relative;">
                    <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 13px;"></i>
                    <input type="text" x-model="searchQuery" x-ref="searchInput" @keydown.enter.prevent placeholder="Cari kode atau nama akun..."
                           class="form-control" style="padding-left: 36px !important; height: 36px; font-size: 12.5px; border-radius: 8px; width: 100%;">
                </div>
            </div>

            <div style="padding: 16px 20px; max-height: 400px; overflow-y: auto;">
                <div class="table-responsive" style="margin-bottom: 0; border: 1px solid #e2e8f0; border-radius: 8px; overflow-x: auto;">
                    <table class="erp-table" style="width: 100%; margin: 0; border-collapse: collapse; font-size: 12.5px;">
                        <thead>
                            <tr>
                                <th style="width: 45px; text-align: center; white-space: nowrap;">
                                    <input type="checkbox" :checked="isAllVisibleSelected" @change="toggleSelectAll()" style="cursor: pointer; width: 16px; height: 16px;">
                                </th>
                                <th style="white-space: nowrap; width: 160px;">Account No.</th>
                                <th style="white-space: nowrap;">Account Name</th>
                                <th style="text-align: center; white-space: nowrap; width: 100px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="acc in filteredAccounts" :key="acc.id">
                                <tr style="cursor: pointer;" @click="if(!isAlreadyAdded(acc.id)) { toggleAccountSelect(acc.id) }">
                                    <td style="text-align: center;" @click.stop>
                                        <template x-if="!isAlreadyAdded(acc.id)">
                                            <input type="checkbox" :checked="isAccountSelected(acc.id)" @change="toggleAccountSelect(acc.id)" style="cursor: pointer; width: 16px; height: 16px;">
                                        </template>
                                        <template x-if="isAlreadyAdded(acc.id)">
                                            <i class="fa-solid fa-check text-slate-400 text-xs" title="Sudah ditambahkan"></i>
                                        </template>
                                    </td>
                                    <td style="font-family: monospace; font-weight: 700; color: #03193c;" x-text="acc.code"></td>
                                    <td style="color: #334155; font-weight: 500;" x-text="acc.name"></td>
                                    <td style="text-align: center;">
                                        <span class="badge badge-done" style="font-size: 11px;">Active</span>
                                    </td>
                                </tr>
                            </template>
                            <template x-if="filteredAccounts.length === 0">
                                <tr>
                                    <td colspan="4" style="text-align: center; padding: 24px; color: #64748b;">
                                        Tidak ada akun COA yang cocok dengan pencarian.
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="padding:12px 20px; border-top:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; background:#f8fafc;">
                <span style="font-size:12px; color:#64748b;">
                    <strong style="color:#03193c;" x-text="selectedCoaIds.length"></strong> akun dipilih
                </span>
                <div style="display:flex; gap:8px;">
                    <button type="button" class="btn btn-secondary btn-sm" @click="showCoaModal = false">Batal</button>
                    <button type="button" class="btn btn-primary btn-sm" @click="addSelectedCoa()" :disabled="selectedCoaIds.length === 0">Tambahkan ke List</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const coaMasterList = {!! $accountsJson !!};
const initialDetailsList = {!! $initialDetailsJson !!};

function interfaceEditComponent() {
    return {
        availableAccounts: coaMasterList || [],
        details: initialDetailsList || [],
        nextKey: (initialDetailsList && initialDetailsList.length) ? initialDetailsList.length + 1 : 1,
        showCoaModal: false,
        searchQuery: '',
        selectedCoaIds: [],

        isAlreadyAdded(id) {
            return this.details.some(d => String(d.chart_of_account_id) === String(id));
        },

        isAccountSelected(id) {
            return this.selectedCoaIds.includes(String(id));
        },

        toggleAccountSelect(id) {
            const sId = String(id);
            const idx = this.selectedCoaIds.indexOf(sId);
            if (idx > -1) {
                this.selectedCoaIds.splice(idx, 1);
            } else {
                this.selectedCoaIds.push(sId);
            }
        },

        get filteredAccounts() {
            const q = (this.searchQuery || '').trim().toLowerCase();
            if (!q) return this.availableAccounts;
            return this.availableAccounts.filter(acc => {
                return (acc.code || '').toLowerCase().includes(q) || (acc.name || '').toLowerCase().includes(q);
            });
        },

        get visibleUnaddedAccounts() {
            return this.filteredAccounts.filter(acc => !this.isAlreadyAdded(acc.id));
        },

        get isAllVisibleSelected() {
            const unadded = this.visibleUnaddedAccounts;
            if (unadded.length === 0) return false;
            return unadded.every(acc => this.selectedCoaIds.includes(String(acc.id)));
        },

        toggleSelectAll() {
            const unadded = this.visibleUnaddedAccounts;
            if (this.isAllVisibleSelected) {
                const unaddedIds = new Set(unadded.map(a => String(a.id)));
                this.selectedCoaIds = this.selectedCoaIds.filter(id => !unaddedIds.has(id));
            } else {
                const set = new Set(this.selectedCoaIds);
                unadded.forEach(a => set.add(String(a.id)));
                this.selectedCoaIds = Array.from(set);
            }
        },

        openCoaModal() {
            this.searchQuery = '';
            this.selectedCoaIds = [];
            this.showCoaModal = true;
            this.$nextTick(() => {
                if (this.$refs.searchInput) {
                    this.$refs.searchInput.focus();
                }
            });
        },

        addSelectedCoa() {
            if (this.selectedCoaIds.length === 0) return;
            this.selectedCoaIds.forEach(id => {
                if (!this.isAlreadyAdded(id)) {
                    const acc = this.availableAccounts.find(a => String(a.id) === String(id));
                    if (acc) {
                        this.details.push({
                            key: 'item_' + (this.nextKey++),
                            chart_of_account_id: String(acc.id),
                            code: acc.code,
                            name: acc.name,
                            type: acc.type,
                            status: '1'
                        });
                    }
                }
            });
            this.showCoaModal = false;
            this.selectedCoaIds = [];
        },

        removeRow(index) {
            this.details.splice(index, 1);
        }
    };
}
</script>
@endsection
