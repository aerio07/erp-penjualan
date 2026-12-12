@extends('layouts.app')
@section('title', 'Buat Purchase Order')
@section('page-title', 'Buat Purchase Order')

@php
    $prOptions = $purchaseRequests->map(function($pr) {
        return [
            'id' => (string) $pr->id,
            'name' => $pr->pr_number . ' — Divisi ' . ($pr->division ?? 'Umum') . ' (' . $pr->items->count() . ' Item)',
            'subtext' => $pr->pr_number . ' · Divisi ' . ($pr->division ?? 'Umum'),
        ];
    });
@endphp

@section('content')
<div class="animate-in" x-data="poForm()">
    <x-page-header 
        title="Buat Purchase Order" 
        subtitle="Isi form di bawah untuk membuat PO baru"
        :back-url="route('purchase.orders.index')"
    />

    <form method="POST" action="{{ route('purchase.orders.store') }}" id="poForm" x-ref="poForm" novalidate @submit="validateForm($event)" @change="if($event.target.name) clearError($event.target.name)" @input="if($event.target.name) clearError($event.target.name)" @keydown.enter="if ($event.target.tagName !== 'TEXTAREA') $event.preventDefault()">
        @csrf

        <div class="grid grid-3" style="margin-bottom:20px;">
            {{-- Header Info --}}
            <div class="card" style="grid-column: span 2;">
                <div class="card-header"><h3>Informasi PO</h3></div>
                <div class="card-body">
                    <div class="form-row form-row-2">
                        <div class="form-group">
                            <label class="form-label">Purchase Request <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <x-searchable-select 
                                name="purchase_request_id" 
                                :options="$prOptions" 
                                :value="old('purchase_request_id', $prefilledPrId ?? '')" 
                                placeholder="-- Pilih Purchase Request --" 
                                search-placeholder="Cari nomor PR atau divisi..." 
                                on-select="window.onPrChange"
                            />
                            @error('purchase_request_id')<div class="invalid-feedback" style="display:block;">{{ $message }}</div>@enderror
                            <template x-if="clientErrors.purchase_request_id">
                                <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span x-text="clientErrors.purchase_request_id"></span>
                                </div>
                            </template>
                        </div>

                        <div class="form-group" @click="clearError('supplier_id')">
                            <label class="form-label">Supplier <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <x-searchable-select 
                                name="supplier_id" 
                                :options="$suppliers" 
                                :value="old('supplier_id')" 
                                placeholder="-- Pilih Supplier --" 
                                search-placeholder="Cari nama atau kode supplier..." 
                            />
                            @error('supplier_id')<div class="invalid-feedback" style="display:block;">{{ $message }}</div>@enderror
                            <template x-if="clientErrors.supplier_id">
                                <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span x-text="clientErrors.supplier_id"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="form-row form-row-3" style="margin-top:12px;">
                        <div class="form-group">
                            <label class="form-label">Tanggal PO <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <input type="date" name="order_date" value="{{ old('order_date', date('Y-m-d')) }}" @input="clearError('order_date'); clearError('expected_date')" class="form-control {{ $errors->has('order_date') ? 'is-invalid' : '' }}" :class="{ 'is-invalid': clientErrors.order_date }">
                            @error('order_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <template x-if="clientErrors.order_date">
                                <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span x-text="clientErrors.order_date"></span>
                                </div>
                            </template>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Expected Delivery <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <input type="date" name="expected_date" value="{{ old('expected_date') }}" @input="clearError('expected_date')" class="form-control {{ $errors->has('expected_date') ? 'is-invalid' : '' }}" :class="{ 'is-invalid': clientErrors.expected_date }">
                            @error('expected_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <template x-if="clientErrors.expected_date">
                                <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span x-text="clientErrors.expected_date"></span>
                                </div>
                            </template>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tarif PPN (%)</label>
                            <input type="number" name="tax_rate" value="{{ old('tax_rate', 11) }}" x-model.number="taxRate" class="form-control" step="0.01" min="0" max="100">
                        </div>
                    </div>

                    <div class="form-group" style="margin-top:12px;">
                        <label class="form-label">Catatan Tambahan</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Instruksi khusus, syarat penyerahan barang, atau no. referensi...">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Summary & Diskon --}}
            <div class="card">
                <div class="card-header">
                    <h3>Ringkasan & Total</h3>
                </div>
                <div class="card-body">
                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <div style="display:flex; justify-content:space-between; font-size:14px;">
                            <span style="color:var(--text-secondary);">Subtotal Item (Sebelum Diskon)</span>
                            <span style="font-weight:600;" x-text="'Rp ' + formatNum(grossSubtotal)"></span>
                        </div>
                        <template x-if="totalItemDiscount > 0">
                            <div style="display:flex; justify-content:space-between; font-size:13px; color:var(--danger);">
                                <span>Total Diskon Item</span>
                                <span style="font-weight:600;" x-text="'- Rp ' + formatNum(totalItemDiscount)"></span>
                            </div>
                        </template>
                        <div>
                            <label class="form-label">Diskon Header</label>
                            <div style="display:grid; grid-template-columns: 96px 1fr; gap:8px;">
                                <div style="position:relative;">
                                    <input type="number"
                                           name="discount_percent"
                                           x-model.number="discountHeaderPercent"
                                           @input="onDiscountPercentInput()"
                                           @focus="$event.target.select()"
                                           :class="{'is-invalid': isDiscountPercentInvalid}"
                                           class="form-control"
                                           style="padding-right:26px;"
                                           min="0"
                                           max="100"
                                           step="0.01"
                                           placeholder="0">
                                    <span style="position:absolute; right:10px; top:50%; transform:translateY(-50%); font-size:12px; color:var(--text-secondary); pointer-events:none; font-weight:600;">%</span>
                                </div>
                                <div style="position:relative;">
                                    <span style="position:absolute; left:10px; top:50%; transform:translateY(-50%); font-size:12px; color:var(--text-secondary); pointer-events:none; font-weight:600;">Rp</span>
                                    <input type="text"
                                           inputmode="numeric"
                                           name="discount_amount"
                                           x-currency="discountHeader"
                                           @input="onDiscountAmountInput()"
                                           :class="{'is-invalid': isDiscountInvalid && !isDiscountPercentInvalid}"
                                           class="form-control format-currency"
                                           style="padding-left:32px;"
                                           placeholder="0">
                                </div>
                            </div>
                            <div style="font-size:11px; color:var(--text-secondary); margin-top:4px;" x-show="!isDiscountInvalid">
                                <template x-if="discountMode === 'percent' && (Number(discountHeaderPercent) || 0) > 0">
                                    <span>Mode persen aktif: <strong x-text="discountHeaderPercent + '%'"></strong> dari subtotal (Rp <span x-text="formatNum(effectiveHeaderDiscount)"></span>)</span>
                                </template>
                                <template x-if="discountMode !== 'percent' || (Number(discountHeaderPercent) || 0) <= 0">
                                    <span>Isi persen (%) atau nominal (Rp) secara langsung.</span>
                                </template>
                            </div>
                            <template x-if="isDiscountPercentInvalid">
                                <div style="font-size:11px; color:var(--danger); margin-top:4px; font-weight:600;">
                                    <i class="fa-solid fa-triangle-exclamation"></i> Diskon persen harus antara 0% sampai 100%.
                                </div>
                            </template>
                            <template x-if="!isDiscountPercentInvalid && isDiscountInvalid">
                                <div style="font-size:11px; color:var(--danger); margin-top:4px; font-weight:600;">
                                    <i class="fa-solid fa-triangle-exclamation"></i> Diskon melebihi subtotal (Maks: Rp <span x-text="formatNum(netSubtotal)"></span>)
                                </div>
                            </template>
                            @error('discount_percent')
                                <div class="invalid-feedback" style="display:block;">{{ $message }}</div>
                            @enderror
                            @error('discount_amount')
                                <div class="invalid-feedback" style="display:block;">{{ $message }}</div>
                            @enderror
                        </div>
                        <div style="display:flex; justify-content:space-between; font-size:14px;">
                            <span style="color:var(--text-secondary);">Setelah Diskon</span>
                            <span x-text="'Rp ' + formatNum(taxableAmount)"></span>
                        </div>
                        <div style="display:flex; justify-content:space-between; font-size:14px;">
                            <span style="color:var(--text-secondary);">PPN (<span x-text="taxRate"></span>%)</span>
                            <span x-text="'Rp ' + formatNum(taxAmount)"></span>
                        </div>
                        <hr style="border:none; border-top:1px solid var(--border);">
                        <div style="display:flex; justify-content:space-between; font-size:16px; font-weight:700;">
                            <span>Total</span>
                            <span style="color:var(--primary);" x-text="'Rp ' + formatNum(total)"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Item Table --}}
        <div class="card" style="margin-bottom:20px; overflow: visible;">
            <div class="card-header">
                <h3>Item Purchase Order</h3>
            </div>
            <div class="table-responsive" style="width: 100%;">
                <table class="erp-table" style="min-width: 850px;">
                    <thead>
                        <tr>
                            <th style="min-width: 260px;">Produk / Asset <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="width:100px;">Qty <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="width:160px;">Harga Satuan <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="width:100px;">Diskon (%)</th>
                            <th style="width:150px; text-align:right;">Subtotal</th>
                            <th style="width:50px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="!selectedPrId">
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 40px 16px; color: var(--text-secondary);">
                                    <i class="fa-solid fa-file-lines" style="font-size: 28px; margin-bottom: 8px; display: block; opacity: 0.4;"></i>
                                    Pilih Purchase Request terlebih dahulu
                                </td>
                            </tr>
                        </template>
                        <template x-for="(row, idx) in rows" :key="idx">
                            <tr>
                                <td style="vertical-align: top !important;">
                                    <div style="position: relative; width: 100%;"
                                         x-data="{
                                             openProd: false,
                                             prodSearch: '',
                                             ddStyle: '',
                                             toggleDropdown() {
                                                 this.openProd = !this.openProd;
                                                 if (this.openProd) {
                                                     const rect = this.$refs.triggerBtn.getBoundingClientRect();
                                                     const spaceBelow = window.innerHeight - rect.bottom;
                                                     const openUp = spaceBelow < 270 && rect.top > spaceBelow;
                                                     const width = Math.max(rect.width, 320);
                                                     if (openUp) {
                                                         this.ddStyle = `position: fixed; bottom: ${window.innerHeight - rect.top + 4}px; left: ${rect.left}px; width: ${width}px; z-index: 9999;`;
                                                     } else {
                                                         this.ddStyle = `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${width}px; z-index: 9999;`;
                                                     }
                                                     this.$nextTick(() => this.$refs.prodSearchInput.focus());
                                                 }
                                             }
                                         }"
                                         @click.outside="openProd = false"
                                         @keydown.escape.window="openProd = false"
                                         @resize.window="openProd = false">
                                        <input type="hidden" :name="`items[${idx}][product_id]`" :value="row.product_id || ''">
                                        <input type="hidden" :name="`items[${idx}][fixed_asset_id]`" :value="row.fixed_asset_id || ''">
                                        
                                        <div 
                                            x-ref="triggerBtn"
                                            @click="toggleDropdown()"
                                            class="form-control searchable-select-trigger"
                                            :style="clientErrors['row_product_' + idx] ? 'border-color: #ef4444 !important;' : ''"
                                            style="display: flex !important; flex-wrap: nowrap !important; align-items: center !important; justify-content: space-between !important; cursor: pointer; min-height: 38px !important; height: 38px !important; max-height: 38px !important; background: #fff; padding: 0 0.75rem !important; border-radius: 0.5rem; box-sizing: border-box !important;"
                                        >
                                            <span x-text="isAssetPo ? (fixedAssets[row.fixed_asset_id] ? (fixedAssets[row.fixed_asset_id].name + ' (' + (fixedAssets[row.fixed_asset_id].asset_code || '') + ')') : '-- Pilih Asset --') : (products[row.product_id] ? (products[row.product_id].name + ' (' + products[row.product_id].sku + ')') : '-- Pilih Produk --')"
                                                  :class="!(row.product_id || row.fixed_asset_id) ? 'text-slate-400' : 'text-slate-900 font-semibold'"
                                                  style="white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important; padding-right: 6px; flex: 1 1 auto; min-width: 0;"
                                            ></span>
                                            <i class="fa-solid fa-chevron-down text-slate-400" :style="openProd ? 'transform: rotate(180deg);' : ''" style="font-size: 11px; transition: transform 0.2s; flex-shrink: 0; margin-left: auto;"></i>
                                        </div>

                                        <template x-if="clientErrors['row_product_' + idx]">
                                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:5px 8px; font-size:11.5px; margin-top:4px; display:flex; align-items:center; gap:5px;">
                                                <i class="fa-solid fa-circle-exclamation"></i>
                                                <span x-text="clientErrors['row_product_' + idx]"></span>
                                            </div>
                                        </template>

                                        {{-- Dropdown Menu --}}
                                        <div 
                                            x-show="openProd" 
                                            x-transition:enter="transition ease-out duration-150"
                                            x-transition:enter-start="opacity-0 translate-y-1"
                                            x-transition:enter-end="opacity-100 translate-y-0"
                                            x-transition:leave="transition ease-in duration-100"
                                            x-transition:leave-start="opacity-100 translate-y-0"
                                            x-transition:leave-end="opacity-0 translate-y-1"
                                            :style="ddStyle + ' background: #fff; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); border: 1px solid #e2e8f0; max-height: 260px; display: flex; flex-direction: column; overflow: hidden;'"
                                            x-cloak
                                        >
                                            <div style="padding: 6px 8px; border-bottom: 1px solid #f1f5f9; background: #f8fafc; position: relative;">
                                                <div style="position: relative; display: flex; align-items: center;">
                                                    <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #64748b; font-size: 12px; pointer-events: none; z-index: 2;"></i>
                                                    <input 
                                                        type="text" 
                                                        x-ref="prodSearchInput"
                                                        x-model="prodSearch" 
                                                        placeholder="Cari nama atau SKU produk..." 
                                                        class="form-control searchable-select-search-input" 
                                                        style="width: 100% !important; padding-left: 30px !important; padding-right: 24px !important; font-size: 12px !important; height: 32px !important; border-radius: 6px !important;"
                                                        @click.stop
                                                    >
                                                    <template x-if="prodSearch">
                                                        <button 
                                                            type="button" 
                                                            @click="prodSearch = ''; $refs.prodSearchInput.focus()"
                                                            style="position: absolute; right: 6px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #94a3b8; cursor: pointer; padding: 2px 4px; font-size: 11px; z-index: 2;"
                                                        >
                                                            <i class="fa-solid fa-circle-xmark"></i>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                            <div style="overflow-y: auto; max-height: 200px;">
                                                <template x-for="p in availableItemsForPo.filter(item => !prodSearch || item.name.toLowerCase().includes(prodSearch.toLowerCase()) || (item.asset_code || item.sku || '').toLowerCase().includes(prodSearch.toLowerCase()))" :key="p.id">
                                                    <div 
                                                        @click="if (isAssetPo) { row.fixed_asset_id = p.id; row.product_id = ''; } else { row.product_id = p.id; row.fixed_asset_id = ''; } onItemChange(idx, p.id); openProd = false; prodSearch = '';"
                                                        :class="{ 'bg-blue-50 font-semibold text-blue-700': String(isAssetPo ? row.fixed_asset_id : row.product_id) === String(p.id) }"
                                                        style="padding: 8px 10px; cursor: pointer; font-size: 13px; border-bottom: 1px solid #f8fafc; display: flex; justify-content: space-between; align-items: center;"
                                                        @mouseenter="$el.style.backgroundColor='#f1f5f9'"
                                                        @mouseleave="$el.style.backgroundColor = (String(isAssetPo ? row.fixed_asset_id : row.product_id) === String(p.id)) ? '' : 'transparent'"
                                                    >
                                                        <span x-text="p.name + ' (' + (p.asset_code || p.sku || '') + ')'"></span>
                                                        <template x-if="selectedPrId && purchaseRequests[selectedPrId]">
                                                            <span class="badge" style="font-size: 10px; background: #e0e7ff; color: #3730a3;">Item PR</span>
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="vertical-align: top !important;">
                                    <input 
                                        type="number" 
                                        :name="`items[${idx}][qty_ordered]`" 
                                        x-model.number="row.qty" 
                                        class="form-control bg-slate-100 text-slate-700 cursor-not-allowed font-semibold" 
                                        style="height:38px;" 
                                        readonly
                                        tabindex="-1"
                                        min="1"
                                    >
                                </td>
                                <td style="vertical-align: top !important;">
                                    <input type="text" 
                                           inputmode="numeric" 
                                           :name="`items[${idx}][unit_price]`" 
                                           :value="window.formatRupiah ? window.formatRupiah(row.price) : row.price" 
                                           @input="row.price = window.unformatRupiah ? window.unformatRupiah($event.target.value) : (parseInt($event.target.value) || 0); if(window.applyMaskWithCursor) window.applyMaskWithCursor($event.target); clearError('row_price_' + idx); recalc();" 
                                           @focus="$event.target.select()" 
                                           @blur="if(window.formatRupiah) $event.target.value = window.formatRupiah(row.price)" 
                                           :class="[row.refPrice > 0 && row.price > row.refPrice ? 'input-price-warning' : '', clientErrors['row_price_' + idx] ? 'is-invalid' : '', 'form-control', 'format-currency']" 
                                           style="height:38px;" 
                                           placeholder="0">
                                    <template x-if="clientErrors['row_price_' + idx]">
                                        <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:4px 8px; font-size:11.5px; margin-top:4px; display:flex; align-items:center; gap:5px;">
                                            <i class="fa-solid fa-circle-exclamation"></i>
                                            <span x-text="clientErrors['row_price_' + idx]"></span>
                                        </div>
                                    </template>
                                    <template x-if="row.refPrice > 0 && row.price > row.refPrice">
                                        <div class="price-badge price-badge--warning">
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                            Harga melebihi patokan (Rp <span x-text="formatNum(row.refPrice)"></span>)
                                        </div>
                                    </template>
                                </td>
                                <td style="vertical-align: top !important;">
                                    <input type="number" :name="`items[${idx}][discount_percent]`" x-model.number="row.discount" @input="recalc()" class="form-control" style="height:38px;" min="0" max="100" step="0.1">
                                    <div style="font-size:11px; color:var(--danger); margin-top:3px; font-weight:500;" x-show="row.discount > 0" x-text="'-Rp ' + formatNum((row.qty || 0) * (row.price || 0) * ((row.discount || 0) / 100))"></div>
                                </td>
                                <td style="vertical-align: top !important; text-align:right; font-weight:600;">
                                    <div style="height: 38px; display: flex; align-items: center; justify-content: flex-end;">
                                        <span x-text="'Rp ' + formatNum(rowSubtotal(row))"></span>
                                    </div>
                                </td>
                                <td style="vertical-align: top !important; text-align:center;">
                                    <div style="height: 38px; display: flex; align-items: center; justify-content: center;">
                                        <template x-if="rows.length > 1">
                                            <button type="button" class="btn btn-danger btn-sm btn-icon" @click="removeRow(idx)" title="Hapus Item">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        @if(!empty($demandIds))
            @foreach((array)$demandIds as $dId)
                <input type="hidden" name="demand_ids[]" value="{{ $dId }}">
            @endforeach
        @endif

        <x-form-actions 
            :back-url="route('purchase.orders.index')" 
            submit-label="Simpan sebagai Draft" 
        />
    </form>
</div>
@endsection

@push('scripts')
<script>
const products = @json($products->keyBy('id'));
const fixedAssets = @json($fixedAssets->keyBy('id'));
const purchaseRequests = @json($purchaseRequests->keyBy('id'));

window.onPrChange = function(prId) {
    if (window.poApp) {
        window.poApp.onPrSelect(prId);
    }
};

function poForm() {
    const prefilledPr = '{{ $prefilledPrId ?? old('purchase_request_id', '') }}';
    let initialRows = [];

    if (prefilledPr && purchaseRequests[prefilledPr] && purchaseRequests[prefilledPr].items && purchaseRequests[prefilledPr].items.length > 0) {
        const isAsset = purchaseRequests[prefilledPr].type === 'asset';
        initialRows = purchaseRequests[prefilledPr].items.map(it => {
            if (isAsset) {
                const ast = fixedAssets[it.fixed_asset_id] || (it.fixed_asset || {});
                const pp = Math.round(parseFloat(ast.purchase_cost || 0));
                return {
                    product_id: '',
                    fixed_asset_id: it.fixed_asset_id,
                    qty: it.qty,
                    price: pp,
                    discount: 0,
                    refPrice: pp
                };
            }
            const prod = products[it.product_id] || (it.product || {});
            const pp = Math.round(parseFloat(prod.purchase_price || 0));
            return {
                product_id: it.product_id,
                fixed_asset_id: '',
                qty: it.qty,
                price: pp,
                discount: 0,
                refPrice: pp
            };
        });
    }

    const initialDiscountPercent = {{ (float) old('discount_percent', 0) }};
    const initialDiscountHeader = {{ (float) old('discount_amount', 0) }};

    return {
        rows: initialRows,
        taxRate: {{ (float) old('tax_rate', 11) }},
        discountHeaderPercent: initialDiscountPercent,
        discountHeader: initialDiscountHeader,
        discountMode: initialDiscountPercent > 0 ? 'percent' : 'amount',
        selectedPrId: prefilledPr,
        clientErrors: {},

        clearError(key) {
            if (this.clientErrors[key]) {
                const copy = { ...this.clientErrors };
                delete copy[key];
                this.clientErrors = copy;
            }
        },

        get isAssetPo() {
            return Boolean(this.selectedPrId && purchaseRequests[this.selectedPrId] && purchaseRequests[this.selectedPrId].type === 'asset');
        },

        get availableItemsForPo() {
            if (this.selectedPrId && purchaseRequests[this.selectedPrId] && purchaseRequests[this.selectedPrId].items && purchaseRequests[this.selectedPrId].items.length > 0) {
                if (this.isAssetPo) {
                    const prAssetIds = purchaseRequests[this.selectedPrId].items.map(it => String(it.fixed_asset_id));
                    return Object.values(fixedAssets).filter(a => prAssetIds.includes(String(a.id)));
                }
                const prProdIds = purchaseRequests[this.selectedPrId].items.map(it => String(it.product_id));
                return Object.values(products).filter(p => prProdIds.includes(String(p.id)));
            }
            return [];
        },

        get availableProductsForPo() {
            return this.availableItemsForPo;
        },

        init() {
            window.poApp = this;
            this.$watch('netSubtotal', () => {
                if (this.discountMode === 'percent') {
                    this.syncDiscountFromPercent();
                }
            });
            if (this.selectedPrId) {
                this.onPrSelect(this.selectedPrId);
            }
            if (this.discountMode === 'percent') {
                this.syncDiscountFromPercent();
            }
        },

        onPrSelect(prId) {
            this.selectedPrId = prId ? String(prId) : '';
            this.clearError('purchase_request_id');
            if (!this.selectedPrId) {
                this.rows = [];
                return;
            }
            const pr = purchaseRequests[this.selectedPrId];
            if (pr && pr.items && pr.items.length > 0) {
                const isAsset = pr.type === 'asset';
                this.rows = pr.items.map(it => {
                    if (isAsset) {
                        const ast = fixedAssets[it.fixed_asset_id] || (it.fixed_asset || {});
                        const pp = Math.round(parseFloat(ast.purchase_cost || 0));
                        return {
                            product_id: '',
                            fixed_asset_id: it.fixed_asset_id,
                            qty: it.qty,
                            price: pp,
                            discount: 0,
                            refPrice: pp
                        };
                    }
                    const prod = products[it.product_id] || (it.product || {});
                    const pp = Math.round(parseFloat(prod.purchase_price || 0));
                    return {
                        product_id: it.product_id,
                        fixed_asset_id: '',
                        qty: it.qty,
                        price: pp,
                        discount: 0,
                        refPrice: pp
                    };
                });
                if (pr.required_date) {
                    const expInput = document.querySelector('input[name="expected_date"]');
                    const orderInput = document.querySelector('input[name="order_date"]');
                    if (expInput) {
                        let reqDate = '';
                        if (typeof pr.required_date === 'string') {
                            if (/^\d{4}-\d{2}-\d{2}$/.test(pr.required_date)) {
                                reqDate = pr.required_date;
                            } else {
                                const d = new Date(pr.required_date);
                                if (!isNaN(d.getTime())) {
                                    reqDate = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
                                }
                            }
                        }
                        if (reqDate && orderInput && orderInput.value && reqDate < orderInput.value) {
                            reqDate = orderInput.value;
                        }
                        expInput.value = reqDate;
                        this.clearError('expected_date');
                    }
                }
            } else {
                this.rows = [];
            }
            this.syncDiscountFromPercent();
        },

        addRow() { 
            // Pembuatan PO wajib berasal dari item PR
        },
        removeRow(idx) { 
            if (this.rows.length > 1) {
                this.rows.splice(idx, 1);
                this.recalc();
            }
        },

        onItemChange(idx, id) {
            if (this.isAssetPo) {
                this.rows[idx].fixed_asset_id = id;
                this.rows[idx].product_id = '';
            } else {
                this.rows[idx].product_id = id;
                this.rows[idx].fixed_asset_id = '';
            }
            this.clearError('row_product_' + idx);
            this.clearError('row_price_' + idx);
            if (this.selectedPrId && purchaseRequests[this.selectedPrId] && purchaseRequests[this.selectedPrId].items) {
                const prItem = purchaseRequests[this.selectedPrId].items.find(it =>
                    this.isAssetPo ? String(it.fixed_asset_id) === String(id) : String(it.product_id) === String(id)
                );
                if (prItem) {
                    this.rows[idx].qty = prItem.qty;
                }
            }
            if (this.isAssetPo) {
                const ast = id && fixedAssets[id] ? fixedAssets[id] : null;
                const ref = ast ? (Math.round(parseFloat(ast.purchase_cost)) || 0) : 0;
                this.rows[idx].price    = ref;
                this.rows[idx].refPrice = ref;
            } else if (id && products[id]) {
                const ref = Math.round(parseFloat(products[id].purchase_price)) || 0;
                this.rows[idx].price    = ref;
                this.rows[idx].refPrice = ref;
            } else {
                this.rows[idx].price    = 0;
                this.rows[idx].refPrice = 0;
            }
            this.recalc();
        },

        onProductChange(idx, event) {
            const id = (event && event.target) ? event.target.value : this.rows[idx].product_id;
            this.onItemChange(idx, id);
        },

        rowGross(row) {
            return (Number(row.qty) || 0) * (Number(row.price) || 0);
        },
        rowDiscount(row) {
            return this.rowGross(row) * ((Number(row.discount) || 0) / 100);
        },
        rowSubtotal(row) {
            return this.rowGross(row) - this.rowDiscount(row);
        },

        onDiscountPercentInput() {
            const pct = Number(this.discountHeaderPercent) || 0;
            if (pct > 0) {
                this.discountMode = 'percent';
                this.syncDiscountFromPercent();
            } else {
                this.discountMode = 'amount';
                this.discountHeader = 0;
            }
        },
        onDiscountAmountInput() {
            this.discountMode = 'amount';
            this.discountHeaderPercent = 0;
        },
        syncDiscountFromPercent() {
            if (this.discountMode !== 'percent') return;
            const pct = Number(this.discountHeaderPercent) || 0;
            if (pct <= 0) {
                this.discountHeader = 0;
                return;
            }
            const clampedPct = Math.min(pct, 100);
            this.discountHeader = Math.round(this.netSubtotal * (clampedPct / 100) * 100) / 100;
        },

        get grossSubtotal() { return this.rows.reduce((s, r) => s + this.rowGross(r), 0); },
        get totalItemDiscount() { return this.rows.reduce((s, r) => s + this.rowDiscount(r), 0); },
        get netSubtotal() { return this.grossSubtotal - this.totalItemDiscount; },
        get subtotal() { return this.grossSubtotal; },
        get isDiscountPercentInvalid() {
            const pct = Number(this.discountHeaderPercent);
            return !Number.isNaN(pct) && (pct < 0 || pct > 100);
        },
        get effectiveHeaderDiscount() {
            if (this.discountMode === 'percent') {
                const pct = Number(this.discountHeaderPercent) || 0;
                if (pct <= 0) return 0;
                return Math.min(
                    Math.round(this.netSubtotal * 100) / 100,
                    Math.round(this.netSubtotal * (pct / 100) * 100) / 100
                );
            }
            return Number(this.discountHeader) || 0;
        },
        get isDiscountInvalid() {
            return this.isDiscountPercentInvalid || this.effectiveHeaderDiscount > Math.round(this.netSubtotal * 100) / 100;
        },
        get hasOverPrice() { return this.rows.some(r => r.refPrice > 0 && r.price > r.refPrice); },
        get taxableAmount() { return Math.max(0, this.netSubtotal - this.effectiveHeaderDiscount); },

        // Konsisten dengan server (PurchaseOrderController): 0 desimal bila nilai
        // bulat, selain itu 2 desimal — agar preview sama dengan nilai tersimpan.
        get isIntegerCurrency() {
            return Math.round(this.netSubtotal) === this.netSubtotal
                && Math.round(this.effectiveHeaderDiscount) === this.effectiveHeaderDiscount;
        },
        roundAmount(v) {
            if (this.isIntegerCurrency) return Math.round(v || 0);
            return Math.round((v || 0) * 100) / 100;
        },
        get taxAmount() { return this.roundAmount(this.taxableAmount * ((Number(this.taxRate) || 0) / 100)); },
        get total() { return this.roundAmount(this.taxableAmount + this.taxAmount); },

        recalc() { this.syncDiscountFromPercent(); },
        validateForm(e) {
            const errors = {};
            const form = this.$refs.poForm;
            const prVal = form?.querySelector("[name='purchase_request_id']")?.value?.trim() || this.selectedPrId;
            const supplierVal = form?.querySelector("[name='supplier_id']")?.value?.trim() || '';
            const orderDate = form?.querySelector("[name='order_date']")?.value?.trim() || '';
            const expectedDate = form?.querySelector("[name='expected_date']")?.value?.trim() || '';

            if (!prVal) {
                errors.purchase_request_id = 'Purchase Request wajib dipilih.';
            }
            if (!supplierVal) {
                errors.supplier_id = 'Supplier wajib dipilih.';
            }
            if (!orderDate) {
                errors.order_date = 'Tanggal PO wajib diisi.';
            }
            if (!expectedDate) {
                errors.expected_date = 'Tanggal expected delivery wajib diisi.';
            } else if (orderDate && expectedDate < orderDate) {
                errors.expected_date = 'Tanggal expected delivery harus sama atau setelah tanggal PO.';
            }

            if (this.rows && this.rows.length > 0) {
                this.rows.forEach((r, idx) => {
                    if (!r.product_id && !r.fixed_asset_id) {
                        errors['row_product_' + idx] = this.isAssetPo ? 'Asset wajib dipilih.' : 'Produk wajib dipilih.';
                    }
                    if (!r.price || Number(r.price) <= 0) {
                        errors['row_price_' + idx] = 'Harga satuan wajib > Rp 0.';
                    }
                });
            }

            this.clientErrors = errors;
            if (Object.keys(errors).length > 0 || this.isDiscountInvalid) {
                e.preventDefault();
                return false;
            }
            return true;
        },
        formatNum(v) {
            const val = this.roundAmount(v || 0);
            return new Intl.NumberFormat('id-ID', {
                maximumFractionDigits: this.isIntegerCurrency ? 0 : 2
            }).format(val);
        }
    }
}
</script>
@endpush
