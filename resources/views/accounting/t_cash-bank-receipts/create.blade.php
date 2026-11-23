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

    <form method="POST" action="{{ route('accounting.cash-bank-receipts.store') }}" enctype="multipart/form-data" id="receipt-form" @submit="submitForm($event)">
        @csrf

        <div class="card" style="margin-bottom:20px;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3>Informasi Penerimaan</h3>
                <span class="badge badge-secondary">Draft</span>
            </div>
            <div class="card-body">
                <div class="form-row form-row-2" style="gap:16px 24px; margin-bottom:0;">
                    {{-- Baris 1 Kiri: No. Receipt --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">No. Receipt <span style="font-size:11px; color:var(--text-secondary); font-weight:400;">(Terkunci - Otomatis Sistem)</span></label>
                        <input type="text" class="form-control" value="[Auto Generated]" readonly disabled style="background:#f1f5f9; color:#64748b; font-weight:600; cursor:not-allowed; height:42px;">
                    </div>

                    {{-- Baris 1 Kanan: Tanggal Transaksi --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Tanggal Transaksi (Date) <span style="color:var(--danger);">*</span></label>
                        <input type="date" name="transaction_date" class="form-control" value="{{ old('transaction_date', date('Y-m-d')) }}" required style="height:42px;">
                    </div>

                    {{-- Baris 2 Kiri: Type --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Type <span style="color:var(--danger);">*</span></label>
                        <select name="type" class="form-control" x-model="type" @change="onTypeChange()" required style="font-weight:600; height:42px;">
                            <option value="">-- Pilih Tipe --</option>
                            <option value="KAS">KAS</option>
                            <option value="BANK">BANK</option>
                        </select>
                    </div>

                    {{-- Baris 2 Kanan: Akun Kas / Bank (Rekening Tujuan) --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Akun Kas / Bank (Rekening Tujuan) <span style="color:var(--danger);">*</span></label>
                        <select name="chart_of_account_id" class="form-control" x-model="chartOfAccountId" required style="height:42px;">
                            <option value="">-- Pilih Akun Kas / Bank --</option>
                            <template x-for="acc in availableAccounts" :key="acc.id">
                                <option :value="acc.id" :selected="acc.id == chartOfAccountId" x-text="'[' + acc.code + '] ' + acc.name"></option>
                            </template>
                        </select>
                        <small x-show="!type" style="color:var(--text-secondary); font-size:11px; display:block; margin-top:3px;">
                            Pilih Tipe (KAS / BANK) terlebih dahulu.
                        </small>
                    </div>

                    {{-- Baris 3 Kiri: No. Kas/Bank/Giro --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">No. Kas/Bank/Giro</label>
                        <input type="text" name="voucher_number" class="form-control" value="{{ old('voucher_number') }}" placeholder="Contoh: No. Cek / BG / Ref Transfer / BKM" style="height:42px;">
                    </div>

                    {{-- Baris 3 Kanan: No. Reference --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">No. Reference</label>
                        <input type="text" name="reference_number" class="form-control" value="{{ old('reference_number') }}" placeholder="Contoh: No. Faktur / Referensi Dokumen" style="height:42px;">
                    </div>

                    {{-- Baris 4 Kiri: Kategori / Group --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Kategori / Group</label>
                        <select name="group" class="form-control" style="height:42px;">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($groups as $grpKey => $grpLabel)
                            <option value="{{ $grpKey }}" {{ old('group') === $grpKey ? 'selected' : '' }}>{{ $grpLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Baris 4 Kanan: Upload Document --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Upload Document</label>
                        <input type="file" name="document_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png" style="height:42px; padding:6px 12px;">
                        <div style="font-size:11px; color:var(--text-secondary); margin-top:3px;">PDF, JPG, PNG maks 5MB</div>
                    </div>

                    {{-- Baris 5 Kiri: Notes --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Notes (Keterangan) <span style="color:var(--danger);">*</span></label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Masukkan keterangan transaksi penerimaan..." required style="resize:vertical;">{{ old('notes') }}</textarea>
                    </div>

                    {{-- Baris 5 Kanan: Amount Summary Box --}}
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Total Penerimaan (Amount)</label>
                        <div style="background:#f1f5f9; border:1px dashed #cbd5e1; border-radius:8px; padding:12px 16px; display:flex; align-items:center; justify-content:space-between; min-height:58px;">
                            <span style="font-size:12px; color:#64748b; display:inline-flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-calculator" style="color:#94a3b8; font-size:14px;"></i>
                                <span>Total dari Detail Items</span>
                            </span>
                            <span style="font-size:18px; font-weight:800; color:#059669; font-family:monospace;">
                                IDR <span x-text="formatAmount(totalAmount)">0</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Detail Items --}}
        <div class="card" style="margin-bottom:20px;">
            <div class="card-body" style="padding:20px;">
                <h3 style="margin:0 0 16px; font-size:16px; font-weight:700;">Cash Bank Receipt Detail</h3>
                <button type="button" class="btn btn-primary btn-sm" style="margin-bottom:16px;" @click="addItem()">
                    <i class="fa-solid fa-plus"></i> Add to List
                </button>
                <div class="table-responsive">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th style="width:50px;">No</th>
                                <th>Kode Akun</th>
                                <th>Deskripsi</th>
                                <th style="text-align:right;">Jumlah</th>
                                <th>Catatan Detail <span style="color:var(--danger);">*</span></th>
                                <th style="text-align:center;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(item, idx) in items" :key="item.uid">
                                <tr>
                                    <td style="text-align:center; color:var(--text-secondary);" x-text="idx + 1"></td>
                                    <td>
                                        <select :name="`items[${idx}][chart_of_account_id]`" class="form-control" x-model="item.chart_of_account_id" required style="min-width:200px;">
                                            <option value="">-- Pilih Akun Pendapatan --</option>
                                            @foreach($accounts as $acc)
                                            <option value="{{ $acc->id }}">[{{ $acc->code }}] {{ $acc->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" :name="`items[${idx}][description]`" class="form-control" x-model="item.description" placeholder="Deskripsi...">
                                    </td>
                                    <td>
                                        <input type="number" :name="`items[${idx}][amount]`" class="form-control" x-model.number="item.amount" @input="calcTotal()" min="0" step="1" placeholder="0" style="text-align:right; min-width:130px;">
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
            <a href="{{ route('accounting.cash-bank-receipts.index') }}" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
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
        submitForm(e) {
            const valid = this.items.filter(i => i.chart_of_account_id && parseFloat(i.amount) > 0);
            if (valid.length === 0) {
                e.preventDefault();
                alert('Detail penerimaan harus memiliki minimal 1 item dengan akun dan jumlah lebih dari 0.');
                return false;
            }
        }
    }
}
</script>
@endpush
