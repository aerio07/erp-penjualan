@extends('layouts.app')
@section('title', 'Buat Asset Disposal')
@section('page-title', 'Buat Asset Disposal')

@section('content')
@php
    $assetOptions = $assets->map(fn ($a) => [
        'value' => (string) $a->id,
        'label' => '[' . $a->asset_code . '] ' . $a->name . ' (' . ($a->category?->name ?? '-') . ') · Nilai Buku: Rp ' . number_format((float) $a->current_book_value, 0, ',', '.'),
    ])->values()->all();
@endphp
<div class="animate-in" x-data="assetDisposalForm()">
    <x-page-header
        title="Buat Asset Disposal"
        subtitle="Penghapusan / afkir atau penjualan aset tetap dan penghentian jadwal penyusutan"
        :back-url="route('accounting.asset-disposals.index')"
    />

    @if($errors->any())
    <div class="alert alert-danger" style="margin-bottom:20px;">
        <strong><i class="fa-solid fa-triangle-exclamation"></i> Terdapat kesalahan input:</strong>
        <ul style="margin:8px 0 0 16px; padding:0;">
            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
    @endif

    @can('accounting.asset-disposals.create')
    <form method="POST" action="{{ route('accounting.asset-disposals.store') }}" @submit="validateForm($event)" novalidate>
        @csrf

        <div class="card">
            <div class="card-header">
                <h3>Informasi Asset Disposal</h3>
            </div>
            <div class="card-body">
                <div class="form-row form-row-2" style="gap: 16px 24px;">
                    <div class="form-group">
                        <label class="form-label">Master Asset <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <x-searchable-select
                            name="fixed_asset_id"
                            :options="$assetOptions"
                            :value="old('fixed_asset_id', '')"
                            placeholder="-- Pilih Master Asset yang Sudah Dikonfirmasi --"
                            search-placeholder="Cari kode atau nama asset..."
                            on-select="val => onAssetChange(val)"
                        />
                        @error('fixed_asset_id')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px;"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}</div>
                        @enderror
                        <template x-if="clientErrors.fixed_asset_id">
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px;"><i class="fa-solid fa-circle-exclamation"></i> <span x-text="clientErrors.fixed_asset_id"></span></div>
                        </template>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tanggal Disposal <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="date" name="disposal_date" x-model="disposalDate" @input="clearError('disposal_date')" class="form-control" style="height:42px; {{ $errors->has('disposal_date') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                        @error('disposal_date')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px;"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-row form-row-2" style="gap: 16px 24px; margin-top: 16px;">
                    <div class="form-group">
                        <label class="form-label">Tipe Disposal <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="disposal_type" x-model="disposalType" @change="onTypeChange()" class="form-control" style="height:42px;">
                            <option value="disposed">Rusak</option>
                            <option value="sold">Dijual</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Akun CoA Disposal <span x-show="Math.abs(gainLoss) > 0.01" style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="gain_loss_account_id" x-model="gainLossAccountId" class="form-control" style="height:42px;">
                            <option value="">-- Pilih Akun CoA Disposal --</option>
                            @foreach($gainLossAccounts as $acc)
                                <option value="{{ $acc->id }}">[{{ $acc->code }}] {{ $acc->name }}</option>
                            @endforeach
                        </select>
                        @error('gain_loss_account_id')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px;"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}</div>
                        @enderror
                    </div>

                    <template x-if="disposalType === 'sold'">
                        <div class="form-group">
                            <div style="display:grid; grid-template-columns: 1.4fr 0.8fr 1.3fr; gap:10px;">
                                <div>
                                    <label class="form-label">Nilai Jual / DPP (Rp) <span style="color:#ef4444; font-weight:700;">*</span></label>
                                    <input type="text" inputmode="numeric" :value="window.formatRupiah ? window.formatRupiah(disposalAmount) : disposalAmount" @input="disposalAmount = window.unformatRupiah ? window.unformatRupiah($event.target.value) : (parseFloat($event.target.value) || 0); if(window.applyMaskWithCursor) window.applyMaskWithCursor($event.target); autoSelectGainLoss();" @blur="if(window.formatRupiah) $event.target.value = window.formatRupiah(disposalAmount)" class="form-control format-currency" style="height:42px;">
                                    <input type="hidden" name="disposal_amount" :value="disposalAmount">
                                </div>
                                <div>
                                    <label class="form-label">PPN (%)</label>
                                    <input type="number" name="tax_rate" x-model.number="taxRate" min="0" max="100" step="0.01" class="form-control" style="height:42px;">
                                </div>
                                <div>
                                    <label class="form-label">Total Setelah PPN</label>
                                    <input type="text" class="form-control" :value="'Rp ' + formatMoney(totalAfterTax)" readonly disabled style="background:#f1f5f9; font-weight:700; color:var(--primary); cursor:not-allowed; height:42px;">
                                </div>
                            </div>
                        </div>
                    </template>

                    <template x-if="disposalType === 'sold'">
                        <div class="form-group">
                            <label class="form-label">Akun Penerimaan <span x-show="Number(totalAfterTax) > 0" style="color:#ef4444; font-weight:700;">*</span></label>
                            <select name="payment_account_id" x-model="paymentAccountId" class="form-control" style="height:42px;">
                                <option value="">-- Pilih Akun Penerimaan --</option>
                                @foreach($paymentAccounts as $acc)
                                    <option value="{{ $acc->id }}">[{{ $acc->code }}] {{ $acc->name }}</option>
                                @endforeach
                            </select>
                            @error('payment_account_id')
                                <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px;"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}</div>
                            @enderror
                        </div>
                    </template>
                </div>

                <div class="form-row form-row-2" style="gap: 16px 24px; margin-top: 16px;">
                    <div class="form-group">
                        <label class="form-label">Alasan Disposal</label>
                        <input type="text" name="reason" value="{{ old('reason') }}" class="form-control" style="height:42px;" placeholder="Contoh: Rusak total / Dijual ke pihak ketiga">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="Catatan tambahan...">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 mt-4">
            <a href="{{ route('accounting.asset-disposals.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-save"></i> Simpan Draft
            </button>
        </div>
    </form>
    @endcan
</div>

<script>
const eligibleAssetsData = @json($assets->keyBy('id'));
const gainLossAccountsData = @json($gainLossAccounts->values());

function assetDisposalForm() {
    return {
        fixedAssetId: @json((string) old('fixed_asset_id', '')),
        disposalDate: @json(old('disposal_date', date('Y-m-d'))),
        disposalType: @json(old('disposal_type', 'disposed')),
        disposalAmount: {{ (float) old('disposal_amount', 0) }},
        taxRate: {{ (float) old('tax_rate', 0) }},
        paymentAccountId: @json((string) old('payment_account_id', '')),
        gainLossAccountId: @json((string) old('gain_loss_account_id', '')),
        acquisitionCost: 0,
        accumulatedDep: 0,
        bookValue: 0,
        clientErrors: {},

        init() {
            if (this.fixedAssetId) {
                this.onAssetChange(this.fixedAssetId);
            }
        },

        get gainLoss() {
            const amt = this.disposalType === 'sold' ? (Number(this.disposalAmount) || 0) : 0;
            return Math.round((amt - this.bookValue) * 100) / 100;
        },

        get totalAfterTax() {
            if (this.disposalType !== 'sold') return 0;
            const dpp = Number(this.disposalAmount) || 0;
            const ppn = Math.round(dpp * ((Number(this.taxRate) || 0) / 100) * 100) / 100;
            return Math.round((dpp + ppn) * 100) / 100;
        },

        clearError(key) {
            if (this.clientErrors[key]) {
                const copy = { ...this.clientErrors };
                delete copy[key];
                this.clientErrors = copy;
            }
        },

        formatMoney(v) {
            return Math.round(v || 0).toLocaleString('id-ID');
        },

        onAssetChange(val) {
            this.fixedAssetId = val ? String(val) : '';
            this.clearError('fixed_asset_id');
            const ast = eligibleAssetsData[this.fixedAssetId];
            if (ast) {
                this.acquisitionCost = parseFloat(ast.purchase_cost || 0);
                this.accumulatedDep = parseFloat(ast.accumulated_depreciation_posted || 0);
                this.bookValue = parseFloat(ast.current_book_value || 0);
                this.autoSelectGainLoss();
            } else {
                this.acquisitionCost = 0;
                this.accumulatedDep = 0;
                this.bookValue = 0;
            }
        },

        onTypeChange() {
            if (this.disposalType === 'disposed') {
                this.disposalAmount = 0;
                this.taxRate = 0;
                this.paymentAccountId = '';
            }
            this.autoSelectGainLoss();
        },

        autoSelectGainLoss() {
            if (this.gainLossAccountId) return;
            const gl = this.gainLoss;
            if (gl > 0.01) {
                const rev = gainLossAccountsData.find(a => a.code === '4-9100') || gainLossAccountsData.find(a => a.type === 'revenue');
                if (rev) this.gainLossAccountId = String(rev.id);
            } else if (gl < -0.01) {
                const exp = gainLossAccountsData.find(a => a.code === '5-9900') || gainLossAccountsData.find(a => a.type === 'expense');
                if (exp) this.gainLossAccountId = String(exp.id);
            }
        },

        validateForm(e) {
            const errors = {};
            if (!this.fixedAssetId) {
                errors.fixed_asset_id = 'Master Asset wajib dipilih.';
            }
            if (!this.disposalDate) {
                errors.disposal_date = 'Tanggal disposal wajib diisi.';
            }
            this.clientErrors = errors;
            if (Object.keys(errors).length > 0) {
                e.preventDefault();
                return false;
            }
            return true;
        },
    };
}
</script>

@if(count($missingInterfaces ?? []) > 0)
<script>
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
            window.location.href = "{{ route('accounting.asset-disposals.index') }}";
        });
    } else {
        alert('Variabel Interface Akuntansi belum di-setting: ' + missingList);
        window.location.href = "{{ route('accounting.asset-disposals.index') }}";
    }
});
</script>
@endif
@endsection
