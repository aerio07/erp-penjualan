@extends('layouts.app')
@section('title', 'Terbitkan Faktur Pembelian (1 LPB = 1 Faktur)')
@section('page-title', 'Terbitkan Faktur Pembelian')

@section('content')
<div class="animate-in" x-data="invForm()">
    <x-page-header 
        title="Terbitkan Faktur Pembelian" 
        subtitle="Pilih Purchase Order lalu pilih 1 Laporan Penerimaan Barang (LPB) — seluruh qty diterima di LPB tersebut akan langsung ditagihkan penuh."
        :back-url="route('purchase.invoices.index')"
    />

    <form method="POST" action="{{ route('purchase.invoices.store') }}" x-ref="invForm" novalidate @submit="validateForm($event)" @change="if($event.target.name) clearError($event.target.name)" @input="if($event.target.name) clearError($event.target.name)">
        @csrf

        <div class="grid grid-3" style="margin-bottom:20px;">
            {{-- Form Header --}}
            <div class="card" style="grid-column:span 2;">
                <div class="card-header"><h3>Informasi Faktur / Invoice</h3></div>
                <div class="card-body">
                    <div class="form-row form-row-2">
                        <div class="form-group">
                            <label class="form-label">Purchase Order <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <x-searchable-select 
                                name="purchase_order_id" 
                                :options="$orders->map(fn($po) => ['id' => $po->id, 'name' => $po->po_number . ' - ' . $po->supplier->name . ' (Status: ' . $po->status_label . ')'])" 
                                placeholder="-- Pilih Purchase Order --" 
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
                            <label class="form-label">Laporan Penerimaan Barang (LPB) <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <select name="goods_receipt_id" class="form-control" :class="{ 'is-invalid': clientErrors.goods_receipt_id }" x-model="selectedGrnId" @change="clearError('goods_receipt_id'); onGrnChange()" :disabled="!selectedPoId">
                                <option value="">-- Pilih LPB --</option>
                                <template x-for="grn in availableGrns" :key="grn.id">
                                    <option :value="grn.id" x-text="grn.display_label"></option>
                                </template>
                            </select>
                            <template x-if="clientErrors.goods_receipt_id">
                                <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span x-text="clientErrors.goods_receipt_id"></span>
                                </div>
                            </template>
                            <template x-if="selectedPoId && availableGrns.length === 0">
                                <div style="color:var(--warning); font-size:12px; margin-top:4px; font-weight:600;">
                                    <i class="fa-solid fa-triangle-exclamation"></i> Semua LPB pada PO ini sudah pernah di-invoice.
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="form-row form-row-2">
                        <div class="form-group">
                            <label class="form-label">Tanggal Invoice <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <input type="date" name="invoice_date" x-model="invoiceDate" @change="calculateDueDate(); clearError('invoice_date')" class="form-control" :class="{ 'is-invalid': clientErrors.invoice_date }">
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
                            <template x-if="clientErrors.due_date">
                                <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span x-text="clientErrors.due_date"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="form-row form-row-3">
                        <div class="form-group">
                            <label class="form-label">No. Faktur Pembelian / PI <span style="font-size:11px; color:var(--text-secondary); font-weight:500;">(Otomatis)</span></label>
                            <input type="text" value="{{ $nextInvoiceNumber ?? 'Auto-generate' }}" class="form-control" readonly disabled style="background:#f8fafc; color:#334155; font-weight:600; cursor:not-allowed;">
                            <small style="color:var(--text-secondary); font-size:11.5px;">Nomor transaksi PI digenerate otomatis urut oleh sistem.</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label">No. Faktur / Nota dari Supplier <span style="font-size:11px; color:var(--text-secondary); font-weight:500;">(Opsional)</span></label>
                            <input type="text" name="supplier_invoice_number" value="{{ old('supplier_invoice_number') }}" class="form-control" placeholder="Contoh: INV/SUP/2026/001">
                            <small style="color:var(--text-secondary); font-size:11.5px;">Nomor referensi faktur fisik dari vendor (ketik manual jika ada).</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Tarif PPN (%) <span style="color:#ef4444; font-weight:700;">*</span></label>
                            <input type="number" name="tax_rate" x-model.number="taxRate" @input="clearError('tax_rate')" class="form-control" :class="{ 'is-invalid': clientErrors.tax_rate }" step="0.01" min="0" max="100">
                            <template x-if="clientErrors.tax_rate">
                                <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span x-text="clientErrors.tax_rate"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" class="form-control" rows="1" placeholder="Catatan invoice...">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Summary Card --}}
            <div class="card">
                <div class="card-header"><h3>Ringkasan Invoice</h3></div>
                <div class="card-body">
                    <template x-if="selectedGrn">
                        <div style="display:flex; flex-direction:column; gap:12px; font-size:14px;">
                            <div>
                                <div style="font-size:12px; color:var(--text-secondary);">Supplier</div>
                                <div style="font-weight:600;" x-text="selectedPoData ? selectedPoData.supplier.name : '-'"></div>
                            </div>
                            <hr style="border:none; border-top:1px solid var(--border);">
                            <div style="display:flex; justify-content:space-between;">
                                <span style="color:var(--text-secondary);">Subtotal Item LPB</span>
                                <span style="font-weight:600;" x-text="'Rp ' + formatNum(grossSubtotal)"></span>
                            </div>
                            <template x-if="itemDiscountTotal > 0">
                                <div style="display:flex; justify-content:space-between; color:var(--danger);">
                                    <span>Diskon Item</span>
                                    <span style="font-weight:600;" x-text="'- Rp ' + formatNum(itemDiscountTotal)"></span>
                                </div>
                            </template>
                            <template x-if="proratedDiscount > 0">
                                <div style="display:flex; justify-content:space-between; color:var(--danger);">
                                    <span>Prorasi Diskon Header PO</span>
                                    <span style="font-weight:600;" x-text="'- Rp ' + formatNum(proratedDiscount)"></span>
                                </div>
                            </template>
                            <div style="display:flex; justify-content:space-between;">
                                <span style="color:var(--text-secondary);">DPP (Dasar Pengenaan Pajak)</span>
                                <span style="font-weight:600;" x-text="'Rp ' + formatNum(dpp)"></span>
                            </div>
                            <div style="display:flex; justify-content:space-between;">
                                <span style="color:var(--text-secondary);">PPN (<span x-text="taxRate"></span>%)</span>
                                <span style="font-weight:600;" x-text="'Rp ' + formatNum(taxAmount)"></span>
                            </div>
                            <hr style="border:none; border-top:1px solid var(--border);">
                            <div style="display:flex; justify-content:space-between; font-size:16px; font-weight:700;">
                                <span>Total Tagihan Invoice</span>
                                <span style="color:var(--primary);" x-text="'Rp ' + formatNum(totalAmount)"></span>
                            </div>
                            <div x-show="totalReturnedQty > 0" style="padding:10px; background:#fef2f2; border-radius:8px; border:1px solid #fecaca; font-size:12px; color:#991b1b; margin-top:8px;">
                                <i class="fa-solid fa-rotate-left"></i> <strong>Penyesuaian Retur:</strong> Sebanyak <span style="font-weight:700;" x-text="totalReturnedQty"></span> unit telah diretur ke supplier sebelum invoice diterbitkan. Invoice hanya menagih barang bersih (<span style="font-weight:700;" x-text="totalQty"></span> unit).
                            </div>
                            <div x-show="totalReturnedQty === 0" style="padding:10px; background:#f0fdf4; border-radius:8px; border:1px solid #bbf7d0; font-size:12.5px; color:#166534; margin-top:8px;">
                                <i class="fa-solid fa-shield-halved"></i> <strong>1 LPB = 1 Invoice:</strong> Menagih penuh <span x-text="totalQty"></span> unit dari LPB <span x-text="selectedGrn.receipt_number"></span>.
                            </div>
                        </div>
                    </template>
                    <template x-if="!selectedGrn">
                        <div style="text-align:center; padding:24px 0; color:var(--text-secondary); font-size:13px;">
                            <i class="fa-solid fa-file-invoice-dollar" style="font-size:28px; margin-bottom:8px; display:block; opacity:0.4;"></i>
                            Pilih Purchase Order dan LPB terlebih dahulu
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Detail Item dari LPB (read-only) --}}
        <div class="card" style="margin-bottom:20px;" x-show="selectedGrn">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3>Rincian Item dari LPB</h3>
                <template x-if="totalReturnedQty > 0">
                    <span class="badge" style="background:#fef2f2; color:#b91c1c; font-size:11px; padding:4px 8px;">
                        <i class="fa-solid fa-rotate-left"></i> Total Diretur: <span x-text="totalReturnedQty"></span> unit
                    </span>
                </template>
            </div>
            <div class="table-responsive">
                <table class="erp-table" style="min-width: 900px;">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th style="text-align:center; width:90px;">Dipesan (PO)</th>
                            <th style="text-align:center; width:95px;">Diterima (LPB)</th>
                            <th style="text-align:center; width:85px; color:#dc2626;">Diretur</th>
                            <th style="text-align:center; width:110px; background:rgba(16, 185, 129, 0.08);">Ditagih (Net)</th>
                            <th style="text-align:right; width:130px;">Harga Satuan</th>
                            <th style="text-align:center; width:80px;">Diskon</th>
                            <th style="text-align:right; width:140px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in grnItems" :key="item.grn_item_id">
                            <tr>
                                <td>
                                    <div style="font-weight:600;" x-text="item.product_name"></div>
                                    <div style="font-size:12px; color:var(--text-secondary);" x-text="item.product_sku"></div>
                                </td>
                                <td style="text-align:center;" x-text="item.qty_ordered + ' ' + item.product_unit"></td>
                                <td style="text-align:center;" x-text="item.qty_received + ' ' + item.product_unit"></td>
                                <td style="text-align:center; font-weight:600; color:#dc2626;" x-text="item.qty_returned > 0 ? '-' + item.qty_returned : '-'"></td>
                                <td style="text-align:center; background:rgba(16, 185, 129, 0.05);">
                                    <span class="badge badge-done" style="font-weight:700;" x-text="item.qty_invoiced + ' ' + item.product_unit"></span>
                                </td>
                                <td style="text-align:right;" x-text="'Rp ' + formatNum(item.unit_price)"></td>
                                <td style="text-align:center;" x-text="item.discount_percent > 0 ? item.discount_percent + '%' : '-'"></td>
                                <td style="text-align:right; font-weight:600; color:var(--primary);" x-text="'Rp ' + formatNum(item.line_subtotal)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <x-form-actions 
            :cancel-url="route('purchase.invoices.index')" 
            submit-label="Simpan sebagai Draft Faktur" 
        />
    </form>
</div>
@endsection

@push('scripts')
<script>
const ordersData = @json($ordersData);
const receiptsData = @json($availableReceipts->keyBy('id'));
const initialPoId = "{{ $selectedPoId ?? '' }}";
const initialGrnId = "{{ $selectedGrnId ?? '' }}";

function parseTermDays(term) {
    if (typeof term === 'number') return term;
    if (!term) return 30;
    if (String(term).toUpperCase().trim() === 'COD') return 0;
    const match = String(term).match(/\d+/);
    return match ? parseInt(match[0], 10) : 30;
}

function invForm() {
    return {
        selectedPoId: initialPoId,
        selectedGrnId: initialGrnId,
        selectedPoData: null,
        selectedGrn: null,
        availableGrns: [],
        grnItems: [],
        taxRate: 11,
        invoiceDate: "{{ old('invoice_date', date('Y-m-d')) }}",
        dueDate: "{{ old('due_date', date('Y-m-d', strtotime('+30 days'))) }}",
        paymentTerm: 30,
        paymentTermLabel: 'NET 30',
        clientErrors: {},

        clearError(key) {
            if (this.clientErrors[key]) {
                const copy = { ...this.clientErrors };
                delete copy[key];
                this.clientErrors = copy;
            }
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

        init() {
            if (this.selectedPoId) {
                const savedGrnId = this.selectedGrnId;
                this.onPoChange();
                if (savedGrnId) {
                    this.selectedGrnId = savedGrnId;
                    this.onGrnChange();
                }
            }
        },

        onPoChange() {
            this.selectedGrnId = '';
            this.selectedGrn = null;
            this.grnItems = [];

            if (!this.selectedPoId || !ordersData[this.selectedPoId]) {
                this.selectedPoData = null;
                this.availableGrns = [];
                return;
            }
            this.selectedPoData = ordersData[this.selectedPoId];
            this.taxRate = parseFloat(this.selectedPoData.tax_rate) || 11;
            const supp = this.selectedPoData.supplier;
            this.paymentTerm = supp ? (supp.payment_term_days ?? parseTermDays(supp.payment_term)) : 30;
            this.paymentTermLabel = supp ? (supp.payment_term || (this.paymentTerm + ' hari')) : 'NET 30';
            this.calculateDueDate();

            // Bangun daftar LPB yang belum diinvoice dari data server
            this.availableGrns = Object.values(receiptsData)
                .filter(grn => String(grn.purchase_order_id) === String(this.selectedPoId))
                .map(grn => {
                    const totalReceived = (grn.items || []).reduce((s, it) => s + (Number(it.qty_received) || 0), 0);
                    const totalReturned = (grn.items || []).reduce((s, it) => s + (Number(it.qty_returned_completed_accepted) || 0), 0);
                    const totalQty = Math.max(0, totalReceived - totalReturned);
                    const tgl = grn.received_date ? String(grn.received_date).substring(0, 10) : '-';
                    const retInfo = totalReturned > 0 ? ` (Retur: ${totalReturned} unit)` : '';
                    return {
                        ...grn,
                        total_qty: totalQty,
                        total_returned: totalReturned,
                        display_label: `${grn.receipt_number} · Tgl: ${tgl}${retInfo}`
                    };
                });
        },

        onGrnChange() {
            if (!this.selectedGrnId || !receiptsData[this.selectedGrnId]) {
                this.selectedGrn = null;
                this.grnItems = [];
                return;
            }
            this.selectedGrn = receiptsData[this.selectedGrnId];

            // Bangun data item dari LPB yang dipilih (kurangi retur completed jika ada)
            this.grnItems = (this.selectedGrn.items || []).map(grnItem => {
                const poItem = grnItem.purchase_order_item || {};
                const product = poItem.product || {};
                const fixedAsset = poItem.fixed_asset || {};
                const qtyReceived = Number(grnItem.qty_received) || 0;
                const qtyReturned = Number(grnItem.qty_returned_completed_accepted) || 0;
                const qtyInvoiced = Math.max(0, qtyReceived - qtyReturned);
                const unitPrice = Number(poItem.unit_price) || 0;
                const discountPercent = Number(poItem.discount_percent) || 0;
                const lineBase = qtyInvoiced * unitPrice;
                const lineDisc = lineBase * (discountPercent / 100);

                return {
                    grn_item_id: grnItem.id,
                    product_name: product.name || fixedAsset.name || 'Item #' + grnItem.id,
                    product_sku: product.sku || fixedAsset.asset_code || '',
                    product_unit: product.unit || 'unit',
                    qty_ordered: poItem.qty_ordered || 0,
                    qty_received: qtyReceived,
                    qty_returned: qtyReturned,
                    qty_invoiced: qtyInvoiced,
                    unit_price: unitPrice,
                    discount_percent: discountPercent,
                    line_subtotal: lineBase - lineDisc,
                };
            }).filter(it => it.qty_invoiced > 0);
        },

        get totalQty() {
            return this.grnItems.reduce((s, it) => s + it.qty_invoiced, 0);
        },

        get totalReturnedQty() {
            return (this.selectedGrn?.items || []).reduce((s, it) => s + (Number(it.qty_returned_completed_accepted) || 0), 0);
        },

        get rawSubtotal() {
            return this.grnItems.reduce((s, it) => s + it.line_subtotal, 0);
        },

        get grossSubtotal() {
            return this.grnItems.reduce((s, it) => s + (it.qty_invoiced * it.unit_price), 0);
        },

        get itemDiscountTotal() {
            return this.grnItems.reduce((s, it) => s + (it.qty_invoiced * it.unit_price * (it.discount_percent / 100)), 0);
        },

        get isLastGrn() {
            if (!this.selectedPoId || !this.selectedGrnId) return false;
            const otherGrns = this.availableGrns.filter(g => String(g.id) !== String(this.selectedGrnId));
            if (otherGrns.length !== 0 || !this.selectedPoData) return false;

            const poFullyReceived = (this.selectedPoData.items || []).every(item => {
                const received = Number(item.qty_received) || 0;
                const rejected = Number(item.qty_rejected) || 0;
                const ordered = Number(item.qty_ordered) || 0;
                return (received + rejected) >= ordered;
            });
            const status = String(this.selectedPoData.status || '').toLowerCase();
            const totalPoSubtotal = this.totalPoSubtotal;

            // Harus sama dengan PurchaseInvoiceService::createFromGoodsReceipt()
            // agar preview nominal sebelum save konsisten dengan nominal invoice tersimpan.
            return poFullyReceived
                || status === 'done'
                || this.roundAmount(this.rawSubtotal + this.totalInvoicedSubtotal) >= this.roundAmount(totalPoSubtotal);
        },

        get totalPoSubtotal() {
            return (this.selectedPoData?.items || []).reduce((s, it) => s + (Number(it.subtotal) || 0), 0);
        },

        get totalInvoicedSubtotal() {
            return (this.selectedPoData?.invoices || []).reduce((sum, inv) => {
                const invBaseSubtotal = (inv.items || []).reduce((itemSum, it) => {
                    const lineBase = (Number(it.qty_invoiced) || 0) * (Number(it.unit_price) || 0);
                    const lineDisc = lineBase * ((Number(it.discount_percent) || 0) / 100);
                    return itemSum + (lineBase - lineDisc);
                }, 0);
                return sum + invBaseSubtotal;
            }, 0);
        },

        get isIntegerCurrency() {
            if (!this.selectedPoData) return true;
            const poTax = Number(this.selectedPoData.tax_amount) || 0;
            const poSubtotal = this.totalPoSubtotal;
            const headerDisc = Number(this.selectedPoData.discount_amount) || 0;
            return (Math.round(poTax) === poTax)
                && (Math.round(poSubtotal) === poSubtotal)
                && (Math.round(headerDisc) === headerDisc);
        },

        roundAmount(val) {
            if (this.isIntegerCurrency) {
                return Math.round(val || 0);
            }
            return Math.round((val || 0) * 100) / 100;
        },

        get proratedDiscount() {
            if (!this.selectedPoData) return 0;
            const headerDisc = Number(this.selectedPoData.discount_amount) || 0;
            if (headerDisc <= 0) return 0;
            const totalPoSubtotal = this.totalPoSubtotal;
            if (totalPoSubtotal <= 0) return 0;

            const usedDisc = Number(this.selectedPoData.used_header_discount) || 0;

            if (this.isLastGrn) {
                // LPB terakhir: menyerap seluruh sisa diskon header agar jumlah pas 100% tanpa selisih pembulatan
                return Math.max(0, this.roundAmount(headerDisc - usedDisc));
            }

            return this.roundAmount((this.rawSubtotal / totalPoSubtotal) * headerDisc);
        },

        get dpp() {
            return Math.max(0, this.roundAmount(this.rawSubtotal - this.proratedDiscount));
        },

        get taxAmount() {
            if (this.isLastGrn && this.selectedPoData) {
                const poTax = Number(this.selectedPoData.tax_amount) || 0;
                const usedTax = Number(this.selectedPoData.used_tax_amount) || 0;
                const poTaxRate = Number(this.selectedPoData.tax_rate) || 0;
                if (poTax > 0 && Math.abs(poTaxRate - this.taxRate) < 0.001) {
                    // LPB terakhir: menyerap seluruh sisa PPN dari PO agar pas 100% tanpa selisih pembulatan
                    return Math.max(0, this.roundAmount(poTax - usedTax));
                }
            }
            return this.roundAmount(this.dpp * (this.taxRate / 100));
        },

        get totalAmount() {
            return this.roundAmount(this.dpp + this.taxAmount);
        },

        get isInvoiceInvalid() {
            return !this.selectedGrn || this.totalQty <= 0;
        },

        validateForm(e) {
            const errors = {};
            const form = this.$refs.invForm;
            const invDate = form?.querySelector("[name='invoice_date']")?.value?.trim() || this.invoiceDate;
            const dDate = form?.querySelector("[name='due_date']")?.value?.trim() || this.dueDate;

            if (!this.selectedPoId) {
                errors.purchase_order_id = 'Purchase Order wajib dipilih.';
            }
            if (!this.selectedGrn) {
                errors.goods_receipt_id = 'Laporan Penerimaan Barang (LPB) wajib dipilih.';
            } else if (this.totalQty <= 0) {
                errors.goods_receipt_id = 'Tidak ada item yang dapat difakturkan dari LPB ini.';
            }
            if (!invDate) {
                errors.invoice_date = 'Tanggal invoice wajib diisi.';
            }
            if (!dDate) {
                errors.due_date = 'Tanggal jatuh tempo wajib diisi.';
            } else if (invDate && dDate < invDate) {
                errors.due_date = 'Tanggal jatuh tempo harus sama atau setelah tanggal invoice.';
            }
            if (this.taxRate === '' || this.taxRate === null || isNaN(Number(this.taxRate)) || Number(this.taxRate) < 0 || Number(this.taxRate) > 100) {
                errors.tax_rate = 'Tarif PPN harus antara 0% sampai 100%.';
            }

            this.clientErrors = errors;
            if (Object.keys(errors).length > 0) {
                e.preventDefault();
                return false;
            }
            return true;
        },

        formatNum(v) { return new Intl.NumberFormat('id-ID').format(this.roundAmount(v || 0)); }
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
            window.location.href = "{{ route('purchase.invoices.index') }}";
        });
    } else {
        alert('Interface Akuntansi belum diatur (' + missingList + '). Silakan atur terlebih dahulu di menu Interface Akuntansi.');
        window.location.href = "{{ route('purchase.invoices.index') }}";
    }
});
@endif
</script>
@endpush
