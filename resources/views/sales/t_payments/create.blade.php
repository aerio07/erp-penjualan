@extends('layouts.app')
@section('title', 'Catat Pembayaran Piutang Customer')
@section('page-title', 'Catat Pembayaran Piutang Customer')

@section('content')
<div class="animate-in" x-data="paymentForm()">
    <x-page-header 
        title="Catat Pembayaran Piutang (Cicilan / Pelunasan)" 
        subtitle="Pilih Invoice Penjualan customer dan ketik jumlah nominal rupiah yang dibayarkan."
        :back-url="route('sales.payments.index')"
    />

    @if(!($piutangConfigured ?? true))
    <div style="margin-bottom: 16px; padding: 12px 16px; background: #fffbeb; border: 1px solid #f59e0b; border-radius: 10px; color: #92400e; display: flex; align-items: flex-start; gap: 10px; font-size: 13px;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size: 18px; color: #d97706; margin-top: 2px;"></i>
        <div>
            <strong>Peringatan Interface Akuntansi:</strong> Variabel <code>var_ar</code> belum di-setting atau belum memiliki akun COA aktif di Interface Akuntansi. Anda tetap dapat menyimpan Draft, namun penerimaan <strong>tidak dapat diposting</strong> sebelum diatur di
            <a href="{{ route('accounting.interfaces.index') }}" style="color: #b45309; font-weight: 700; text-decoration: underline;">Menu Interface Akuntansi</a>.
        </div>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger" style="margin-bottom: 16px; display: flex; align-items: center; gap: 10px;">
        <i class="fa-solid fa-circle-exclamation" style="font-size: 18px;"></i>
        <div>{{ session('error') }}</div>
    </div>
    @endif

    @can('sales.payments.create')
    <form method="POST" action="{{ route('sales.payments.store') }}" @submit="validateForm($event)">
        @csrf

        <div class="grid grid-3" style="margin-bottom:20px;">
            <div class="card" style="grid-column:span 2;">
                <div class="card-header"><h3>Form Pembayaran Piutang</h3></div>
                <div class="card-body">
                    <div class="form-row form-row-2" style="margin-bottom:14px;">
                        <div class="form-group">
                            <label class="form-label">No. Pembayaran</label>
                            <input type="text" class="form-control" value="[ Otomatis oleh Sistem (BBM / BKM) ]" readonly style="background:var(--bg-muted, #f1f5f9); color:var(--text-secondary); font-weight:600;">
                            <small style="color:var(--text-secondary); font-size:11px;">Nomor bukti otomatis dihasilkan sistem saat disimpan (Bank: BBM, Kas: BKM).</small>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tanggal Diterima <span style="color:var(--danger);">*</span></label>
                            <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Invoice Penjualan <span style="color:var(--danger);">*</span></label>
                        <x-searchable-select 
                            name="sales_invoice_id" 
                            :options="$unpaidInvoices->map(fn($inv) => ['id' => $inv->id, 'name' => $inv->invoice_number . ' - ' . ($inv->salesOrder->customer->name ?? '-') . ' (Sisa Piutang: Rp ' . number_format($inv->outstanding_amount, 0, ',', '.') . ')'])" 
                            placeholder="-- Pilih Invoice Tagihan Customer --" 
                            search-placeholder="Cari nomor invoice atau nama customer..." 
                            on-select="invId => { selectedInvoiceId = invId; onInvoiceChange(); }" 
                            required 
                        />
                    </div>

                    <div class="form-group">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.375rem;">
                            <label class="form-label" style="margin-bottom:0; width:auto;">Nominal Diterima (Rp) <span style="color:var(--danger);">*</span></label>
                            <template x-if="selectedInvoice">
                                <button type="button" class="btn btn-secondary btn-sm" @click="payFull()" style="font-size:10px; padding:1px 6px; height:20px; line-height:1;" title="Isi otomatis sisa piutang">
                                    <i class="fa-solid fa-bolt"></i> Sisa Lunas
                                </button>
                            </template>
                        </div>
                        <div style="position:relative;">
                            <input type="text" 
                                   inputmode="numeric"
                                   name="amount" 
                                   x-currency="amount" 
                                   class="form-control format-currency" 
                                   required 
                                   placeholder="cth: 5.000.000">
                        </div>
                        <template x-if="amount && amount > maxAmount">
                            <div style="color:var(--danger); font-size:11px; font-weight:600; margin-top:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> Melebihi sisa piutang!
                            </div>
                        </template>
                        <template x-if="amount !== null && amount !== '' && amount <= 0">
                            <div style="color:var(--danger); font-size:11px; font-weight:600; margin-top:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> Harus > 0!
                            </div>
                        </template>
                    </div>

                    <div class="form-row form-row-2">
                        <div class="form-group">
                            <label class="form-label">Tipe Pembayaran <span style="color:var(--danger);">*</span></label>
                            <select name="payment_type" x-model="paymentType" @change="onPaymentTypeChange()" class="form-control" required>
                                <option value="bank">Bank (BBM)</option>
                                <option value="kas">Kas (BKM)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Metode Pembayaran <span style="color:var(--danger);">*</span></label>
                            <select name="method" x-model="method" class="form-control" required>
                                <option value="transfer" x-show="paymentType === 'bank'">Bank Transfer (BBM)</option>
                                <option value="cek" x-show="paymentType === 'bank'">Cek Bank (BBM)</option>
                                <option value="cash" x-show="paymentType === 'kas'">Kas / Tunai (BKM)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Akun Kas / Bank (COA) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="chart_of_account_id" 
                                class="form-control" 
                                x-model="selectedCoaId" 
                                required 
                                style="height:42px; {{ $errors->has('chart_of_account_id') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                            <option value="">-- Pilih Akun Kas / Bank --</option>
                            <template x-for="acc in availableAccounts" :key="acc.id">
                                <option :value="acc.id" :selected="acc.id == selectedCoaId" x-text="'[' + acc.code + '] ' + acc.name"></option>
                            </template>
                        </select>
                        <small style="color:var(--text-secondary); font-size:11.5px; display:block; margin-top:4px;">
                            Akun COA ini akan didebitkan pada Jurnal Penerimaan Kas/Bank otomatis.
                        </small>
                        <template x-if="availableAccounts.length === 0">
                            <div style="margin-top: 6px; padding: 8px 12px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; color: #b91c1c; font-size: 12px; display: flex; align-items: center; gap: 8px;">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                <span>
                                    Akun <strong x-text="paymentType === 'kas' ? 'Kas (var_kas)' : 'Bank (var_bank)'"></strong> belum di-setting pada Interface Akuntansi.
                                    <a href="{{ route('accounting.interfaces.index') }}" style="color:#991b1b; font-weight:700; text-decoration:underline;">Atur di Interface</a>
                                </span>
                            </div>
                        </template>
                        @error('chart_of_account_id')
                        <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                        </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">No. Referensi / Bukti Transfer</label>
                        <input type="text" name="reference_number" value="{{ old('reference_number') }}" class="form-control" placeholder="cth: TRF-BCA-123456">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" class="form-control" rows="1" placeholder="Catatan penerimaan...">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Ringkasan Piutang & Sisa Card --}}
            <div class="card">
                <div class="card-header"><h3>Status Piutang & Sisa</h3></div>
                <div class="card-body">
                    <template x-if="selectedInvoice">
                        <div style="display:flex; flex-direction:column; gap:12px; font-size:14px;">
                            <div>
                                <div style="font-size:12px; color:var(--text-secondary);">Customer</div>
                                <div style="font-weight:600;" x-text="selectedInvoice.sales_order?.customer?.name || '-'"></div>
                            </div>
                            <div>
                                <div style="font-size:12px; color:var(--text-secondary);">Jatuh Tempo</div>
                                <div style="font-weight:600;" x-text="selectedInvoice.due_date ? selectedInvoice.due_date.substring(0,10) : '-'"></div>
                            </div>
                            <hr style="border:none; border-top:1px solid var(--border);">
                            <div style="display:flex; justify-content:space-between;">
                                <span style="color:var(--text-secondary);">Total Tagihan Efektif</span>
                                <span style="font-weight:600;" x-text="'Rp ' + formatNum(selectedInvoice.effective_total_amount || selectedInvoice.total_amount)"></span>
                            </div>
                            <template x-if="selectedInvoice.total_reversed_amount > 0">
                                <div style="display:flex; justify-content:space-between; color:var(--danger);">
                                    <span>Pengurang Retur</span>
                                    <span style="font-weight:600;" x-text="'Rp ' + formatNum(selectedInvoice.total_reversed_amount)"></span>
                                </div>
                            </template>
                            <div style="display:flex; justify-content:space-between; color:var(--success);">
                                <span>Sudah Diterima Lalu</span>
                                <span style="font-weight:600;" x-text="'Rp ' + formatNum(selectedInvoice.total_paid || 0)"></span>
                            </div>
                            <div style="display:flex; justify-content:space-between; color:var(--danger); font-size:15px; font-weight:700;">
                                 <span>Sisa Piutang Saat Ini</span>
                                 <span x-text="'Rp ' + formatNum(maxAmount)"></span>
                            </div>
                            <div style="display:flex; justify-content:space-between; color:var(--primary); font-size:14.5px; font-weight:600;">
                                <span>Yang Diterima Sekarang</span>
                                <span x-text="amount > 0 ? 'Rp ' + formatNum(amount) : 'Rp 0'"></span>
                            </div>
                            <hr style="border:none; border-top:1px dashed var(--border);">

                            {{-- Simulasi Sisa Piutang --}}
                            <div style="display:flex; justify-content:space-between; font-size:14px;">
                                <span style="font-weight:600;">Sisa Piutang Nanti</span>
                                <span :style="simulatedRemaining <= 0 && amount > 0 ? 'color:var(--success); font-weight:700; font-size:16px;' : 'color:var(--danger); font-weight:700; font-size:15px;'" x-text="'Rp ' + formatNum(simulatedRemaining)"></span>
                            </div>

                            <template x-if="simulatedRemaining <= 0 && amount > 0">
                                <span class="badge badge-success" style="align-self:center; margin-top:8px; padding:6px 14px; font-size:12.5px;">
                                    <i class="fa-solid fa-circle-check"></i> Status Tagihan: Lunas Penuh
                                </span>
                            </template>
                        </div>
                    </template>
                    <template x-if="!selectedInvoice">
                        <div style="color:var(--text-secondary); font-size:13px; text-align:center; padding:30px 0;">
                            <i class="fa-solid fa-receipt" style="font-size:32px; display:block; margin-bottom:8px; opacity:0.3;"></i>
                            Pilih invoice penjualan untuk melihat ringkasan sisa piutang.
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:20px;">
            <a href="{{ route('sales.payments.index') }}" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
            <div>
                <button type="submit" class="btn btn-primary" style="padding: 9px 20px; font-weight: 600;">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Draft Penerimaan
                </button>
            </div>
        </div>
    </form>
    @endcan
</div>
@endsection

@push('scripts')
<script>
const invoices = @json($unpaidInvoices->keyBy('id'));
const initialInvoiceId = "{{ $selectedInvoiceId ?? '' }}";

function paymentForm() {
    return {
        selectedInvoiceId: initialInvoiceId,
        selectedInvoice: null,
        amount: null,
        paymentType: "{{ old('payment_type', 'bank') }}",
        method: "{{ old('method', 'transfer') }}",
        selectedCoaId: "{{ old('chart_of_account_id', '') }}",
        kasAccounts: @json($kasAccounts),
        bankAccounts: @json($bankAccounts),

        get availableAccounts() {
            if (this.paymentType === 'kas') return this.kasAccounts;
            if (this.paymentType === 'bank') return this.bankAccounts;
            return [];
        },

        init() {
            if (this.selectedInvoiceId) {
                this.onInvoiceChange();
            }
            this.syncCoaAccount();
        },

        onPaymentTypeChange() {
            if (this.paymentType === 'kas') {
                this.method = 'cash';
            } else {
                if (this.method === 'cash') this.method = 'transfer';
            }
            this.syncCoaAccount();
        },

        syncCoaAccount() {
            const validIds = this.availableAccounts.map(a => a.id.toString());
            if (!validIds.includes(this.selectedCoaId ? this.selectedCoaId.toString() : '')) {
                this.selectedCoaId = this.availableAccounts.length > 0 ? this.availableAccounts[0].id : '';
            }
        },

        onInvoiceChange() {
            if (!this.selectedInvoiceId || !invoices[this.selectedInvoiceId]) {
                this.selectedInvoice = null;
                this.amount = null;
                return;
            }
            this.selectedInvoice = invoices[this.selectedInvoiceId];
            this.amount = null; // Biarkan kosong agar user mengetik sendiri nominal bayarnya
        },

        payFull() {
            if (this.selectedInvoice) {
                this.amount = this.maxAmount;
            }
        },

        get maxAmount() {
            return this.selectedInvoice ? (parseFloat(this.selectedInvoice.outstanding_amount) || 0) : 0;
        },

        get isPaymentInvalid() {
            return !this.selectedInvoice || !this.amount || this.amount <= 0 || this.amount > this.maxAmount;
        },

        validateForm(e) {
            if (!this.selectedInvoice) {
                alert('Pilih Invoice Penjualan terlebih dahulu.');
                e.preventDefault();
                return false;
            }
            if (!this.amount || this.amount <= 0) {
                alert('Ketik nominal yang diterima dari customer.');
                e.preventDefault();
                return false;
            }
            if (this.amount > this.maxAmount) {
                alert('Nominal penerimaan melebihi sisa piutang (Maks: Rp ' + this.formatNum(this.maxAmount) + ').');
                e.preventDefault();
                return false;
            }
            return true;
        },

        get simulatedRemaining() {
            const pay = Math.max(0, Number(this.amount) || 0);
            return Math.max(0, this.maxAmount - pay);
        },

        formatNum(v) {
            return new Intl.NumberFormat('id-ID').format(Math.round(v || 0));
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
            window.location.href = "{{ route('sales.payments.index') }}";
        });
    } else {
        alert('Interface Akuntansi belum diatur (' + missingList + '). Silakan atur terlebih dahulu di menu Interface Akuntansi.');
        window.location.href = "{{ route('sales.payments.index') }}";
    }
});
@endif
</script>
@endpush
