@extends('layouts.app')
@section('title', 'Edit Purchase Order - ' . $order->po_number)
@section('page-title', 'Edit Purchase Order')

@section('content')
@php
    $initialRows = old('items');
    if (!$initialRows) {
        $initialRows = $order->items->map(function($item) {
            return [
                'product_id'     => $item->product_id ?? '',
                'fixed_asset_id' => $item->fixed_asset_id ?? '',
                'qty'            => $item->qty_ordered,
                'price'          => (float)$item->unit_price,
                'discount'       => (float)$item->discount_percent,
                'refPrice'       => (float)($item->product->purchase_price ?? $item->fixedAsset->purchase_cost ?? 0),
            ];
        })->values()->toArray();
    }
    if (empty($initialRows)) {
        $initialRows = [['product_id' => '', 'qty' => 1, 'price' => 0, 'discount' => 0, 'refPrice' => 0]];
    }
@endphp

<div class="animate-in" x-data="poForm()">
    <x-page-header 
        :title="'Edit Purchase Order: ' . $order->po_number" 
        subtitle="Perbarui rincian Purchase Order yang berstatus Draft"
        :back-url="route('purchase.orders.index')"
    />

    @php
        $latestApproval = $order->approvalRequests->sortByDesc('id')->first();
    @endphp
    @if($latestApproval && $latestApproval->status === 'revised')
    <div class="alert alert-warning" style="margin-bottom:20px; display:flex; align-items:flex-start; gap:12px; padding:14px 18px; border-radius:8px; background:#fffdf7; border:1px solid #fcd34d; color:#92400e;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size:18px; margin-top:2px; color:#d97706;"></i>
        <div>
            <strong>Catatan Permintaan Revisi dari Approver ({{ $latestApproval->approver->name ?? 'Admin' }}):</strong>
            <div style="margin-top:4px;">{{ $latestApproval->rejection_reason ?: ($order->cancel_reason ?: 'Harap periksa kembali detail pesanan ini.') }}</div>
        </div>
    </div>
    @endif

    <form method="POST" action="{{ route('purchase.orders.update', $order) }}" id="poForm" x-ref="poForm" novalidate @submit="validateForm($event)" @change="if($event.target.name) clearError($event.target.name)" @input="if($event.target.name) clearError($event.target.name)" @keydown.enter="if ($event.target.tagName !== 'TEXTAREA') $event.preventDefault()">
        @csrf
        @method('PUT')

        <div class="grid grid-3" style="margin-bottom:20px;">
            {{-- Header Info --}}
            <div class="card" style="grid-column: span 2;">
                <div class="card-header"><h3>Informasi PO</h3></div>
                <div class="card-body">
                    @if($order->purchaseRequest)
                    <div style="margin-bottom:16px; padding:10px 14px; border-radius:8px; background:rgba(99, 102, 241, 0.05); border:1px solid rgba(99, 102, 241, 0.2); display:flex; align-items:center; gap:8px;">
                        <i class="fa-solid fa-file-invoice text-primary"></i>
                        <span style="font-size:13px;">Dibuat dari Purchase Request: <strong>{{ $order->purchaseRequest->pr_number }}</strong> (Divisi {{ $order->purchaseRequest->division ?? 'Umum' }})</span>
                    </div>
                    @endif

                    <div class="form-row form-row-4">
                        <div class="form-group" @click="clearError('supplier_id')">
                            <label class="form-label">Supplier <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <x-searchable-select 
                                name="supplier_id" 
                                :options="$suppliers" 
                                :value="old('supplier_id', $order->supplier_id)" 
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
                        <div class="form-group">
                            <label class="form-label">Tanggal PO <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <input type="date" name="order_date" value="{{ old('order_date', $order->order_date ? $order->order_date->format('Y-m-d') : '') }}" @input="clearError('order_date'); clearError('expected_date')" class="form-control {{ $errors->has('order_date') ? 'is-invalid' : '' }}" :class="{ 'is-invalid': clientErrors.order_date }">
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
                            <input type="date" name="expected_date" value="{{ old('expected_date', $order->expected_date ? $order->expected_date->format('Y-m-d') : '') }}" @input="clearError('expected_date')" class="form-control {{ $errors->has('expected_date') ? 'is-invalid' : '' }}" :class="{ 'is-invalid': clientErrors.expected_date }">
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
                            <input type="number" name="tax_rate" value="{{ old('tax_rate', $order->tax_rate) }}" x-model.number="taxRate" class="form-control" step="0.01" min="0" max="100">
                        </div>
                    </div>

                    <div class="form-group" style="margin-top:12px;">
                        <label class="form-label">Catatan Tambahan</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Instruksi khusus, syarat penyerahan barang, atau no. referensi...">{{ old('notes', $order->notes) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Summary --}}
            <div class="card">
                <div class="card-header"><h3>Ringkasan</h3></div>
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
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3>Item Purchase Order</h3>
                <div style="display: flex; align-items: center; gap: 8px;">
                    @if(!$order->purchase_request_id)
                    <button type="button" class="btn btn-primary btn-sm" @click="addRow()">
                        <i class="fa-solid fa-plus"></i> Tambah Item
                    </button>
                    @endif
                </div>
            </div>
            <div class="table-responsive" style="width: 100%;">
                <table class="erp-table" style="min-width: 850px;">
                    <thead>
                        <tr>
                            <th style="min-width: 260px;">Produk <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="width:100px;">Qty <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="width:160px;">Harga Satuan <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="width:100px;">Diskon (%)</th>
                            <th style="width:150px; text-align:right;">Subtotal</th>
                            <th style="width:50px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(row, idx) in rows" :key="idx">
                            <tr>
                                <td style="vertical-align: top !important;">
                                    @if($order->purchase_request_id)
                                    {{-- Produk/Asset dari PR: tampilkan sebagai teks statis, tidak bisa diganti --}}
                                    <input type="hidden" :name="`items[${idx}][product_id]`" :value="row.product_id || ''">
                                    <input type="hidden" :name="`items[${idx}][fixed_asset_id]`" :value="row.fixed_asset_id || ''">
                                    <div 
                                        class="form-control"
                                        style="display: flex !important; align-items: center !important; min-height: 38px !important; height: 38px !important; background: #f8fafc; cursor: default; padding: 0 0.75rem !important; border-radius: 0.5rem; color: #334155; font-weight: 600;"
                                    >
                                        <span x-text="isAssetPo ? (fixedAssets[row.fixed_asset_id] ? (fixedAssets[row.fixed_asset_id].name + ' (' + (fixedAssets[row.fixed_asset_id].asset_code || '') + ')') : '-') : (products[row.product_id] ? (products[row.product_id].name + ' (' + products[row.product_id].sku + ')') : '-')"
                                              style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"
                                        ></span>
                                    </div>
                                    @else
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
                                        <input type="hidden" :name="`items[${idx}][product_id]`" :value="row.product_id">
                                        
                                        <div 
                                            x-ref="triggerBtn"
                                            @click="toggleDropdown()"
                                            class="form-control searchable-select-trigger"
                                            :style="clientErrors['row_product_' + idx] ? 'border-color: #ef4444 !important;' : ''"
                                            style="display: flex !important; flex-wrap: nowrap !important; align-items: center !important; justify-content: space-between !important; cursor: pointer; min-height: 38px !important; height: 38px !important; max-height: 38px !important; background: #fff; padding: 0 0.75rem !important; border-radius: 0.5rem; box-sizing: border-box !important;"
                                        >
                                            <span x-text="products[row.product_id] ? (products[row.product_id].name + ' (' + products[row.product_id].sku + ')') : '-- Pilih Produk --'"
                                                  :class="!row.product_id ? 'text-slate-400' : 'text-slate-900 font-semibold'"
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
                                                <template x-for="p in Object.values(products).filter(item => !prodSearch || item.name.toLowerCase().includes(prodSearch.toLowerCase()) || item.sku.toLowerCase().includes(prodSearch.toLowerCase()))" :key="p.id">
                                                    <div 
                                                        @click="row.product_id = p.id; onProductChange(idx, { target: { value: p.id } }); openProd = false; prodSearch = '';"
                                                        :class="{ 'bg-blue-50 font-semibold text-blue-700': String(row.product_id) === String(p.id) }"
                                                        style="padding: 8px 10px; cursor: pointer; font-size: 13px; border-bottom: 1px solid #f8fafc;"
                                                        onmouseover="this.style.backgroundColor='#f1f5f9'"
                                                        onmouseout="if(String(row.product_id) !== String(p.id)) this.style.backgroundColor='transparent'"
                                                    >
                                                        <span x-text="p.name + ' (' + p.sku + ')'"></span>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                </td>
                                <td style="vertical-align: top !important;">
                                    <input 
                                        type="number" 
                                        :name="`items[${idx}][qty_ordered]`" 
                                        x-model.number="row.qty" 
                                        @input="clearError('row_qty_' + idx); recalc();" 
                                        class="form-control {{ $order->purchase_request_id ? 'bg-slate-100 text-slate-700 cursor-not-allowed font-semibold' : '' }}" 
                                        :class="{ 'is-invalid': clientErrors['row_qty_' + idx] }"
                                        style="height:38px;" 
                                        min="1" 
                                        {{ $order->purchase_request_id ? 'readonly tabindex=-1' : '' }}
                                    >
                                    <template x-if="clientErrors['row_qty_' + idx]">
                                        <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:4px 8px; font-size:11.5px; margin-top:4px; display:flex; align-items:center; gap:5px;">
                                            <i class="fa-solid fa-circle-exclamation"></i>
                                            <span x-text="clientErrors['row_qty_' + idx]"></span>
                                        </div>
                                    </template>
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
                                        @if(!$order->purchase_request_id)
                                        <button type="button" class="btn btn-danger btn-sm btn-icon" @click="removeRow(idx)" x-show="rows.length > 1" title="Hapus Item">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-form-actions 
            :back-url="route('purchase.orders.index')" 
            submit-label="Perbarui Purchase Order" 
        />
    </form>
</div>
@endsection

@push('scripts')
<script>
const products = @json($products->keyBy('id'));
const fixedAssets = @json(($fixedAssets ?? collect())->keyBy('id'));
const isAssetPoMode = @json($order->isAsset());

function poForm() {
    const initialDiscountPercent = {{ (float) old('discount_percent', $order->discount_percent ?? 0) }};
    const initialDiscountHeader = {{ (float) old('discount_amount', $order->discount_amount ?? 0) }};

    return {
        isAssetPo: isAssetPoMode,
        rows: @json($initialRows),
        taxRate: {{ (float) old('tax_rate', $order->tax_rate ?? 11) }},
        discountHeaderPercent: initialDiscountPercent,
        discountHeader: initialDiscountHeader,
        discountMode: initialDiscountPercent > 0 ? 'percent' : 'amount',
        clientErrors: {},

        init() {
            this.$watch('netSubtotal', () => {
                if (this.discountMode === 'percent') {
                    this.syncDiscountFromPercent();
                }
            });
            if (this.discountMode === 'percent') {
                this.syncDiscountFromPercent();
            }
        },

        clearError(key) {
            if (this.clientErrors[key]) {
                const copy = { ...this.clientErrors };
                delete copy[key];
                this.clientErrors = copy;
            }
        },

        addRow() { this.rows.push({ product_id: '', fixed_asset_id: '', qty: 1, price: 0, discount: 0, refPrice: 0 }); },
        removeRow(idx) {
            this.rows.splice(idx, 1);
            const copy = { ...this.clientErrors };
            Object.keys(copy).forEach((k) => {
                if (k.startsWith('row_')) delete copy[k];
            });
            this.clientErrors = copy;
            this.syncDiscountFromPercent();
        },

        onProductChange(idx, event) {
            const id = (event && event.target) ? event.target.value : this.rows[idx].product_id;
            this.rows[idx].product_id = id;
            this.clearError('row_product_' + idx);
            this.clearError('row_price_' + idx);
            if (id && products[id]) {
                const ref = Math.round(parseFloat(products[id].purchase_price)) || 0;
                this.rows[idx].price    = ref;
                this.rows[idx].refPrice = ref;
            } else {
                this.rows[idx].price    = 0;
                this.rows[idx].refPrice = 0;
            }
            this.recalc();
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
            const supplierVal = form?.querySelector("[name='supplier_id']")?.value?.trim() || '';
            const orderDate = form?.querySelector("[name='order_date']")?.value?.trim() || '';
            const expectedDate = form?.querySelector("[name='expected_date']")?.value?.trim() || '';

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
                    if (!r.qty || Number(r.qty) < 1) {
                        errors['row_qty_' + idx] = 'Qty minimal 1.';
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
