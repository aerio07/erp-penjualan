@extends('layouts.app')
@section('title', 'Edit Purchase Request')
@section('page-title', 'Edit Purchase Request')

@section('content')
<div class="animate-in" x-data="purchaseRequestEditForm()">
    <x-page-header 
        title="Edit Purchase Request: {{ $purchase_request->pr_number }}" 
        subtitle="Perbarui data pengajuan pengadaan barang (Purchase Request)"
        :back-url="route('purchase.requests.index')"
    />

    @php
        $latestApproval = $purchase_request->approvalRequests->sortByDesc('id')->first();
    @endphp

    @if($purchase_request->isRevised() || ($latestApproval && $latestApproval->status === 'revised'))
    <div class="alert alert-warning" style="margin-bottom:20px; display:flex; align-items:flex-start; gap:12px; padding:14px 18px; border-radius:8px; background:#fffdf7; border:1px solid #fcd34d; color:#92400e;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size:18px; margin-top:2px; color:#d97706;"></i>
        <div>
            <strong>Catatan Permintaan Revisi dari Approver ({{ $latestApproval->approver->name ?? $purchase_request->approver->name ?? 'Approver' }}):</strong>
            <div style="margin-top:4px;">{{ $purchase_request->rejection_reason ?: ($latestApproval->rejection_reason ?: 'Harap periksa kembali detail pengajuan PR ini.') }}</div>
        </div>
    </div>
    @endif

    @if($purchase_request->isRejected() && $purchase_request->rejection_reason)
    <div class="alert alert-danger" style="margin-bottom:20px; display:flex; align-items:flex-start; gap:12px; padding:14px 18px; border-radius:8px; background:#fef2f2; border:1px solid #fecaca; color:#b91c1c;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size:18px; margin-top:2px;"></i>
        <div>
            <strong>Alasan Penolakan Sebelumnya:</strong>
            <div>{{ $purchase_request->rejection_reason }}</div>
        </div>
    </div>
    @endif

    <form method="POST" action="{{ route('purchase.requests.update', $purchase_request) }}" id="prEditForm" x-ref="prForm" novalidate @submit="validateForm($event)" @change="if($event.target.name) clearError($event.target.name)" @input="if($event.target.name) clearError($event.target.name)">
        @csrf
        @method('PUT')

        {{-- Card 1: Header Informasi PR --}}
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header">
                <h3>Informasi Pengajuan</h3>
            </div>
            <div class="card-body">
                <div class="form-row form-row-4">
                    <div class="form-group">
                        <label class="form-label">No. PR</label>
                        <input type="text" class="form-control" value="{{ $purchase_request->pr_number }}" readonly style="background:var(--bg-muted, #f1f5f9); color:var(--text-secondary); font-weight:600;">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal PR <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="date" name="request_date" value="{{ old('request_date', $purchase_request->request_date?->format('Y-m-d')) }}" class="form-control {{ $errors->has('request_date') ? 'is-invalid' : '' }}" :class="{ 'is-invalid': clientErrors.request_date }">
                        @error('request_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <template x-if="clientErrors.request_date">
                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="clientErrors.request_date"></span>
                            </div>
                        </template>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date Needed (Tgl Dibutuhkan) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="date" name="required_date" value="{{ old('required_date', $purchase_request->required_date?->format('Y-m-d')) }}" class="form-control {{ $errors->has('required_date') ? 'is-invalid' : '' }}" :class="{ 'is-invalid': clientErrors.required_date }">
                        @error('required_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <template x-if="clientErrors.required_date">
                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="clientErrors.required_date"></span>
                            </div>
                        </template>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Expired Date (Batas Waktu)</label>
                        <input type="date" name="expired_date" value="{{ old('expired_date', $purchase_request->expired_date?->format('Y-m-d')) }}" class="form-control {{ $errors->has('expired_date') ? 'is-invalid' : '' }}" :class="{ 'is-invalid': clientErrors.expired_date }">
                        @error('expired_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <template x-if="clientErrors.expired_date">
                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="clientErrors.expired_date"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="form-row form-row-2" style="margin-top:14px;">
                    <div class="form-group">
                        <label class="form-label">Tipe Pengadaan <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="type" x-model="prType" @change="onTypeChange()" class="form-control {{ $errors->has('type') ? 'is-invalid' : '' }}" :class="{ 'is-invalid': clientErrors.type }">
                            <option value="non_asset">Non-Asset (Produk)</option>
                            <option value="asset">Asset (Fixed Asset)</option>
                        </select>
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            Divisi Peminta 
                            @if(auth()->user()->can('purchase.requests.approve'))
                                <span style="color:#ef4444; font-weight:700;">*</span>
                                <span style="font-size:11px; color:var(--primary); font-weight:normal;">(Admin: Bebas Pilih Divisi)</span>
                            @else
                                <span style="font-size:11px; color:var(--text-secondary); font-weight:normal;">(Otomatis dari Akun: {{ $purchase_request->division ?? auth()->user()->division_name }})</span>
                            @endif
                        </label>
                        @if(auth()->user()->can('purchase.requests.approve'))
                            <select name="division" class="form-control {{ $errors->has('division') ? 'is-invalid' : '' }}" :class="{ 'is-invalid': clientErrors.division }">
                                @foreach($divisions as $div)
                                <option value="{{ $div }}" {{ old('division', $purchase_request->division ?? auth()->user()->division_name) === $div ? 'selected' : '' }}>{{ $div }}</option>
                                @endforeach
                            </select>
                            @error('division')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <template x-if="clientErrors.division">
                                <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span x-text="clientErrors.division"></span>
                                </div>
                            </template>
                        @else
                            <input type="text" name="division" value="{{ old('division', $purchase_request->division ?? auth()->user()->division_name) }}" class="form-control" readonly style="background:var(--bg-muted, #f8fafc); font-weight:600; color:var(--text-primary); cursor:not-allowed;">
                        @endif
                    </div>
                </div>

                <div class="form-group" style="margin-top:14px;">
                    <label class="form-label">Catatan / Keperluan Pengadaan</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Jelaskan alasan atau keperluan pengadaan barang ini...">{{ old('notes', $purchase_request->notes) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Card 2: Detail Barang --}}
        <div class="card" style="margin-bottom:24px; overflow: visible;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <h3>Daftar Barang yang Diminta</h3>
                    <p style="font-size:12.5px; color:var(--text-secondary); margin:2px 0 0 0;">
                        Tentukan produk, jumlah unit, dan catatan kebutuhan untuk setiap item.
                    </p>
                </div>
                <button type="button" @click="addItem()" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-plus"></i> Tambah Barang
                </button>
            </div>

            <div class="table-responsive" style="width: 100%;">
                <table class="erp-table" style="table-layout: fixed; width: 100%; min-width: 950px;">
                    <thead>
                        <tr>
                            <th style="width:4%; text-align:center;">No</th>
                            <th style="width:11%;">Kode (SKU)</th>
                            <th style="width:30%;">Nama Barang <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="width:7%; text-align:center;">On Hand</th>
                            <th style="width:8%; text-align:center;">Min Stock</th>
                            <th style="width:10%; text-align:center;">Qty Diminta <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="width:7%; text-align:center;">Satuan</th>
                            <th style="width:17%;">Catatan Barang</th>
                            <th style="width:6%; text-align:center; padding-left:2px !important; padding-right:2px !important;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(item, index) in items" :key="index">
                            <tr>
                                <td style="vertical-align: top !important; text-align:center; color:var(--text-secondary);">
                                    <div style="height:38px; display:flex; align-items:center; justify-content:center;" x-text="index + 1"></div>
                                </td>
                                <td style="vertical-align: top !important; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <div style="height:38px; display:flex; align-items:center;">
                                        <span style="font-family:monospace; font-weight:600;" x-text="item.sku || '-'"></span>
                                    </div>
                                </td>
                                <td style="vertical-align: top !important; position: relative; max-width: 0; overflow: visible;">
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
                                        <input type="hidden" :name="'items[' + index + '][product_id]'" :value="prType === 'non_asset' ? item.product_id : ''">
                                        <input type="hidden" :name="'items[' + index + '][fixed_asset_id]'" :value="prType === 'asset' ? item.fixed_asset_id : ''">
                                        
                                        <div 
                                            x-ref="triggerBtn"
                                            @click="toggleDropdown()"
                                            class="form-control searchable-select-trigger"
                                            :style="clientErrors['item_product_' + index] ? 'border-color: #ef4444 !important;' : ''"
                                            style="display: flex !important; flex-wrap: nowrap !important; align-items: center !important; justify-content: space-between !important; cursor: pointer; min-height: 38px !important; height: 38px !important; max-height: 38px !important; background: #fff; padding: 0 0.75rem !important; border-radius: 0.5rem; box-sizing: border-box !important;"
                                        >
                                            <span x-text="item.name ? (item.name + ' (' + item.sku + ')') : (prType === 'asset' ? '-- Cari / Pilih Asset --' : '-- Cari / Pilih Produk --')"
                                                  :class="!(prType === 'asset' ? item.fixed_asset_id : item.product_id) ? 'text-slate-400' : 'text-slate-900 font-semibold'"
                                                  style="white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important; padding-right: 6px; flex: 1 1 auto; min-width: 0;"
                                            ></span>
                                            <i class="fa-solid fa-chevron-down text-slate-400" :style="openProd ? 'transform: rotate(180deg);' : ''" style="font-size: 11px; transition: transform 0.2s; flex-shrink: 0; margin-left: auto;"></i>
                                        </div>

                                        <template x-if="clientErrors['item_product_' + index]">
                                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:5px 8px; font-size:11.5px; margin-top:4px; display:flex; align-items:center; gap:5px; white-space:normal;">
                                                <i class="fa-solid fa-circle-exclamation"></i>
                                                <span x-text="clientErrors['item_product_' + index]"></span>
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
                                                <template x-if="prType === 'non_asset'">
                                                    <div>
                                                        <template x-for="p in availableProducts.filter(item => !prodSearch || item.name.toLowerCase().includes(prodSearch.toLowerCase()) || item.sku.toLowerCase().includes(prodSearch.toLowerCase()))" :key="p.id">
                                                            <div 
                                                                @click="selectProduct(index, p); openProd = false; prodSearch = '';"
                                                                :class="{ 'bg-blue-50 font-semibold text-blue-700': String(item.product_id) === String(p.id) }"
                                                                style="padding: 8px 10px; cursor: pointer; font-size: 13px; border-bottom: 1px solid #f8fafc;"
                                                                onmouseover="this.style.backgroundColor='#f1f5f9'"
                                                                onmouseout="if(String(item.product_id) !== String(p.id)) this.style.backgroundColor='transparent'"
                                                            >
                                                                <span x-text="p.name + ' (' + p.sku + ')'"></span>
                                                            </div>
                                                        </template>
                                                        <div x-show="availableProducts.filter(item => !prodSearch || item.name.toLowerCase().includes(prodSearch.toLowerCase()) || item.sku.toLowerCase().includes(prodSearch.toLowerCase())).length === 0" style="padding: 12px; font-size: 13px; color: #94a3b8; text-align: center;">
                                                            Tidak ada produk yang cocok
                                                        </div>
                                                    </div>
                                                </template>
                                                <template x-if="prType === 'asset'">
                                                    <div>
                                                        <template x-for="a in availableAssets.filter(item => !prodSearch || item.name.toLowerCase().includes(prodSearch.toLowerCase()) || item.asset_code.toLowerCase().includes(prodSearch.toLowerCase()))" :key="a.id">
                                                            <div 
                                                                @click="selectAsset(index, a); openProd = false; prodSearch = '';"
                                                                :class="{ 'bg-blue-50 font-semibold text-blue-700': String(item.fixed_asset_id) === String(a.id) }"
                                                                style="padding: 8px 10px; cursor: pointer; font-size: 13px; border-bottom: 1px solid #f8fafc;"
                                                                onmouseover="this.style.backgroundColor='#f1f5f9'"
                                                                onmouseout="if(String(item.fixed_asset_id) !== String(a.id)) this.style.backgroundColor='transparent'"
                                                            >
                                                                <div x-text="a.name + ' (' + a.asset_code + ')'"></div>
                                                                <div style="font-size:11px; color:#64748b;" x-text="'Tipe: ' + a.category_name"></div>
                                                            </div>
                                                        </template>
                                                        <div x-show="availableAssets.filter(item => !prodSearch || item.name.toLowerCase().includes(prodSearch.toLowerCase()) || item.asset_code.toLowerCase().includes(prodSearch.toLowerCase())).length === 0" style="padding: 12px; font-size: 13px; color: #94a3b8; text-align: center;">
                                                            Tidak ada asset yang cocok
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="vertical-align: top !important; text-align:center;">
                                    <div style="height:38px; display:flex; align-items:center; justify-content:center;">
                                        <span style="font-weight:600;" x-text="item.on_hand !== null ? item.on_hand : '-'"></span>
                                    </div>
                                </td>
                                <td style="vertical-align: top !important; text-align:center; color:var(--text-secondary);">
                                    <div style="height:38px; display:flex; align-items:center; justify-content:center;">
                                        <span x-text="item.min_stock !== null ? item.min_stock : '-'"></span>
                                    </div>
                                </td>
                                <td style="vertical-align: top !important;">
                                    <input type="number" 
                                           :name="'items[' + index + '][qty]'" 
                                           x-model.number="item.qty" 
                                           @input="clearError('item_qty_' + index)"
                                           class="form-control" 
                                           :class="{ 'is-invalid': clientErrors['item_qty_' + index] }"
                                           min="1" 
                                           style="width: 100%; max-width: 100%; box-sizing: border-box; text-align:center; font-weight:700;">
                                    <template x-if="clientErrors['item_qty_' + index]">
                                        <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:4px 6px; font-size:11px; margin-top:4px; display:flex; align-items:center; gap:4px; white-space:normal;">
                                            <i class="fa-solid fa-circle-exclamation"></i>
                                            <span x-text="clientErrors['item_qty_' + index]"></span>
                                        </div>
                                    </template>
                                </td>
                                <td style="vertical-align: top !important; text-align:center; color:var(--text-secondary); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <div style="height:38px; display:flex; align-items:center; justify-content:center;" x-text="item.unit || '-'"></div>
                                </td>
                                <td style="vertical-align: top !important;">
                                    <input type="text" 
                                           :name="'items[' + index + '][notes]'" 
                                           x-model="item.notes" 
                                           class="form-control" 
                                           style="width: 100%; max-width: 100%; box-sizing: border-box;"
                                           placeholder="Catatan item">
                                </td>
                                <td style="text-align:center; vertical-align: top !important; padding-left:2px !important; padding-right:2px !important;">
                                    <div style="height:38px; display:flex; align-items:center; justify-content:center;">
                                        <button type="button" 
                                                @click="removeItem(index)" 
                                                class="btn btn-danger btn-sm btn-icon" 
                                                style="width:30px; height:30px; min-width:30px; max-width:30px; padding:0; display:inline-flex; align-items:center; justify-content:center; border-radius:6px; margin:0 auto;" 
                                                :disabled="items.length <= 1"
                                                title="Hapus Item">
                                            <i class="fa-solid fa-trash" style="font-size:11px;"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Form Actions --}}
        <x-form-actions 
            :back-url="route('purchase.requests.index')" 
            submit-label="Simpan Perubahan" 
        />
    </form>
</div>

<script>
function purchaseRequestEditForm() {
    const rawItems = @json($purchase_request->items);
    const products = @json($products);
    const fixedAssets = @json($fixedAssets);
    const initialType = '{{ old('type', $purchase_request->type ?? 'non_asset') }}';

    const initialItems = rawItems.map(item => {
        if (item.fixed_asset_id) {
            const a = fixedAssets.find(ast => ast.id == item.fixed_asset_id) || {};
            return {
                product_id: '',
                fixed_asset_id: item.fixed_asset_id,
                sku: a.asset_code || item.fixed_asset?.asset_code || '',
                name: a.name || item.fixed_asset?.name || '',
                unit: 'unit',
                on_hand: null,
                min_stock: null,
                qty: item.qty,
                notes: item.notes || ''
            };
        }
        const p = products.find(prod => prod.id == item.product_id) || {};
        return {
            product_id: item.product_id || '',
            fixed_asset_id: '',
            sku: p.sku || item.product?.sku || '',
            name: p.name || item.product?.name || '',
            unit: p.unit || item.product?.unit || '',
            on_hand: p.on_hand ?? null,
            min_stock: p.min_stock ?? null,
            qty: item.qty,
            notes: item.notes || ''
        };
    });

    return {
        prType: initialType,
        availableProducts: products,
        availableAssets: fixedAssets,
        clientErrors: {},
        items: initialItems.length > 0 ? initialItems : [
            { product_id: '', fixed_asset_id: '', sku: '', name: '', unit: '', on_hand: null, min_stock: null, qty: 1, notes: '' }
        ],
        onTypeChange() {
            this.items = [{
                product_id: '',
                fixed_asset_id: '',
                sku: '',
                name: '',
                unit: '',
                on_hand: null,
                min_stock: null,
                qty: 1,
                notes: ''
            }];
            this.clientErrors = {};
        },
        clearError(key) {
            if (this.clientErrors[key]) {
                const copy = { ...this.clientErrors };
                delete copy[key];
                this.clientErrors = copy;
            }
        },
        addItem() {
            this.items.push({
                product_id: '',
                fixed_asset_id: '',
                sku: '',
                name: '',
                unit: '',
                on_hand: null,
                min_stock: null,
                qty: 1,
                notes: ''
            });
        },
        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
                const copy = { ...this.clientErrors };
                Object.keys(copy).forEach((k) => {
                    if (k.startsWith('item_product_') || k.startsWith('item_qty_')) {
                        delete copy[k];
                    }
                });
                this.clientErrors = copy;
            }
        },
        selectProduct(index, p) {
            this.items[index].product_id = p.id;
            this.items[index].fixed_asset_id = '';
            this.items[index].sku = p.sku;
            this.items[index].name = p.name;
            this.items[index].unit = p.unit;
            this.items[index].on_hand = p.on_hand;
            this.items[index].min_stock = p.min_stock;
            this.clearError('item_product_' + index);
        },
        selectAsset(index, a) {
            this.items[index].fixed_asset_id = a.id;
            this.items[index].product_id = '';
            this.items[index].sku = a.asset_code;
            this.items[index].name = a.name;
            this.items[index].unit = 'unit';
            this.items[index].on_hand = null;
            this.items[index].min_stock = null;
            this.clearError('item_product_' + index);
        },
        onProductChange(index) {
            const pid = this.items[index].product_id;
            const found = this.availableProducts.find(p => p.id == pid);
            if (found) {
                this.items[index].sku = found.sku;
                this.items[index].name = found.name;
                this.items[index].unit = found.unit;
                this.items[index].on_hand = found.on_hand;
                this.items[index].min_stock = found.min_stock;
            } else {
                this.items[index].sku = '';
                this.items[index].name = '';
                this.items[index].unit = '';
                this.items[index].on_hand = null;
                this.items[index].min_stock = null;
            }
        },
        validateForm(event) {
            const errors = {};
            const form = this.$refs.prForm;
            const requestDate = form?.querySelector("[name='request_date']")?.value?.trim() || '';
            const requiredDate = form?.querySelector("[name='required_date']")?.value?.trim() || '';
            const expiredDate = form?.querySelector("[name='expired_date']")?.value?.trim() || '';
            const divisionEl = form?.querySelector("[name='division']");

            if (!requestDate) {
                errors.request_date = 'Tanggal PR wajib diisi.';
            }
            if (!requiredDate) {
                errors.required_date = 'Date Needed (Tgl Dibutuhkan) wajib diisi.';
            } else if (requestDate && requiredDate < requestDate) {
                errors.required_date = 'Tanggal dibutuhkan harus sama atau setelah tanggal PR.';
            }
            if (expiredDate && requiredDate && expiredDate < requiredDate) {
                errors.expired_date = 'Tanggal kedaluwarsa harus sama atau setelah tanggal dibutuhkan.';
            }
            if (divisionEl && divisionEl.tagName === 'SELECT' && !divisionEl.value.trim()) {
                errors.division = 'Divisi peminta wajib dipilih.';
            }

            this.items.forEach((item, index) => {
                if (this.prType === 'asset' && !item.fixed_asset_id) {
                    errors['item_product_' + index] = 'Asset wajib dipilih.';
                } else if (this.prType !== 'asset' && !item.product_id) {
                    errors['item_product_' + index] = 'Produk wajib dipilih.';
                }
                if (!item.qty || Number(item.qty) < 1) {
                    errors['item_qty_' + index] = 'Qty minimal 1.';
                }
            });

            this.clientErrors = errors;
            if (Object.keys(errors).length > 0) {
                event.preventDefault();
                return false;
            }
            return true;
        }
    };
}
</script>
@endsection