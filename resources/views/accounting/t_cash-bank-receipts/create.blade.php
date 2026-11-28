@extends('layouts.app')
@section('title', 'Buat Cash Bank Receipt')
@section('page-title', 'Buat Cash Bank Receipt')

@section('content')
<div class="animate-in" x-data="cashBankForm()">
    <x-page-header title="Buat Cash Bank Receipt" subtitle="Catat penerimaan kas atau bank" :back-url="route('accounting.cash-bank-receipts.index')" />

    @if($errors->any())
    <div class="alert alert-danger" style="margin-bottom:20px;">
        <strong><i class="fa-solid fa-triangle-exclamation"></i> Terdapat kesalahan input:</strong>
        <ul style="margin:8px 0 0 16px; padding:0;">
            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('accounting.cash-bank-receipts.store') }}" enctype="multipart/form-data" id="receipt-form" @submit="if(!validateForm($event)) return false;">
        @csrf

        <div class="card" style="margin-bottom:20px;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3>Informasi Penerimaan</h3>
                <span class="badge badge-secondary">Draft</span>
            </div>
            <div class="card-body">
                <div class="form-row form-row-2" style="gap:16px 24px; margin-bottom:0;">
                    {{-- Baris 1 Kiri: No. Receipt & No. Bukti Kas/Bank --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
                            <div>
                                <label class="form-label">No. Receipt <span style="font-size:11px; color:var(--text-secondary); font-weight:400;">(Otomatis)</span></label>
                                <input type="text" class="form-control" value="[Auto Generated]" readonly disabled style="background:#f1f5f9; color:#64748b; font-weight:600; cursor:not-allowed; height:42px;">
                            </div>
                            <div>
                                <label class="form-label">No. Bukti Kas/Bank <span style="font-size:11px; color:var(--text-secondary); font-weight:400;">(Otomatis)</span></label>
                                <input type="text" class="form-control" :value="type === 'KAS' ? '[Auto - BKM]' : (type === 'BANK' ? '[Auto - BBM]' : '[Auto System]')" readonly disabled style="background:#f1f5f9; color:#64748b; font-weight:600; cursor:not-allowed; height:42px;">
                            </div>
                        </div>
                    </div>

                    {{-- Baris 1 Kanan: Tanggal Transaksi --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Tanggal Transaksi (Date) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="date" name="transaction_date" class="form-control" value="{{ old('transaction_date', date('Y-m-d')) }}" required style="height:42px; {{ $errors->has('transaction_date') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                        @error('transaction_date')
                        <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                        </div>
                        @enderror
                    </div>

                    {{-- Baris 2 Kiri: Type --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Type <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="type" class="form-control" x-model="type" @change="onTypeChange()" required style="font-weight:600; height:42px; {{ $errors->has('type') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                            <option value="">-- Pilih Tipe --</option>
                            <option value="KAS">KAS</option>
                            <option value="BANK">BANK</option>
                        </select>
                        @error('type')
                        <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                        </div>
                        @enderror
                    </div>

                    {{-- Baris 2 Kanan: Akun Kas / Bank (Rekening Tujuan) --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Akun Kas / Bank (Rekening Tujuan) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="chart_of_account_id" class="form-control" x-model="chartOfAccountId" required style="height:42px; {{ $errors->has('chart_of_account_id') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                            <option value="">-- Pilih Akun Kas / Bank --</option>
                            <template x-for="acc in availableAccounts" :key="acc.id">
                                <option :value="acc.id" :selected="acc.id == chartOfAccountId" x-text="'[' + acc.code + '] ' + acc.name"></option>
                            </template>
                        </select>
                        <small x-show="!type" style="color:var(--text-secondary); font-size:11px; display:block; margin-top:3px;">
                            Pilih Tipe (KAS / BANK) terlebih dahulu.
                        </small>
                        @error('chart_of_account_id')
                        <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                        </div>
                        @enderror
                    </div>

                    {{-- Baris 3 Kiri: No. Reference --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">No. Reference</label>
                        <input type="text" name="reference_number" class="form-control" value="{{ old('reference_number') }}" placeholder="Contoh: No. Faktur / Referensi Dokumen" style="height:42px;">
                    </div>

                    {{-- Baris 3 Kanan: Upload Document --}}
                    <div class="form-group" style="margin-bottom:0;" x-data="{ fileName: '', fileUrl: '' }">
                        <label class="form-label">Upload Document</label>
                        <input type="file" name="document_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png" style="height:42px; padding:6px 12px;"
                               @change="
                                   const f = $event.target.files[0];
                                   if (f) {
                                       fileName = f.name;
                                       fileUrl = URL.createObjectURL(f);
                                   } else {
                                       fileName = '';
                                       fileUrl = '';
                                   }
                               ">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:4px;">
                            <span style="font-size:11px; color:var(--text-secondary);">PDF, JPG, PNG maks 5MB</span>
                            <template x-if="fileUrl">
                                <a :href="fileUrl" target="_blank" style="color:var(--primary); font-size:12px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:4px;">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat File (<span x-text="fileName"></span>)
                                </a>
                            </template>
                        </div>
                    </div>

                    {{-- Baris 4 Kiri: Notes --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Notes (Keterangan) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Masukkan keterangan transaksi penerimaan..." required style="resize:vertical; {{ $errors->has('notes') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">{{ old('notes') }}</textarea>
                        @error('notes')
                        <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                        </div>
                        @enderror
                    </div>

                    {{-- Baris 4 Kanan: Total Penerimaan (Amount) --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Total Penerimaan (Amount)</label>
                        <input type="text" class="form-control" :value="'IDR ' + formatAmount(totalAmount)" readonly disabled tabindex="-1" style="background:#f1f5f9; color:#1e293b; font-weight:600; cursor:default; height:42px; pointer-events:none; user-select:none;">
                    </div>
                </div>
            </div>
        </div>

        {{-- Detail Items --}}
        <div class="card" style="margin-bottom:20px;">
            <div class="card-body" style="padding:20px;">
                <h3 style="margin:0 0 16px; font-size:16px; font-weight:700;">Cash Bank Receipt Detail</h3>
                @error('items')
                <div style="color:#ef4444; font-size:12px; font-weight:600; margin-bottom:12px; display:flex; align-items:center; gap:4px; background:#fef2f2; padding:8px 12px; border-radius:6px; border:1px solid #fecaca;">
                    <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                </div>
                @enderror
                <button type="button" class="btn btn-primary btn-sm" style="margin-bottom:16px;" @click="addItem()">
                    <i class="fa-solid fa-plus"></i> Add to List
                </button>
                <div class="table-responsive">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th style="width:50px;">No</th>
                                <th>Kode Akun <span style="color:#ef4444; font-weight:700;">*</span></th>
                                <th>Deskripsi</th>
                                <th style="text-align:right;">Jumlah <span style="color:#ef4444; font-weight:700;">*</span></th>
                                <th>Catatan Detail <span style="color:#ef4444; font-weight:700;">*</span></th>
                                <th style="text-align:center;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(item, idx) in items" :key="item.uid">
                                <tr>
                                    <td style="text-align:center; color:var(--text-secondary);" x-text="idx + 1"></td>
                                    <td>
                                        <select :name="`items[${idx}][chart_of_account_id]`" class="form-control" x-model="item.chart_of_account_id" required style="min-width:200px;">
                                            <option value="">-- Pilih Akun --</option>
                                            @foreach($accounts as $acc)
                                             <option value="{{ $acc->id }}">[{{ $acc->code }}] {{ $acc->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" :name="`items[${idx}][description]`" class="form-control" x-model="item.description" placeholder="Deskripsi...">
                                    </td>
                                    <td>
                                        <input type="text" 
                                               inputmode="numeric" 
                                               :value="formatRupiah(item.amount)" 
                                               @input="onAmountInput(item, $event)" 
                                               @focus="$event.target.select()" 
                                               @blur="if(item.amount) $event.target.value = formatRupiah(item.amount)" 
                                               class="form-control" 
                                               placeholder="0" 
                                               style="text-align:right; min-width:130px; font-weight:600;">
                                        <input type="hidden" :name="`items[${idx}][amount]`" :value="item.amount">
                                    </td>
                                    <td>
                                        <input type="text" :name="`items[${idx}][notes]`" class="form-control" x-model="item.notes" placeholder="Catatan..." required style="min-width:160px;">
                                    </td>
                                    <td style="text-align:center;">
                                        <button type="button" class="btn btn-danger btn-sm btn-icon" @click="removeItem(idx)" title="Hapus baris">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                            <template x-if="items.length === 0">
                                <tr>
                                    <td colspan="6" style="text-align:center; padding:28px; color:var(--text-secondary); font-size:13px;">
                                        Belum ada rincian penerimaan. Klik <strong>Add to List</strong> untuk menambah rincian.
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Action Buttons --}}
        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:20px; margin-bottom:32px;">
            @can('accounting.cash-bank-receipts.view')
            <a href="{{ route('accounting.cash-bank-receipts.index') }}" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
            @endcan
            <div>
                <button type="submit" class="btn btn-primary" style="padding: 9px 20px; font-weight: 600;">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Draft
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function cashBankForm() {
    return {
        type: '{{ old('type', 'KAS') }}',
        chartOfAccountId: '{{ old('chart_of_account_id', '') }}',
        kasAccounts: @json($kasAccounts),
        bankAccounts: @json($bankAccounts),
        items: (@json(old('items', []))).map((it, idx) => ({
            uid: idx + 1,
            chart_of_account_id: it.chart_of_account_id || '',
            description: it.description || '',
            amount: it.amount || 0,
            notes: it.notes || ''
        })),
        totalAmount: 0,
        uid: 1,
        get availableAccounts() {
            if (this.type === 'KAS') return this.kasAccounts;
            if (this.type === 'BANK') return this.bankAccounts;
            return [];
        },
        onTypeChange() {
            const validIds = this.availableAccounts.map(a => a.id.toString());
            if (!validIds.includes(this.chartOfAccountId ? this.chartOfAccountId.toString() : '')) {
                this.chartOfAccountId = this.availableAccounts.length > 0 ? this.availableAccounts[0].id : '';
            }
        },
        init() {
            this.uid = this.items.length + 1;
            this.calcTotal();
            this.onTypeChange();
        },
        addItem() {
            this.items.push({ uid: this.uid++, chart_of_account_id: '', description: '', amount: 0, notes: '' });
        },
        removeItem(idx) {
            this.items.splice(idx, 1);
            this.calcTotal();
        },
        calcTotal() {
            this.totalAmount = this.items.reduce((s, i) => s + (parseFloat(i.amount) || 0), 0);
        },
        formatAmount(val) {
            return new Intl.NumberFormat('id-ID').format(val || 0);
        },
        formatRupiah(val) {
            if (val === undefined || val === null || val === '') return '';
            let num = typeof val === 'number' ? Math.round(val) : parseInt(String(val).replace(/\D/g, ''), 10);
            if (isNaN(num) || num === 0) return '';
            return new Intl.NumberFormat('id-ID').format(num);
        },
        unformatRupiah(val) {
            if (val === undefined || val === null || val === '') return 0;
            if (typeof val === 'number') return Math.round(val);
            let digits = String(val).replace(/\D/g, '');
            return digits ? parseInt(digits, 10) : 0;
        },
        onAmountInput(item, e) {
            let oldVal = e.target.value;
            let oldCursor = e.target.selectionStart;
            let digitsBefore = oldVal.slice(0, oldCursor).replace(/\D/g, '').length;

            let digits = oldVal.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
            let formatted = digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
            e.target.value = formatted;

            let newCursor = formatted.length;
            if (digitsBefore === 0) {
                newCursor = 0;
            } else {
                let count = 0;
                for (let i = 0; i < formatted.length; i++) {
                    if (/\d/.test(formatted[i])) count++;
                    if (count === digitsBefore) {
                        newCursor = i + 1;
                        break;
                    }
                }
            }
            e.target.setSelectionRange(newCursor, newCursor);

            item.amount = digits ? parseInt(digits, 10) : 0;
            this.calcTotal();
        },
        validateForm(e) {
            if (this.items.length === 0) {
                alert('Minimal harus menambahkan 1 rincian item penerimaan.');
                e.preventDefault();
                return false;
            }
            for (let i = 0; i < this.items.length; i++) {
                let it = this.items[i];
                if (!it.chart_of_account_id) {
                    alert('Baris ke-' + (i + 1) + ': Kode Akun wajib dipilih.');
                    e.preventDefault();
                    return false;
                }
                if (!it.amount || it.amount <= 0) {
                    alert('Baris ke-' + (i + 1) + ': Jumlah nominal harus lebih dari 0.');
                    e.preventDefault();
                    return false;
                }
                if (!it.notes || !it.notes.trim()) {
                    alert('Baris ke-' + (i + 1) + ': Catatan Detail wajib diisi.');
                    e.preventDefault();
                    return false;
                }
            }
            return true;
        }
    }
}

@if(count($missingInterfaces ?? []) > 0)
document.addEventListener('DOMContentLoaded', function () {
    const missingList = @json($missingInterfaces).join(', ');
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'warning',
            title: 'Interface Akuntansi Belum Diatur',
            html: 'Variabel Interface berikut belum di-setting atau belum aktif:<br><strong style="color:#b91c1c;">' + missingList + '</strong><br><br>Silakan atur terlebih dahulu pada menu <b>Interface Akuntansi</b>.',
            confirmButtonColor: '#03193c',
            confirmButtonText: 'Oke',
            allowOutsideClick: false,
            allowEscapeKey: false
        }).then(() => {
            window.location.href = "{{ route('accounting.cash-bank-receipts.index') }}";
        });
    } else {
        alert('Interface Akuntansi belum diatur (' + missingList + '). Silakan atur terlebih dahulu di menu Interface Akuntansi.');
        window.location.href = "{{ route('accounting.cash-bank-receipts.index') }}";
    }
});
@endif
</script>
@endpush
