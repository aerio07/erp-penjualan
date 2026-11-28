@extends('layouts.app')
@section('title', 'Buat Asset Confirmation')
@section('page-title', 'Buat Asset Confirmation')

@section('content')
@php
    $invoiceItemOptions = $availableInvoiceItems->map(function ($invItem) {
        $inv = $invItem->purchaseInvoice;
        $ast = $invItem->fixedAsset;
        $sup = $inv?->purchaseOrder?->supplier?->name ?? '-';
        return [
            'value' => (string) $invItem->id,
            'label' => $inv->invoice_number . ' · ' . ($ast?->asset_code ?? '') . ' - ' . ($ast?->name ?? '') . ' (' . $sup . ') · Rp ' . number_format((float) $invItem->subtotal, 0, ',', '.'),
        ];
    })->values()->all();

    $assetOptions = $fixedAssets->map(fn ($ast) => [
        'value' => (string) $ast->id,
        'label' => '[' . $ast->asset_code . '] ' . $ast->name . ' (' . ($ast->category?->name ?? '-') . ')',
    ])->values()->all();
@endphp
<div class="animate-in" x-data="assetConfirmationForm()">
    <x-page-header
        title="Buat Asset Confirmation"
        subtitle="Konfirmasi perolehan Fixed Asset dari Faktur Pembelian yang sudah diposting atau input manual"
        :back-url="route('accounting.asset-confirmations.index')"
    />

    @if($errors->any())
    <div class="alert alert-danger" style="margin-bottom:20px;">
        <strong><i class="fa-solid fa-triangle-exclamation"></i> Terdapat kesalahan input:</strong>
        <ul style="margin:8px 0 0 16px; padding:0;">
            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
    @endif

    @can('accounting.asset-confirmations.create')
    <form x-ref="acForm" method="POST" action="{{ route('accounting.asset-confirmations.store') }}" @submit="validateForm($event)" novalidate>
        @csrf

        <div class="card">
            <div class="card-header">
                <h3>Informasi Perolehan Asset</h3>
            </div>
            <div class="card-body">
                <div class="form-row form-row-2" style="gap: 16px 24px;">
                    <div class="form-group">
                        <label class="form-label">Referensi Item Faktur Pembelian <span style="font-size:11px; color:var(--text-secondary); font-weight:400;">(Opsional)</span></label>
                        <x-searchable-select
                            name="purchase_invoice_item_id"
                            :options="$invoiceItemOptions"
                            :value="old('purchase_invoice_item_id', $selectedInvoiceItemId)"
                            placeholder="-- Pilih dari Faktur Pembelian (atau isi manual) --"
                            search-placeholder="Cari nomor faktur atau nama asset..."
                            on-select="val => onInvoiceItemChange(val)"
                        />
                        <div style="font-size:11.5px; color:var(--text-secondary); margin-top:4px;">
                            Menampilkan item asset dari Faktur Pembelian berstatus Posted/Partial/Paid yang belum dikonfirmasi.
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Master Asset <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="fixed_asset_id" x-model="fixedAssetId" @change="onAssetChange()" :disabled="Boolean(selectedInvoiceItemId)" class="form-control" style="height:42px; {{ $errors->has('fixed_asset_id') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}" :style="clientErrors.fixed_asset_id ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : ''">
                            <option value="">-- Pilih Master Asset --</option>
                            @foreach($fixedAssets as $ast)
                                <option value="{{ $ast->id }}">
                                    [{{ $ast->asset_code }}] {{ $ast->name }} ({{ $ast->category?->name ?? '-' }})
                                </option>
                            @endforeach
                        </select>
                        <template x-if="selectedInvoiceItemId">
                            <input type="hidden" name="fixed_asset_id" :value="fixedAssetId">
                        </template>
                        @error('fixed_asset_id')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                        <template x-if="clientErrors.fixed_asset_id">
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> <span x-text="clientErrors.fixed_asset_id"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="form-row form-row-3" style="gap: 16px 24px; margin-top: 8px;">
                    <div class="form-group">
                        <label class="form-label">Tanggal Perolehan / Konfirmasi <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="date" name="confirmation_date" x-model="confirmationDate" @input="clearError('confirmation_date')" class="form-control" style="height:42px; {{ $errors->has('confirmation_date') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}" :style="clientErrors.confirmation_date ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : ''">
                        @error('confirmation_date')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px;"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}</div>
                        @enderror
                        <template x-if="clientErrors.confirmation_date">
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px;"><i class="fa-solid fa-circle-exclamation"></i> <span x-text="clientErrors.confirmation_date"></span></div>
                        </template>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Harga Perolehan (Rp) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" inputmode="numeric" :value="window.formatRupiah ? window.formatRupiah(acquisitionCost) : acquisitionCost" @input="acquisitionCost = window.unformatRupiah ? window.unformatRupiah($event.target.value) : (parseFloat($event.target.value) || 0); if(window.applyMaskWithCursor) window.applyMaskWithCursor($event.target); clearError('acquisition_cost');" @blur="if(window.formatRupiah) $event.target.value = window.formatRupiah(acquisitionCost)" class="form-control format-currency" style="height:42px; {{ $errors->has('acquisition_cost') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}" :style="clientErrors.acquisition_cost ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : ''">
                        <input type="hidden" name="acquisition_cost" :value="acquisitionCost">
                        @error('acquisition_cost')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px;"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}</div>
                        @enderror
                        <template x-if="clientErrors.acquisition_cost">
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px;"><i class="fa-solid fa-circle-exclamation"></i> <span x-text="clientErrors.acquisition_cost"></span></div>
                        </template>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nilai Residu (Rp)</label>
                        <input type="text" inputmode="numeric" :value="window.formatRupiah ? window.formatRupiah(salvageValue) : salvageValue" @input="salvageValue = window.unformatRupiah ? window.unformatRupiah($event.target.value) : (parseFloat($event.target.value) || 0); if(window.applyMaskWithCursor) window.applyMaskWithCursor($event.target);" @blur="if(window.formatRupiah) $event.target.value = window.formatRupiah(salvageValue)" class="form-control format-currency" style="height:42px;">
                        <input type="hidden" name="salvage_value" :value="salvageValue">
                    </div>
                </div>

                <div class="form-row form-row-2" style="gap: 16px 24px; margin-top: 8px;">
                    <div class="form-group">
                        <label class="form-label">Masa Manfaat (Bulan) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="number" name="useful_life_months" x-model.number="usefulLifeMonths" min="0" @input="clearError('useful_life_months')" class="form-control" style="height:42px; {{ $errors->has('useful_life_months') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}" :style="clientErrors.useful_life_months ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : ''">
                        @error('useful_life_months')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px;"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}</div>
                        @enderror
                        <template x-if="clientErrors.useful_life_months">
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px;"><i class="fa-solid fa-circle-exclamation"></i> <span x-text="clientErrors.useful_life_months"></span></div>
                        </template>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Metode Penyusutan <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="depreciation_method" x-model="depreciationMethod" class="form-control" style="height:42px;">
                            <option value="straight_line">Garis Lurus (Straight Line)</option>
                            <option value="declining_balance">Saldo Menurun (Declining Balance)</option>
                            <option value="none">Tidak Disusutkan</option>
                        </select>
                    </div>
                </div>

                <div class="form-row form-row-2" style="gap: 16px 24px; margin-top: 8px;">
                    <div class="form-group">
                        <label class="form-label">Lokasi Penempatan</label>
                        <input type="text" name="location" value="{{ old('location') }}" class="form-control" style="height:42px;" placeholder="Contoh: Kantor Pusat Lt. 2 / Ruang Server">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nomor Seri (Serial Number)</label>
                        <input type="text" name="serial_number" value="{{ old('serial_number') }}" class="form-control" style="height:42px;" placeholder="Contoh: SN-2026-00918">
                    </div>
                </div>

                <div class="form-group" style="margin-top: 8px;">
                    <label class="form-label">Catatan</label>
                    <textarea name="notes" rows="3" class="form-control" placeholder="Catatan tambahan konfirmasi asset...">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 mt-4">
            <a href="{{ route('accounting.asset-confirmations.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-save"></i> Simpan Draft
            </button>
        </div>
    </form>
    @endcan
</div>

<script>
const invoiceItemsData = @json($availableInvoiceItems->keyBy('id'));
const fixedAssetsData = @json($fixedAssets->keyBy('id'));

function assetConfirmationForm() {
    return {
        selectedInvoiceItemId: @json((string) old('purchase_invoice_item_id', $selectedInvoiceItemId)),
        fixedAssetId: @json((string) old('fixed_asset_id', '')),
        confirmationDate: @json(old('confirmation_date', date('Y-m-d'))),
        acquisitionCost: {{ (float) old('acquisition_cost', 0) }},
        salvageValue: {{ (float) old('salvage_value', 0) }},
        usefulLifeMonths: {{ (int) old('useful_life_months', 60) }},
        depreciationMethod: @json(old('depreciation_method', 'straight_line')),
        clientErrors: {},

        init() {
            if (this.selectedInvoiceItemId && !@json(old('fixed_asset_id') ? true : false)) {
                this.onInvoiceItemChange(this.selectedInvoiceItemId);
            }
        },

        clearError(key) {
            if (this.clientErrors[key]) {
                const copy = { ...this.clientErrors };
                delete copy[key];
                this.clientErrors = copy;
            }
        },

        onInvoiceItemChange(val) {
            this.selectedInvoiceItemId = val ? String(val) : '';
            const item = invoiceItemsData[this.selectedInvoiceItemId];
            if (!item) return;
            this.fixedAssetId = String(item.fixed_asset_id || '');
            this.clearError('fixed_asset_id');
            if (item.purchase_invoice && item.purchase_invoice.invoice_date) {
                this.confirmationDate = String(item.purchase_invoice.invoice_date).substring(0, 10);
                this.clearError('confirmation_date');
            }
            this.acquisitionCost = Math.round(parseFloat(item.subtotal || 0));
            this.clearError('acquisition_cost');
            if (item.fixed_asset && item.fixed_asset.category && item.fixed_asset.category.useful_life_months) {
                this.usefulLifeMonths = parseInt(item.fixed_asset.category.useful_life_months, 10) || 60;
            }
        },

        onAssetChange() {
            this.clearError('fixed_asset_id');
            const ast = fixedAssetsData[this.fixedAssetId];
            if (ast && ast.category && ast.category.useful_life_months) {
                this.usefulLifeMonths = parseInt(ast.category.useful_life_months, 10) || 60;
            }
        },

        validateForm(e) {
            const errors = {};
            if (!this.fixedAssetId) {
                errors.fixed_asset_id = 'Master Asset wajib dipilih.';
            }
            if (!this.confirmationDate) {
                errors.confirmation_date = 'Tanggal perolehan wajib diisi.';
            }
            if (this.acquisitionCost === '' || this.acquisitionCost === null || Number(this.acquisitionCost) < 0) {
                errors.acquisition_cost = 'Harga perolehan tidak boleh negatif.';
            }
            if (this.usefulLifeMonths === '' || this.usefulLifeMonths === null || Number(this.usefulLifeMonths) < 0) {
                errors.useful_life_months = 'Masa manfaat tidak valid.';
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
@endsection
