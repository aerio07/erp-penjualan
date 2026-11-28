@extends('layouts.app')
@section('title', 'Edit Pembayaran Piutang - ' . ($payment->reference_number ?: 'Ref #' . $payment->id))
@section('page-title', 'Edit Pembayaran Piutang Customer')

@section('content')
<div class="animate-in" x-data="paymentEditForm()">
    <x-page-header 
        :title="'Edit Pembayaran Piutang: ' . ($payment->reference_number ?: 'Ref #' . $payment->id)" 
        subtitle="Perbarui nominal atau data transaksi penerimaan piutang customer"
        :back-url="route('sales.payments.index')"
    />

    @if(!($piutangConfigured ?? true))
    <div style="margin-bottom: 16px; padding: 12px 16px; background: #fffbeb; border: 1px solid #f59e0b; border-radius: 10px; color: #92400e; display: flex; align-items: flex-start; gap: 10px; font-size: 13px;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size: 18px; color: #d97706; margin-top: 2px;"></i>
        <div>
            <strong>Peringatan Interface Akuntansi:</strong> Variabel <code>var_ar</code> belum di-setting atau belum memiliki akun COA aktif di Interface Akuntansi. Penerimaan tidak dapat diposting sebelum diatur di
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

    <form method="POST" action="{{ route('sales.payments.update', $payment) }}" @submit="validateForm($event)">
        @csrf
        @method('PUT')

        <div class="grid grid-3" style="margin-bottom:20px;">
            <div class="card" style="grid-column:span 2;">
                <div class="card-header"><h3>Form Edit Pembayaran Piutang</h3></div>
                <div class="card-body">
                    <div class="form-row form-row-2" style="margin-bottom:14px;">
                        <div class="form-group">
                            <label class="form-label">No. Pembayaran</label>
                            <input type="text" class="form-control" value="{{ $payment->payment_number ?? $payment->voucher_number }}" readonly style="background:var(--bg-muted, #f1f5f9); color:var(--text-primary); font-weight:700;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tanggal Diterima <span style="color:var(--danger);">*</span></label>
                            <input type="date" name="payment_date" value="{{ old('payment_date', $payment->payment_date ? $payment->payment_date->format('Y-m-d') : date('Y-m-d')) }}" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Invoice Penjualan Terkait</label>
                        <div style="padding:10px 14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <span style="font-weight:700; color:var(--primary);">{{ $invoice->invoice_number }}</span>
                                <span style="color:var(--text-secondary); font-size:13px; margin-left:6px;">— {{ $invoice->salesOrder->customer->name ?? '-' }}</span>
                            </div>
                            @can('sales.invoices.view')
                            <a href="{{ route('sales.invoices.show', $invoice) }}" target="_blank" class="btn btn-secondary btn-sm" style="font-size:11px; padding:2px 8px;">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat Invoice
                            </a>
                            @endcan
                        </div>
                    </div>

                    <div class="form-group">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.375rem;">
                            <label class="form-label" style="margin-bottom:0; width:auto;">Nominal Diterima (Rp) <span style="color:var(--danger);">*</span></label>
                            <button type="button" class="btn btn-secondary btn-sm" @click="payFull()" style="font-size:10px; padding:1px 6px; height:20px; line-height:1;" title="Isi otomatis sisa piutang maksimal">
                                <i class="fa-solid fa-bolt"></i> Sisa Lunas
                            </button>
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
                                <i class="fa-solid fa-circle-exclamation"></i> Melebihi batas maksimal piutang!
                            </div>
                        </template>
                        <template x-if="amount !== null && amount !== '' && amount <= 0">
                            <div style="color:var(--danger); font-size:11px; font-weight:600; margin-top:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> Nominal harus > 0!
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
                        <input type="text" name="reference_number" value="{{ old('reference_number', $payment->reference_number) }}" class="form-control" placeholder="cth: TRF-BCA-123456">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" class="form-control" rows="1" placeholder="Catatan penerimaan pembayaran...">{{ old('notes', $payment->notes) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Ringkasan Tagihan & Sisa Card --}}
            <div class="card">
                <div class="card-header"><h3>Status Tagihan & Sisa</h3></div>
                <div class="card-body">
                    <div style="display:flex; flex-direction:column; gap:12px; font-size:14px;">
                        <div>
                            <div style="font-size:12px; color:var(--text-secondary);">Customer</div>
                            <div style="font-weight:600;">{{ $invoice->salesOrder->customer->name ?? '-' }}</div>
                        </div>
                        <div>
                            <div style="font-size:12px; color:var(--text-secondary);">Jatuh Tempo</div>
                            <div style="font-weight:600;">{{ $invoice->due_date ? $invoice->due_date->format('d F Y') : '-' }}</div>
                        </div>
                        <hr style="border:none; border-top:1px solid var(--border);">
                        <div style="display:flex; justify-content:space-between;">
                            <span style="color:var(--text-secondary);">Total Tagihan Efektif</span>
                            <span style="font-weight:600;">Rp {{ number_format($invoice->effective_total_amount, 0, ',', '.') }}</span>
                        </div>
                        @if($invoice->total_reversed_amount > 0)
                            <div style="display:flex; justify-content:space-between; color:var(--danger);">
                                <span>Pengurang Retur</span>
                                <span style="font-weight:600;">- Rp {{ number_format($invoice->total_reversed_amount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if($otherPaid > 0)
                            <div style="display:flex; justify-content:space-between; color:var(--success);">
                                <span>Pembayaran Lain Lalu</span>
                                <span style="font-weight:600;">Rp {{ number_format($otherPaid, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div style="display:flex; justify-content:space-between; color:var(--danger); font-size:14.5px; font-weight:700;">
                            <span>Maksimal Sisa Piutang</span>
                            <span>Rp {{ number_format($maxAllowed, 0, ',', '.') }}</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; color:var(--primary); font-size:14.5px; font-weight:600;">
                            <span>Nominal Pembayaran Ini</span>
                            <span x-text="amount > 0 ? 'Rp ' + formatNum(amount) : 'Rp 0'"></span>
                        </div>
                        <hr style="border:none; border-top:1px dashed var(--border);">
                        
                        {{-- Simulasi Sisa Piutang --}}
                        <div style="display:flex; justify-content:space-between; font-size:14px;">
                            <span style="font-weight:600;">Sisa Piutang Akhir</span>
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
                                    <i class="fa-solid fa-clock-rotate-left"></i> Status Tagihan: Cicilan
                                </span>
                            </template>
                            <template x-if="amount >= maxAmount && amount > 0">
                                <span class="badge badge-done" style="font-size:12px; padding:6px 12px; display:inline-block;">
                                    <i class="fa-solid fa-circle-check"></i> Status Tagihan: Lunas Penuh
                                </span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:20px;">
            @can('sales.payments.view')
            <a href="{{ route('sales.payments.index') }}" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
            @endcan
            <div>
                <button type="submit" class="btn btn-primary" style="padding: 9px 20px; font-weight: 600;">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const maxAmountVal = {{ (float) $maxAllowed }};
const initialAmount = {{ (float) old('amount', $payment->amount) }};

function paymentEditForm() {
    return {
        amount: initialAmount,
        maxAmount: maxAmountVal,
        paymentType: "{{ old('payment_type', $payment->payment_type ?? ($payment->method === 'cash' ? 'kas' : 'bank')) }}",
        method: "{{ old('method', $payment->method) }}",
        selectedCoaId: "{{ old('chart_of_account_id', $payment->chart_of_account_id ?? '') }}",
        kasAccounts: @json($kasAccounts),
        bankAccounts: @json($bankAccounts),

        get availableAccounts() {
            if (this.paymentType === 'kas') return this.kasAccounts;
            if (this.paymentType === 'bank') return this.bankAccounts;
            return [];
        },

        init() {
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

        payFull() {
            this.amount = this.maxAmount;
        },

        get simulatedRemaining() {
            const pay = Math.max(0, Number(this.amount) || 0);
            return Math.max(0, this.maxAmount - pay);
        },

        validateForm(e) {
            if (!this.amount || this.amount <= 0) {
                alert('Ketik nominal pembayaran yang valid (> 0).');
                e.preventDefault();
                return false;
            }
            if (this.amount > this.maxAmount) {
                alert('Nominal pembayaran melebihi batas sisa piutang (Maks: Rp ' + this.formatNum(this.maxAmount) + ').');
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
</script>
@endpush
