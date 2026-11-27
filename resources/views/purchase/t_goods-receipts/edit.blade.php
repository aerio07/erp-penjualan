@extends('layouts.app')
@section('title', 'Edit Draft Penerimaan Barang - ' . $goodsReceipt->receipt_number)
@section('page-title', 'Edit Draft Penerimaan Barang')

@section('content')
<div class="animate-in" x-data="grnEditForm()">
    <x-page-header 
        title="Edit Penerimaan Barang #{{ $goodsReceipt->receipt_number }}" 
        subtitle="Perbarui kuantiti fisik datang, barang rusak, atau gudang penerimaan untuk draft dokumen ini."
        :back-url="route('purchase.goods-receipts.index')"
    />

    <form method="POST" action="{{ route('purchase.goods-receipts.update', $goodsReceipt) }}" x-ref="grnForm" novalidate @submit="validateForm($event)" @change="if($event.target.name) clearError($event.target.name)" @input="if($event.target.name) clearError($event.target.name)">
        @csrf
        @method('PUT')

        {{-- Header Info --}}
        <div class="grid grid-3" style="margin-bottom:20px;">
            <div class="card" style="grid-column:span 2;">
                <div class="card-header"><h3>Informasi Surat Jalan / Penerimaan</h3></div>
                <div class="card-body">
                    <div class="form-row form-row-4">
                        <div class="form-group">
                            <label class="form-label">Purchase Order</label>
                            <input type="text" class="form-control" value="{{ $goodsReceipt->purchaseOrder->po_number }}" readonly style="background:#f1f5f9; cursor:not-allowed; font-weight:600;">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Supplier <span class="text-xs text-slate-400 font-normal lowercase">(otomatis PO)</span></label>
                            <input type="text" class="form-control" value="{{ $goodsReceipt->purchaseOrder->supplier->name ?? '-' }} ({{ $goodsReceipt->purchaseOrder->supplier->code ?? '-' }})" readonly style="background:#f1f5f9; cursor:not-allowed; font-weight:600;">
                        </div>

                        @if(!($goodsReceipt->purchaseOrder?->isAsset()))
                        <div class="form-group">
                            <label class="form-label">Gudang Penerimaan <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <x-searchable-select 
                                name="warehouse_id" 
                                :options="$warehouses->map(fn($wh) => ['id' => $wh->id, 'name' => $wh->name . ' (' . $wh->code . ')'])" 
                                :value="old('warehouse_id', $goodsReceipt->warehouse_id)" 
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
                        @endif

                        <div class="form-group">
                            <label class="form-label">Tanggal Diterima <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <input type="date" name="received_date" value="{{ old('received_date', $goodsReceipt->received_date?->format('Y-m-d') ?? date('Y-m-d')) }}" class="form-control {{ $errors->has('received_date') ? 'is-invalid' : '' }}" :class="{ 'is-invalid': clientErrors.received_date }">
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
                        <textarea name="notes" class="form-control" rows="2" placeholder="Contoh: No. SJ: SJ-SUP-9981, Driver: Pak Budi (B 1234 CD)...">{{ old('notes', $goodsReceipt->notes) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- PO Overview Card --}}
            <div class="card">
                <div class="card-header"><h3>Ringkasan Penerimaan</h3></div>
                <div class="card-body">
                    <div style="display:flex; flex-direction:column; gap:12px; font-size:14px;">
                        <div>
                            <div style="font-size:12px; color:var(--text-secondary);">Supplier</div>
                            <div style="font-weight:600;">{{ $goodsReceipt->purchaseOrder->supplier->name ?? '-' }}</div>
                        </div>
                        @if(!($goodsReceipt->purchaseOrder?->isAsset()))
                        <div>
                            <div style="font-size:12px; color:var(--text-secondary);">Gudang Penerimaan</div>
                            <div style="font-weight:600; color:var(--primary);">
                                <i class="fa-solid fa-warehouse"></i> <span x-text="selectedWarehouseName"></span>
                            </div>
                        </div>
                        @endif
                        @if($goodsReceipt->purchaseOrder->ship_to)
                        <div style="font-size:12px; color:var(--text-secondary); background:#f8fafc; padding:8px 10px; border-radius:6px;">
                            <i class="fa-solid fa-truck-ramp-box text-primary"></i> <strong>Ship To:</strong> {{ $goodsReceipt->purchaseOrder->ship_to }}
                        </div>
                        @endif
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
                </div>
            </div>
        </div>

        {{-- Items Table --}}
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <h3>Item Barang Diterima</h3>
                    <p style="font-size:13px; color:var(--text-secondary); margin:0;">
                        Sesuaikan <strong>Qty Datang</strong> dan <strong>Qty Rusak</strong>.
                    </p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="erp-table" style="min-width: 1050px;">
                    <thead>
                        <tr>
                            <th style="min-width:180px;">Produk</th>
                            <th style="text-align:center; width:80px;">Dipesan</th>
                            <th style="text-align:center; width:90px;">Tiba di LPB Lain</th>
                            <th style="text-align:center; width:85px;">Maksimal</th>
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
                                <td style="text-align:center; color:var(--text-secondary);" x-text="row.other_arrived"></td>
                                <td style="text-align:center;">
                                    <span class="badge badge-pending" x-text="row.max_available"></span>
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
                            <strong x-text="itemStat.name"></strong> — Datang Fisik: <span style="font-weight:600;" x-text="itemStat.physical"></span> / Batas Tersedia: <span x-text="itemStat.maxAvailable"></span>
                            <span style="color:var(--text-secondary); margin-left:8px;" x-text="'(Baik: ' + itemStat.good + ' masuk stok, Rusak: ' + itemStat.rejected + ' diretur)'"></span>
                        </span>
                        <span>
                            <template x-if="itemStat.physical > itemStat.maxAvailable">
                                <span style="color:var(--danger); font-weight:600;">
                                    <i class="fa-solid fa-circle-exclamation"></i> Melebihi alokasi (+<span x-text="itemStat.physical - itemStat.maxAvailable"></span>)
                                </span>
                            </template>
                            <template x-if="itemStat.hasInvalidReject">
                                <span style="color:var(--danger); font-weight:600; margin-left:8px;">
                                    <i class="fa-solid fa-circle-xmark"></i> Qty rusak melebihi fisik datang
                                </span>
                            </template>
                            <template x-if="itemStat.physical <= itemStat.maxAvailable && itemStat.physical > 0 && !itemStat.hasInvalidReject">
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
        <div class="card" style="margin-bottom:20px; border-left: 4px solid var(--primary);">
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
                            <strong>Alur Bertahap (Default):</strong> Tagihan supplier (Purchase Invoice) dapat diterbitkan nanti terpisah oleh bagian Finance.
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
                    <span>Simpan Perubahan</span>
                </button>
            </x-slot:submitButton>
        </x-form-actions>
    </form>
</div>
@endsection

@push('scripts')
@php
    $po = $goodsReceipt->purchaseOrder;
    $initialRows = [];
    foreach ($po->items as $poItem) {
        $existingGrnItem = $goodsReceipt->items->firstWhere('purchase_order_item_id', $poItem->id);
        
        // Hitung yang tiba di LPB lain
        $otherArrived = $poItem->goodsReceiptItems
            ->where('goods_receipt_id', '!=', $goodsReceipt->id)
            ->sum(fn($i) => ($i->qty_received + $i->qty_rejected));
        
        $maxAvailable = max(0, $poItem->qty_ordered - $otherArrived);
        
        $currentPhysical = $existingGrnItem ? ($existingGrnItem->qty_received + $existingGrnItem->qty_rejected) : 0;
        $currentRejected = $existingGrnItem ? $existingGrnItem->qty_rejected : 0;

        $initialRows[] = [
            'uid'                    => $poItem->id,
            'purchase_order_item_id' => $poItem->id,
            'product_name'           => $poItem->product ? $poItem->product->name : ($poItem->fixedAsset ? $poItem->fixedAsset->name : 'Item #' . $poItem->id),
            'product_sku'            => $poItem->product ? $poItem->product->sku : ($poItem->fixedAsset ? $poItem->fixedAsset->asset_code : ''),
            'unit'                   => $poItem->product ? $poItem->product->unit : 'unit',
            'qty_ordered'            => $poItem->qty_ordered,
            'other_arrived'          => $otherArrived,
            'max_available'          => $maxAvailable,
            'qty_physical'           => $currentPhysical,
            'qty_rejected'           => $currentRejected,
            'shortage_reason'        => $existingGrnItem->shortage_reason ?? 'none',
            'condition'              => $existingGrnItem->condition ?? 'Good',
        ];
    }
    $supp = $po->supplier;
    $paymentTerm = $supp ? ($supp->payment_term_days ?? (is_numeric($supp->payment_term) ? (int)$supp->payment_term : 30)) : 30;
@endphp
<script>
function grnEditForm() {
    return {
        isAssetPo: @json($goodsReceipt->purchaseOrder?->isAsset() ?? false),
        headerWarehouseId: @json((string)(old('warehouse_id', $goodsReceipt->warehouse_id))),
        warehouses: @json($warehouses->keyBy('id')),
        rows: @json($initialRows),
        autoGenerateInvoice: {{ old('auto_generate_invoice', $goodsReceipt->auto_generate_invoice) ? 'true' : 'false' }},
        supplierInvoiceNumber: @json(old('supplier_invoice_number', $goodsReceipt->supplier_invoice_number ?? '')),
        receivedDate: "{{ old('received_date', $goodsReceipt->received_date?->format('Y-m-d') ?? date('Y-m-d')) }}",
        invoiceDate: "{{ old('invoice_date', $goodsReceipt->invoice_date?->format('Y-m-d') ?? ($goodsReceipt->received_date?->format('Y-m-d') ?? date('Y-m-d'))) }}",
        dueDate: "{{ old('due_date', $goodsReceipt->due_date?->format('Y-m-d') ?? '') }}",
        taxRate: {{ old('invoice_tax_rate', $goodsReceipt->invoice_tax_rate ?? ($goodsReceipt->purchaseOrder->tax_rate ?? 11)) }},
        paymentTerm: {{ $paymentTerm }},
        clientErrors: {},

        clearError(key) {
            if (this.clientErrors[key]) {
                const copy = { ...this.clientErrors };
                delete copy[key];
                this.clientErrors = copy;
            }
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
            } else if (physical < row.max_available) {
                row.shortage_reason = 'not_shipped';
                row.condition = 'Good';
            } else {
                row.shortage_reason = 'none';
                row.condition = 'Good';
            }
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
            return this.rows.map(item => {
                const physical = Number(item.qty_physical) || 0;
                const rejected = Number(item.qty_rejected) || 0;
                const good = this.rowGoodQty(item);
                const hasInvalidReject = rejected > physical;

                return {
                    id: item.purchase_order_item_id,
                    name: item.product_name,
                    maxAvailable: item.max_available,
                    physical: physical,
                    good: good,
                    rejected: rejected,
                    hasInvalidReject: hasInvalidReject,
                };
            });
        },

        get hasExceededAllocation() {
            return this.itemStats.some(stat => stat.physical > stat.maxAvailable);
        },

        get hasInvalidRejection() {
            return this.itemStats.some(stat => stat.hasInvalidReject);
        },

        validateForm(e) {
            const errors = {};
            const form = this.$refs.grnForm;
            const receivedDate = form?.querySelector("[name='received_date']")?.value?.trim() || '';

            if (!this.isAssetPo && !this.headerWarehouseId) {
                errors.warehouse_id = 'Gudang penerimaan wajib dipilih.';
            }
            if (!receivedDate) {
                errors.received_date = 'Tanggal diterima wajib diisi.';
            }
            if (this.hasInvalidRejection) {
                errors.items_general = 'Ada baris dengan Qty Rusak yang melebihi Qty Datang Fisik. Mohon periksa kembali.';
            } else if (this.hasExceededAllocation) {
                errors.items_general = 'Ada item yang total penerimaan fisiknya melebihi sisa PO. Mohon periksa kembali.';
            } else if (this.totalPhysicalQty <= 0) {
                errors.items_general = 'Isi minimal satu qty fisik barang yang datang.';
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
</script>
@endpush
