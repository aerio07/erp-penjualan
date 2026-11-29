@extends('layouts.app')
@section('title', 'Catat Penerimaan Barang')
@section('page-title', 'Catat Penerimaan Barang')

@section('content')
<div class="animate-in" x-data="grnForm()">
    <x-page-header 
        title="Catat Penerimaan Barang" 
        subtitle="Input total barang fisik yang datang dari supplier dan jumlah yang rusak. Qty kondisi baik yang masuk stok akan dihitung otomatis."
        :back-url="route('purchase.goods-receipts.index')"
    />

    <form method="POST" action="{{ route('purchase.goods-receipts.store') }}" x-ref="grnForm" novalidate @submit="validateForm($event)" @change="if($event.target.name) clearError($event.target.name)" @input="if($event.target.name) clearError($event.target.name)">
        @csrf

        {{-- Header Info --}}
        <div class="grid grid-3" style="margin-bottom:20px;">
            <div class="card" style="grid-column:span 2;">
                <div class="card-header"><h3>Informasi Surat Jalan / Penerimaan</h3></div>
                <div class="card-body">
                    <div class="form-row form-row-4">
                        <div class="form-group">
                            <label class="form-label">Purchase Order <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <x-searchable-select 
                                name="purchase_order_id" 
                                :options="$confirmedPos->map(fn($po) => ['id' => $po->id, 'name' => $po->po_number . ' - ' . $po->supplier->name . ' (' . $po->order_date->format('d/m/Y') . ')'])" 
                                placeholder="-- Pilih PO Confirmed / Partial --" 
                                search-placeholder="Cari nomor PO atau nama supplier..." 
                                on-select="poId => { selectedPoId = poId; clearError('purchase_order_id'); onPoChange(); }" 
                            />
                            @error('purchase_order_id')<div class="invalid-feedback" style="display:block;">{{ $message }}</div>@enderror
                            <template x-if="clientErrors.purchase_order_id">
                                <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span x-text="clientErrors.purchase_order_id"></span>
                                </div>
                            </template>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Supplier <span class="text-xs text-slate-400 font-normal lowercase">(otomatis dari PO)</span></label>
                            <input 
                                type="text" 
                                :value="selectedPo && selectedPo.supplier ? selectedPo.supplier.name + (selectedPo.supplier.code ? ' (' + selectedPo.supplier.code + ')' : '') : ''" 
                                class="form-control bg-slate-100 font-semibold text-slate-700" 
                                readonly 
                                placeholder="— Otomatis terisi saat PO dipilih —"
                                style="background:#f8fafc; border-style:dashed;"
                            >
                        </div>

                        <template x-if="!isAssetPo">
                            <div class="form-group">
                                <label class="form-label">Gudang Penerimaan <span style="color:#ef4444; font-weight:700;">*</span></label>
                                <x-searchable-select 
                                    name="warehouse_id" 
                                    :options="$warehouses->map(fn($wh) => ['id' => $wh->id, 'name' => $wh->name . ' (' . $wh->code . ')'])" 
                                    :value="old('warehouse_id', '')" 
                                    placeholder="-- Pilih Gudang Penerimaan --" 
                                    search-placeholder="Cari nama atau kode gudang..." 
                                    on-select="whId => onWarehouseHeaderChange(whId)" 
                                />
                                @error('warehouse_id')<div class="invalid-feedback" style="display:block;">{{ $message }}</div>@enderror
                                <template x-if="clientErrors.warehouse_id">
                                    <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                        <i class="fa-solid fa-circle-exclamation"></i>
                                        <span x-text="clientErrors.warehouse_id"></span>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <div class="form-group">
                            <label class="form-label">Tanggal Diterima <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <input type="date" name="received_date" value="{{ old('received_date', date('Y-m-d')) }}" class="form-control {{ $errors->has('received_date') ? 'is-invalid' : '' }}" :class="{ 'is-invalid': clientErrors.received_date }">
                            @error('received_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <template x-if="clientErrors.received_date">
                                <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span x-text="clientErrors.received_date"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nomor Surat Jalan Supplier & Catatan Tambahan</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Contoh: No. SJ: SJ-SUP-9981, Driver: Pak Budi (B 1234 CD), kondisi segel aman...">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- PO Overview Card --}}
            <div class="card">
                <div class="card-header"><h3>Ringkasan Penerimaan</h3></div>
                <div class="card-body">
                    <template x-if="selectedPo">
                        <div style="display:flex; flex-direction:column; gap:12px; font-size:14px;">
                            <div>
                                <div style="font-size:12px; color:var(--text-secondary);">Supplier</div>
                                <div style="font-weight:600;" x-text="selectedPo.supplier ? selectedPo.supplier.name : '-'"></div>
                            </div>
                            <div x-show="!isAssetPo" :style="isAssetPo ? 'display: none !important;' : ''">
                                <div style="font-size:12px; color:var(--text-secondary);">Gudang Penerimaan</div>
                                <div style="font-weight:600; color:var(--primary);">
                                    <i class="fa-solid fa-warehouse"></i> <span x-text="selectedWarehouseName"></span>
                                </div>
                            </div>
                            <template x-if="selectedPo.ship_to">
                                <div style="font-size:12px; color:var(--text-secondary); background:#f8fafc; padding:8px 10px; border-radius:6px;">
                                    <i class="fa-solid fa-truck-ramp-box text-primary"></i> <strong>Ship To:</strong> <span x-text="selectedPo.ship_to"></span>
                                </div>
                            </template>
                            <hr style="border:none; border-top:1px solid var(--border);">
                            <div style="display:flex; justify-content:space-between;">
                                <span style="color:var(--text-secondary);">Total Fisik Datang</span>
                                <span style="font-weight:700;" x-text="totalPhysicalQty + ' pcs'"></span>
                            </div>
                            <div style="display:flex; justify-content:space-between; color:var(--danger);">
                                <span><i class="fa-solid fa-triangle-exclamation"></i> Kondisi Rusak / Reject</span>
                                <span style="font-weight:700;" x-text="totalRejectedQty + ' pcs'"></span>
                            </div>
                            <hr style="border:none; border-top:1px dashed var(--border);">
                            <div style="display:flex; justify-content:space-between; color:var(--success); font-size:15px;">
                                <span><i class="fa-solid fa-circle-check"></i> <strong>Qty Baik (Masuk Stok)</strong></span>
                                <span style="font-weight:800;" x-text="totalAcceptedQty + ' pcs'"></span>
                            </div>
                        </div>
                    </template>
                    <template x-if="!selectedPo">
                        <div style="text-align:center; padding:24px 0; color:var(--text-secondary); font-size:13px;">
                            <i class="fa-solid fa-file-invoice" style="font-size:28px; margin-bottom:8px; display:block; opacity:0.4;"></i>
                            Pilih Purchase Order terlebih dahulu
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Items Table --}}
        <div class="card" style="margin-bottom:20px;" x-show="selectedPo">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <h3>Item Barang Diterima</h3>
                    <p style="font-size:13px; color:var(--text-secondary); margin:0;">
                        Isi <strong>Qty Datang</strong> dan <strong>Qty Rusak</strong>. Barang yang diterima akan dialokasikan ke Gudang Penerimaan di atas.
                    </p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="erp-table" style="min-width: 1050px;">
                    <thead>
                        <tr>
                            <th style="min-width:180px;">Produk</th>
                            <th style="text-align:center; width:80px;">Dipesan</th>
                            <th style="text-align:center; width:90px;">Sudah Tiba</th>
                            <th style="text-align:center; width:85px;">Sisa PO</th>
                            <th style="width:130px;">Qty Datang <span style="color:#ef4444; font-weight:700;">*</span></th>
                            <th style="width:120px;">Qty Rusak</th>
                            <th style="text-align:center; width:140px; background:rgba(16, 185, 129, 0.08);">Qty Baik (Masuk Stok)</th>
                            <th style="min-width:160px;">Alasan Sisa / Rusak</th>
                            <th style="min-width:130px;">Kondisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(row, idx) in rows" :key="row.uid">
                            <tr>
                                <td>
                                    <div style="font-weight:600;" x-text="row.product_name"></div>
                                    <div style="font-size:12px; color:var(--text-secondary);" x-text="row.product_sku"></div>
                                    <input type="hidden" :name="`items[${idx}][purchase_order_item_id]`" :value="row.purchase_order_item_id">
                                    <input type="hidden" :name="`items[${idx}][qty_received]`" :value="rowGoodQty(row)">
                                    <input type="hidden" :name="`items[${idx}][qty_physical]`" :value="row.qty_physical">
                                </td>
                                <td style="text-align:center; font-weight:600;" x-text="row.qty_ordered + ' ' + (row.unit || '')"></td>
                                <td style="text-align:center; color:var(--text-secondary);" x-text="row.qty_already_arrived"></td>
                                <td style="text-align:center;">
                                    <span class="badge badge-pending" x-text="row.qty_remaining"></span>
                                </td>
                                <td>
                                    <input type="number" x-model.number="row.qty_physical" @input="onQtyChange(row)" class="form-control" min="0" placeholder="0" title="Total fisik yang datang">
                                </td>
                                <td>
                                    <input type="number" :name="`items[${idx}][qty_rejected]`" x-model.number="row.qty_rejected" @input="onQtyChange(row)" class="form-control" min="0" placeholder="0" title="Jumlah rusak">
                                </td>
                                <td style="text-align:center; background:rgba(16, 185, 129, 0.05);">
                                    <span class="badge badge-done" style="font-size:13px; font-weight:700; padding:6px 10px;" x-text="rowGoodQty(row) + ' ' + (row.unit || 'pcs')"></span>
                                    <template x-if="Number(row.qty_rejected) > Number(row.qty_physical)">
                                        <div style="font-size:11px; color:var(--danger); margin-top:2px;">Rusak &gt; Datang!</div>
                                    </template>
                                </td>
                                <td>
                                    <select :name="`items[${idx}][shortage_reason]`" class="form-control" x-model="row.shortage_reason">
                                        <option value="none">Tidak Ada Kurang / Terpenuhi</option>
                                        <option value="not_shipped">Belum Dikirim Supplier (Parsial)</option>
                                        <option value="damaged_in_transit">Rusak Saat Pengiriman</option>
                                    </select>
                                </td>
                                <td>
                                    <select :name="`items[${idx}][condition]`" class="form-control" x-model="row.condition">
                                        <option value="Good">Baik / Utuh</option>
                                        <option value="Damaged">Rusak / Cacat</option>
                                        <option value="Incomplete">Kurang Lengkap</option>
                                    </select>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Item allocation status warnings --}}
            <div style="padding:14px 20px; border-top:1px solid var(--border); background:#f8fafc; border-radius:0 0 var(--radius) var(--radius);">
                <template x-for="itemStat in itemStats" :key="itemStat.id">
                    <div style="display:flex; align-items:center; justify-content:space-between; font-size:13px; margin-bottom:4px;">
                        <span>
                            <strong x-text="itemStat.name"></strong> — Datang Fisik: <span style="font-weight:600;" x-text="itemStat.physical"></span> / Sisa PO Belum Tiba: <span x-text="itemStat.remaining"></span>
                            <span style="color:var(--text-secondary); margin-left:8px;" x-text="'(Baik: ' + itemStat.good + ' masuk stok, Rusak: ' + itemStat.rejected + ' diretur)'"></span>
                        </span>
                        <span>
                            <template x-if="itemStat.physical > itemStat.remaining">
                                <span style="color:var(--danger); font-weight:600;">
                                    <i class="fa-solid fa-circle-exclamation"></i> Melebihi sisa PO (+<span x-text="itemStat.physical - itemStat.remaining"></span>)
                                </span>
                            </template>
                            <template x-if="itemStat.hasInvalidReject">
                                <span style="color:var(--danger); font-weight:600; margin-left:8px;">
                                    <i class="fa-solid fa-circle-xmark"></i> Qty rusak melebihi fisik datang
                                </span>
                            </template>
                            <template x-if="itemStat.physical <= itemStat.remaining && itemStat.physical > 0 && !itemStat.hasInvalidReject">
                                <span style="color:var(--success); font-weight:600;">
                                    <i class="fa-solid fa-circle-check"></i> Sesuai (Baik: <span x-text="itemStat.good"></span>)
                                </span>
                            </template>
                        </span>
                    </div>
                </template>
                <template x-if="clientErrors.items_general">
                    <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:8px 12px; font-size:12.5px; margin-top:8px; display:flex; align-items:center; gap:6px;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span x-text="clientErrors.items_general"></span>
                    </div>
                </template>
            </div>
        </div>

        {{-- Auto-Generate Purchase Invoice Option --}}
        <div class="card" style="margin-bottom:20px; border-left: 4px solid var(--primary);" x-show="selectedPo">
            <div class="card-header" style="background:#f8fafc; display:flex !important; flex-direction:row !important; justify-content:space-between !important; align-items:center !important; flex-wrap:wrap !important; gap:16px !important;">
                <div style="flex:1 1 300px; min-width:250px;">
                    <h3 style="margin:0; font-size:15px; font-weight:700;">
                        Faktur Pembelian (Purchase Invoice) & Jurnal Akuntansi
                    </h3>
                    <p style="margin:4px 0 0 0; font-size:12.5px; color:var(--text-secondary);">
                        Tentukan apakah penerimaan barang ini langsung diterbitkan tagihan/faktur pembayarannya ke supplier saat disetujui.
                    </p>
                </div>
                <div style="display:inline-flex !important; width:auto !important; flex:0 0 auto !important;">
                    <label style="display:inline-flex !important; width:auto !important; align-items:center !important; gap:10px !important; cursor:pointer !important; background:#ffffff !important; padding:8px 14px !important; border:1px solid var(--border) !important; border-radius:8px !important; font-weight:600 !important; font-size:13px !important; box-shadow:0 1px 2px rgba(0,0,0,0.05) !important; user-select:none !important; margin:0 !important; text-transform:none !important; letter-spacing:normal !important;">
                        <input type="checkbox" name="auto_generate_invoice" value="1" x-model="autoGenerateInvoice" @change="onToggleAutoInvoice()" style="width:18px !important; height:18px !important; accent-color:var(--primary); cursor:pointer; margin:0 !important;">
                        <span style="color:#0e1b35; font-size:13px; font-weight:600;">Langsung Terbitkan Purchase Invoice & Posting Jurnal</span>
                    </label>
                </div>
            </div>
            <div class="card-body">
                <template x-if="!autoGenerateInvoice">
                    <div style="display:flex; align-items:center; gap:12px; padding:12px 16px; background:#eff6ff; border-radius:8px; color:#1e40af; font-size:13px;">
                        <i class="fa-solid fa-circle-info" style="font-size:18px; flex-shrink:0;"></i>
                        <div>
                            <strong>Alur Bertahap (Default):</strong> Penerimaan barang hanya mencatat draft kedatangan fisik. Tagihan supplier (Purchase Invoice) dapat diterbitkan nanti terpisah oleh bagian Finance.
                        </div>
                    </div>
                </template>

                <template x-if="autoGenerateInvoice">
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <div style="display:flex; align-items:center; gap:12px; padding:12px 16px; background:#ecfdf5; border-radius:8px; color:#065f46; font-size:13px;">
                            <i class="fa-solid fa-check-double" style="font-size:18px; flex-shrink:0;"></i>
                            <div>
                                <strong>Alur Terintegrasi:</strong> Saat penerimaan barang disetujui (Approved), Faktur Pembelian langsung otomatis terbit dan Jurnal Akuntansi (Persediaan, PPN Masukan, dan Hutang Usaha) langsung terposting ke buku besar!
                            </div>
                        </div>

                        <div class="form-row form-row-2">
                            <div class="form-group">
                                <label class="form-label">Tanggal Faktur / Invoice <span style="color:#ef4444; font-weight:700;">*</span></label>
                                <input type="date" name="invoice_date" x-model="invoiceDate" @change="onInvoiceDateChange(); clearError('invoice_date')" class="form-control" :class="{ 'is-invalid': clientErrors.invoice_date }">
                                <small style="color:var(--text-secondary); font-size:11.5px;">Tgl pengakuan hutang dagang</small>
                                <template x-if="clientErrors.invoice_date">
                                    <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                        <i class="fa-solid fa-circle-exclamation"></i>
                                        <span x-text="clientErrors.invoice_date"></span>
                                    </div>
                                </template>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Tanggal Jatuh Tempo <span style="color:#ef4444; font-weight:700;">*</span></label>
                                <input type="date" name="due_date" x-model="dueDate" @change="clearError('due_date')" class="form-control" :class="{ 'is-invalid': clientErrors.due_date }">
                                <small style="color:var(--text-secondary); font-size:11.5px;">Batas akhir pelunasan tagihan</small>
                                <template x-if="clientErrors.due_date">
                                    <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                        <i class="fa-solid fa-circle-exclamation"></i>
                                        <span x-text="clientErrors.due_date"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="form-row form-row-2">
                            <div class="form-group">
                                <label class="form-label">No. Faktur / Nota Supplier</label>
                                <input type="text" name="supplier_invoice_number" x-model="supplierInvoiceNumber" class="form-control" placeholder="No. invoice resmi vendor">
                                <small style="color:var(--text-secondary); font-size:11.5px;">Nomor referensi faktur fisik vendor</small>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Tarif PPN (%)</label>
                                <input type="number" name="invoice_tax_rate" x-model.number="taxRate" class="form-control" step="0.01" min="0" max="100">
                                <small style="color:var(--text-secondary); font-size:11.5px;">Diambil otomatis dari tarif pajak PO</small>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <x-form-actions
            :cancel-url="route('purchase.goods-receipts.index')">
            <x-slot:submitButton>
                <button type="submit" 
                        class="btn btn-primary inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold rounded-lg text-white shadow-xs">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Draft Penerimaan</span>
                </button>
            </x-slot:submitButton>
        </x-form-actions>
    </form>
</div>
@endsection

@push('scripts')
<script>
const confirmedPos = @json($confirmedPos->keyBy('id'));
const initialPoId = "{{ $selectedPoId ?? '' }}";

function parseTermDays(term) {
    if (typeof term === 'number') return term;
    if (!term) return 30;
    if (String(term).toUpperCase().trim() === 'COD') return 0;
    const match = String(term).match(/\d+/);
    return match ? parseInt(match[0], 10) : 30;
}

function grnForm() {
    return {
        selectedPoId: initialPoId,
        selectedPo: null,
        headerWarehouseId: @json((string)(old('warehouse_id', ''))),
        warehouses: @json($warehouses->keyBy('id')),
        rows: [],
        nextUid: 1,
        autoGenerateInvoice: {{ old('auto_generate_invoice') ? 'true' : 'false' }},
        supplierInvoiceNumber: @json(old('supplier_invoice_number', '')),
        receivedDate: "{{ old('received_date', date('Y-m-d')) }}",
        invoiceDate: "{{ old('invoice_date', date('Y-m-d')) }}",
        dueDate: "{{ old('due_date', '') }}",
        taxRate: 11,
        paymentTerm: 30,
        clientErrors: {},

        clearError(key) {
            if (this.clientErrors[key]) {
                const copy = { ...this.clientErrors };
                delete copy[key];
                this.clientErrors = copy;
            }
        },

        get isAssetPo() {
            if (!this.selectedPo) return false;
            if (this.selectedPo.type === 'asset') return true;
            return Array.isArray(this.selectedPo.items) && this.selectedPo.items.some(it => Boolean(it.fixed_asset_id));
        },

        get selectedWarehouseName() {
            if (this.headerWarehouseId && this.warehouses[this.headerWarehouseId]) {
                const wh = this.warehouses[this.headerWarehouseId];
                return wh.name + ' (' + wh.code + ')';
            }
            return '-- Belum Dipilih --';
        },

        onWarehouseHeaderChange(whId) {
            this.headerWarehouseId = whId ? String(whId) : '';
            this.clearError('warehouse_id');
        },

        init() {
            if (this.selectedPoId) {
                this.onPoChange();
            }
        },

        onPoChange() {
            if (!this.selectedPoId || !confirmedPos[this.selectedPoId]) {
                this.selectedPo = null;
                this.rows = [];
                return;
            }

            this.selectedPo = confirmedPos[this.selectedPoId];
            if (this.isAssetPo) {
                this.headerWarehouseId = '';
                this.clearError('warehouse_id');
            }
            this.taxRate = parseFloat(this.selectedPo.tax_rate) || 0;
            const supp = this.selectedPo.supplier;
            this.paymentTerm = supp ? (supp.payment_term_days ?? parseTermDays(supp.payment_term)) : 30;

            if (!this.dueDate) {
                this.calculateDueDate();
            }

            this.rows = [];

            this.selectedPo.items.forEach(item => {
                const alreadyArrived = (item.qty_received || 0) + (item.qty_rejected || 0);
                const remaining = Math.max(0, item.qty_ordered - alreadyArrived);
                this.rows.push({
                    uid: this.nextUid++,
                    purchase_order_item_id: item.id,
                    product_name: item.product ? item.product.name : (item.fixed_asset ? item.fixed_asset.name : 'Item #' + item.id),
                    product_sku: item.product ? item.product.sku : (item.fixed_asset ? (item.fixed_asset.asset_code || '') : ''),
                    unit: item.product ? item.product.unit : 'unit',
                    qty_ordered: item.qty_ordered,
                    qty_already_received: item.qty_received || 0,
                    qty_already_rejected: item.qty_rejected || 0,
                    qty_already_arrived: alreadyArrived,
                    qty_remaining: remaining,
                    qty_physical: remaining, // Datang fisik default = sisa PO
                    qty_rejected: 0,         // Rusak default = 0
                    shortage_reason: 'none',
                    condition: 'Good',
                });
            });
        },

        rowGoodQty(row) {
            const physical = Math.max(0, Number(row.qty_physical) || 0);
            const rejected = Math.max(0, Number(row.qty_rejected) || 0);
            return Math.max(0, physical - rejected);
        },

        onQtyChange(row) {
            this.clearError('items_general');
            const physical = Number(row.qty_physical) || 0;
            const rejected = Number(row.qty_rejected) || 0;
            
            if (rejected > 0) {
                row.shortage_reason = 'damaged_in_transit';
                row.condition = 'Damaged';
            } else if (physical < row.qty_remaining) {
                row.shortage_reason = 'not_shipped';
                row.condition = 'Good';
            } else {
                row.shortage_reason = 'none';
                row.condition = 'Good';
            }
        },

        onToggleAutoInvoice() {
            if (this.autoGenerateInvoice) {
                if (!this.invoiceDate) this.invoiceDate = this.receivedDate;
                this.calculateDueDate();
            }
        },

        onInvoiceDateChange() {
            this.calculateDueDate();
        },

        calculateDueDate() {
            if (!this.invoiceDate) return;
            const d = new Date(this.invoiceDate);
            if (isNaN(d.getTime())) return;
            const term = parseInt(this.paymentTerm) || 0;
            d.setDate(d.getDate() + term);
            const yyyy = d.getFullYear();
            const mm = String(d.getMonth() + 1).padStart(2, '0');
            const dd = String(d.getDate()).padStart(2, '0');
            this.dueDate = `${yyyy}-${mm}-${dd}`;
        },

        get totalPhysicalQty() {
            return this.rows.reduce((sum, r) => sum + (Number(r.qty_physical) || 0), 0);
        },

        get totalRejectedQty() {
            return this.rows.reduce((sum, r) => sum + (Number(r.qty_rejected) || 0), 0);
        },

        get totalAcceptedQty() {
            return this.rows.reduce((sum, r) => sum + this.rowGoodQty(r), 0);
        },

        get itemStats() {
            if (!this.selectedPo) return [];
            return this.selectedPo.items.map(item => {
                const alreadyArrived = (item.qty_received || 0) + (item.qty_rejected || 0);
                const remaining = Math.max(0, item.qty_ordered - alreadyArrived);
                const itemRows = this.rows.filter(r => r.purchase_order_item_id === item.id);
                const physical = itemRows.reduce((s, r) => s + (Number(r.qty_physical) || 0), 0);
                const rejected = itemRows.reduce((s, r) => s + (Number(r.qty_rejected) || 0), 0);
                const good = itemRows.reduce((s, r) => s + this.rowGoodQty(r), 0);
                const hasInvalidReject = itemRows.some(r => Number(r.qty_rejected) > Number(r.qty_physical));

                return {
                    id: item.id,
                    name: item.product ? item.product.name : (item.fixed_asset ? item.fixed_asset.name : 'Item #' + item.id),
                    remaining: remaining,
                    physical: physical,
                    good: good,
                    rejected: rejected,
                    hasInvalidReject: hasInvalidReject,
                };
            });
        },

        get hasExceededAllocation() {
            return this.itemStats.some(stat => stat.physical > stat.remaining);
        },

        get hasInvalidRejection() {
            return this.itemStats.some(stat => stat.hasInvalidReject);
        },

        validateForm(e) {
            const errors = {};
            const form = this.$refs.grnForm;
            const receivedDate = form?.querySelector("[name='received_date']")?.value?.trim() || '';

            if (!this.selectedPo) {
                errors.purchase_order_id = 'Purchase Order (PO) wajib dipilih.';
            }
            if (!this.isAssetPo && !this.headerWarehouseId) {
                errors.warehouse_id = 'Gudang penerimaan wajib dipilih.';
            }
            if (!receivedDate) {
                errors.received_date = 'Tanggal diterima wajib diisi.';
            }
            if (this.selectedPo) {
                if (this.hasInvalidRejection) {
                    errors.items_general = 'Ada baris dengan Qty Rusak yang melebihi Qty Datang Fisik. Mohon periksa kembali.';
                } else if (this.hasExceededAllocation) {
                    errors.items_general = 'Ada item yang total penerimaan fisiknya melebihi sisa PO. Mohon periksa kembali.';
                } else if (this.totalPhysicalQty <= 0) {
                    errors.items_general = 'Isi minimal satu qty fisik barang yang datang.';
                }
            }
            if (this.autoGenerateInvoice) {
                const invDate = form?.querySelector("[name='invoice_date']")?.value?.trim() || this.invoiceDate;
                const dDate = form?.querySelector("[name='due_date']")?.value?.trim() || this.dueDate;
                if (!invDate) {
                    errors.invoice_date = 'Tanggal faktur wajib diisi.';
                }
                if (!dDate) {
                    errors.due_date = 'Tanggal jatuh tempo wajib diisi.';
                } else if (invDate && dDate < invDate) {
                    errors.due_date = 'Tanggal jatuh tempo harus sama atau setelah tanggal faktur.';
                }
            }

            this.clientErrors = errors;
            if (Object.keys(errors).length > 0) {
                e.preventDefault();
                return false;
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
            window.location.href = "{{ route('purchase.goods-receipts.index') }}";
        });
    } else {
        alert('Interface Akuntansi belum diatur (' + missingList + '). Silakan atur terlebih dahulu di menu Interface Akuntansi.');
        window.location.href = "{{ route('purchase.goods-receipts.index') }}";
    }
});
@endif
</script>
@endpush
