@extends('layouts.app')
@section('title', 'Catat Pembayaran Hutang Supplier')
@section('page-title', 'Catat Pembayaran Hutang Supplier')

@section('content')
<div class="animate-in" x-data="paymentForm()">
    <x-page-header 
        title="Catat Pembayaran Hutang" 
        subtitle="Pilih Invoice Pembelian dan ketik jumlah nominal rupiah yang dibayarkan."
        :back-url="route('purchase.payments.index')"
    />

    @if(!($hutangConfigured ?? true))
    <div style="margin-bottom: 16px; padding: 12px 16px; background: #fffbeb; border: 1px solid #f59e0b; border-radius: 10px; color: #92400e; display: flex; align-items: flex-start; gap: 10px; font-size: 13px;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size: 18px; color: #d97706; margin-top: 2px;"></i>
        <div>
            <strong>Peringatan Interface Akuntansi:</strong> Variabel <code>var_ap</code> belum di-setting atau belum memiliki akun COA aktif di Interface Akuntansi. Anda tetap dapat menyimpan Draft, namun pembayaran <strong>tidak dapat diposting</strong> sebelum diatur di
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

    <form method="POST" action="{{ route('purchase.payments.store') }}" @submit="validateForm($event)">
        @csrf

        <div class="grid grid-3" style="margin-bottom:20px;">
            <div class="card" style="grid-column:span 2;">
                <div class="card-header"><h3>Form Pembayaran</h3></div>
                <div class="card-body">
                    <div class="form-row form-row-2" style="margin-bottom:14px;">
                        <div class="form-group">
                            <label class="form-label">No. Pembayaran</label>
                            <input type="text" class="form-control" value="[ Otomatis oleh Sistem (BBK / BKK) ]" readonly style="background:var(--bg-muted, #f1f5f9); color:var(--text-secondary); font-weight:600; height:42px;">
                            <small style="color:var(--text-secondary); font-size:11px;">Nomor bukti otomatis dihasilkan sistem saat disimpan (Bank: BBK, Kas: BKK).</small>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tanggal Bayar <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" class="form-control" required style="height:42px; {{ $errors->has('payment_date') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                            @error('payment_date')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Invoice Pembelian <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <x-searchable-select 
                            name="purchase_invoice_id" 
                            :options="$unpaidInvoices->map(fn($inv) => ['id' => $inv->id, 'name' => $inv->invoice_number . ' - ' . ($inv->purchaseOrder->supplier->name ?? '-') . ' (Sisa Hutang: Rp ' . number_format($inv->outstanding_amount, 0, ',', '.') . ')'])" 
                            placeholder="-- Pilih Invoice Tagihan --" 
                            search-placeholder="Cari nomor invoice atau nama supplier..." 
                            on-select="invId => { selectedInvoiceId = invId; onInvoiceChange(); }" 
                            required 
                        />
                        @error('purchase_invoice_id')
                        <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                        </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.375rem;">
                            <label class="form-label" style="margin-bottom:0; width:auto;">Nominal Bayar (Rp) <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <template x-if="selectedInvoice">
                                <button type="button" class="btn btn-secondary btn-sm" @click="payFull()" style="font-size:10px; padding:1px 6px; height:20px; line-height:1;" title="Isi otomatis sisa hutang">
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
                                   placeholder="cth: 5.000.000"
                                   style="height:42px; {{ $errors->has('amount') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                        </div>
                        <template x-if="amount && amount > maxAmount">
                            <div style="color:#ef4444; font-size:11px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> Melebihi sisa hutang!
                            </div>
                        </template>
                        <template x-if="amount !== null && amount !== '' && amount <= 0">
                            <div style="color:#ef4444; font-size:11px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> Harus > 0!
                            </div>
                        </template>
                        @error('amount')
                        <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                        </div>
                        @enderror
                    </div>

                    <div class="form-row form-row-2">
                        <div class="form-group">
                            <label class="form-label">Tipe Pembayaran <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <select name="payment_type" x-model="paymentType" @change="onPaymentTypeChange()" class="form-control" required style="height:42px; {{ $errors->has('payment_type') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                                <option value="bank">Bank (BBK)</option>
                                <option value="kas">Kas (BKK)</option>
                            </select>
                            @error('payment_type')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="form-label">Metode Pembayaran <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <select name="method" x-model="method" class="form-control" required style="height:42px; {{ $errors->has('method') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                                <option value="transfer" x-show="paymentType === 'bank'">Bank Transfer (BBK)</option>
                                <option value="cek" x-show="paymentType === 'bank'">Cek Bank (BBK)</option>
                                <option value="cash" x-show="paymentType === 'kas'">Kas / Tunai (BKK)</option>
                            </select>
                            @error('method')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                            @enderror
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
                            Akun COA ini akan dikreditkan pada Jurnal Pengeluaran Kas/Bank otomatis.
                        </small>
                        <template x-if="availableAccounts.length === 0">
                            <div style="margin-top: 6px; padding: 8px 12px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; color: #b91c1c; font-size: 12px; display: flex; align-items: center; gap: 8px;">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                <span>
                                    Akun <strong x-text="paymentType === 'kas' ? 'Kas (var_kas)' : 'Bank (var_bank)'"></strong> belum di-setting pada Interface Akuntansi.
                                    @can('accounting.interfaces.view')
                                    <a href="{{ route('accounting.interfaces.index') }}" style="color:#991b1b; font-weight:700; text-decoration:underline;">Atur di Interface</a>
                                    @endcan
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
                        <input type="text" name="reference_number" value="{{ old('reference_number') }}" class="form-control" placeholder="cth: TRF-BCA-123456" style="height:42px;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" class="form-control" rows="1" placeholder="Catatan pembayaran...">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Ringkasan Tagihan & Sisa Card --}}
            <div class="card">
                <div class="card-header"><h3>Status Tagihan & Sisa</h3></div>
                <div class="card-body">
                    <template x-if="selectedInvoice">
                        <div style="display:flex; flex-direction:column; gap:12px; font-size:14px;">
                            <div>
                                <div style="font-size:12px; color:var(--text-secondary);">Supplier</div>
                                <div style="font-weight:600;" x-text="selectedInvoice.purchase_order?.supplier?.name || '-'"></div>
                            </div>
                            <div>
                                <div style="font-size:12px; color:var(--text-secondary);">Jatuh Tempo</div>
                                <div style="font-weight:600;" x-text="selectedInvoice.due_date ? selectedInvoice.due_date.substring(0,10) : '-'"></div>
                            </div>
                            <hr style="border:none; border-top:1px solid var(--border);">
                            <div style="display:flex; justify-content:space-between;">
                                <span style="color:var(--text-secondary);">Nominal Tagihan</span>
                                <span style="font-weight:600;" x-text="'Rp ' + formatNum(selectedInvoice.effective_total_amount || selectedInvoice.total_amount)"></span>
                            </div>
                            <template x-if="selectedInvoice.total_reversed_amount > 0">
                                <div style="display:flex; justify-content:space-between; color:var(--danger);">
                                    <span>Pengurang Retur</span>
                                    <span style="font-weight:600;" x-text="'Rp ' + formatNum(selectedInvoice.total_reversed_amount)"></span>
                                </div>
                            </template>
                            <div style="display:flex; justify-content:space-between; color:var(--success);">
                                <span>Sudah Dibayar Lalu</span>
                                <span style="font-weight:600;" x-text="'Rp ' + formatNum(selectedInvoice.total_paid || 0)"></span>
                            </div>
                            <div style="display:flex; justify-content:space-between; color:var(--danger); font-size:15px; font-weight:700;">
                                <span>Sisa Hutang Saat Ini</span>
                                <span x-text="'Rp ' + formatNum(maxAmount)"></span>
                            </div>
                            <div style="display:flex; justify-content:space-between; color:var(--primary); font-size:14.5px; font-weight:600;">
                                <span>Yang Dibayar Sekarang</span>
                                <span x-text="amount > 0 ? 'Rp ' + formatNum(amount) : 'Rp 0'"></span>
                            </div>
                            <hr style="border:none; border-top:1px dashed var(--border);">
                            
                            {{-- Simulasi Sisa Tagihan --}}
                            <div style="display:flex; justify-content:space-between; font-size:14px;">
                                <span style="font-weight:600;">Sisa Hutang Nanti</span>
                                <span :style="simulatedRemaining <= 0 && amount > 0 ? 'color:var(--success); font-weight:700; font-size:16px;' : 'color:var(--danger); font-weight:700; font-size:15px;'" x-text="'Rp ' + formatNum(simulatedRemaining)"></span>
                            </div>

                            <div style="margin-top:6px;">
                                <template x-if="!amount || amount <= 0">
                                    <span class="badge badge-unpaid" style="font-size:12px; padding:6px 12px; display:inline-block;">
                                        Ketik nominal yang ingin Anda bayarkan
                                    </span>
                                </template>
                                <template x-if="amount > 0 && amount < maxAmount">
                                    <span class="badge badge-pending" style="font-size:12px; padding:6px 12px; display:inline-block;">
                                        <i class="fa-solid fa-clock-rotate-left"></i> Status: Cicilan (Sisa Hutang Rp <span x-text="formatNum(simulatedRemaining)"></span>)
                                    </span>
                                </template>
                                <template x-if="amount >= maxAmount && amount > 0">
                                    <span class="badge badge-done" style="font-size:12px; padding:6px 12px; display:inline-block;">
                                        <i class="fa-solid fa-circle-check"></i> Status: Lunas Penuh (Sisa Hutang Rp 0)
                                    </span>
                                </template>
                            </div>

                            {{-- Supplier Bank Account Information --}}
                            <template x-if="selectedInvoice && selectedInvoice.purchase_order && selectedInvoice.purchase_order.supplier && (selectedInvoice.purchase_order.supplier.bank_name || selectedInvoice.purchase_order.supplier.bank_account_number)">
                                <div style="margin-top:14px; padding:10px 12px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; font-size:12px;">
                                    <div style="font-weight:700; color:#1e40af; margin-bottom:3px; display:flex; align-items:center; gap:4px;">
                                        <span class="material-symbols-outlined text-[16px]">account_balance</span>
                                        Rekening Transfer Supplier:
                                    </div>
                                    <div style="color:#1e3a8a; font-weight:600;">
                                        <span x-text="selectedInvoice.purchase_order.supplier.bank_name || 'Bank'"></span>: 
                                        <span x-text="selectedInvoice.purchase_order.supplier.bank_account_number" style="font-family:monospace; font-weight:700;"></span>
                                    </div>
                                    <template x-if="selectedInvoice.purchase_order.supplier.bank_account_holder">
                                        <div style="color:#475569; font-size:11px; margin-top:2px;">
                                            a/n <span x-text="selectedInvoice.purchase_order.supplier.bank_account_holder"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                    <template x-if="!selectedInvoice">
                        <div style="text-align:center; padding:24px 0; color:var(--text-secondary); font-size:13px;">
                            <i class="fa-solid fa-receipt" style="font-size:28px; margin-bottom:8px; display:block; opacity:0.4;"></i>
                            Pilih Invoice Pembelian terlebih dahulu
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:20px;">
            @can('purchase.payments.view')
            <a href="{{ route('purchase.payments.index') }}" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
            @endcan
            <div>
                <button type="submit" class="btn btn-primary" style="padding: 9px 20px; font-weight: 600;">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Draft Pembayaran
                </button>
            </div>
        </div>
    </form>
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

        get simulatedRemaining() {
            const pay = Math.max(0, Number(this.amount) || 0);
            return Math.max(0, this.maxAmount - pay);
        },

        get isPaymentInvalid() {
            return !this.selectedInvoice || !this.amount || this.amount <= 0 || this.amount > this.maxAmount;
        },

        validateForm(e) {
            const showMsg = (msg) => {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: msg,
                        confirmButtonColor: '#03193c',
                        confirmButtonText: 'Mengerti'
                    });
                } else {
                    alert(msg);
                }
            };

            if (!this.selectedInvoice) {
                showMsg('Pilih Invoice Pembelian terlebih dahulu.');
                e.preventDefault();
                return false;
            }
            if (!this.amount || this.amount <= 0) {
                showMsg('Ketik nominal yang ingin Anda bayarkan.');
                e.preventDefault();
                return false;
            }
            if (this.amount > this.maxAmount) {
                showMsg('Nominal pembayaran melebihi sisa hutang (Maks: Rp ' + this.formatNum(this.maxAmount) + ').');
                e.preventDefault();
                return false;
            }
            return true;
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
            window.location.href = "{{ route('purchase.payments.index') }}";
        });
    } else {
        alert('Interface Akuntansi belum diatur (' + missingList + '). Silakan atur terlebih dahulu di menu Interface Akuntansi.');
        window.location.href = "{{ route('purchase.payments.index') }}";
    }
});
@endif
</script>
@endpush
