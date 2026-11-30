@extends('layouts.app')
@section('title', 'Buat Retur Pembelian')
@section('page-title', 'Buat Retur Pembelian')

@section('content')
<div class="animate-in" x-data="returnForm()">
    <x-page-header 
        title="Buat Retur Pembelian" 
        subtitle="Pilih bukti Penerimaan Barang (LPB) yang barangnya akan dikembalikan ke supplier"
        :back-url="route('purchase.returns.index')"
    />

    @can('purchase.returns.create')
    <form method="POST" action="{{ route('purchase.returns.store') }}" x-ref="returnForm" novalidate @submit="validateForm($event)" @change="if($event.target.name) clearError($event.target.name)" @input="if($event.target.name) clearError($event.target.name)">
        @csrf

        <div class="card" style="margin-bottom:20px;">
            <div class="card-header"><h3>Informasi Retur</h3></div>
            <div class="card-body">
                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label class="form-label">Purchase Order (PO) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <x-searchable-select 
                            name="purchase_order_id" 
                            :options="$purchaseOrders->map(fn($po) => ['id' => $po->id, 'name' => $po->po_number . ' — ' . ($po->supplier->name ?? '-') . ' (' . ($po->order_date ? $po->order_date->format('d/m/Y') : '-') . ')'])" 
                            placeholder="-- Pilih Purchase Order --" 
                            search-placeholder="Cari nomor PO atau nama supplier..." 
                            on-select="poId => { selectedPoId = poId; clearError('purchase_order_id'); onPoChange(); }" 
                        />
                        <template x-if="clientErrors.purchase_order_id">
                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="clientErrors.purchase_order_id"></span>
                            </div>
                        </template>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Bukti Penerimaan (LPB) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="goods_receipt_id" class="form-control" :class="{ 'is-invalid': clientErrors.goods_receipt_id }" x-model="selectedGrnId" @change="clearError('goods_receipt_id'); onGrnChange()" :disabled="!selectedPoId">
                            <option value="">-- Pilih LPB --</option>
                            <template x-for="r in filteredReceipts" :key="r.id">
                                <option :value="r.id" x-text="`${r.receipt_number} (${formatDate(r.received_date)})`"></option>
                            </template>
                        </select>
                        <template x-if="clientErrors.goods_receipt_id">
                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="clientErrors.goods_receipt_id"></span>
                            </div>
                        </template>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tanggal Retur <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="date" name="return_date" value="{{ old('return_date', date('Y-m-d')) }}" class="form-control" :class="{ 'is-invalid': clientErrors.return_date }">
                        <template x-if="clientErrors.return_date">
                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="clientErrors.return_date"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label class="form-label">Alasan Retur Utama</label>
                        <input type="text" name="reason" value="{{ old('reason') }}" class="form-control" placeholder="Contoh: Cacat pabrik / Rusak / Klaim garansi">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan Tambahan</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" class="form-control" placeholder="Catatan pengiriman retur...">
                    </div>
                </div>
            </div>
        </div>

        {{-- Alert Invoice Lunas Penuh --}}
        <div style="background:#fffbeb; border:1px solid #fde68a; color:#92400e; padding:12px 16px; border-radius:8px; margin-bottom:20px; font-size:13.5px;" x-show="selectedGrn && isFullyPaid">
            <div style="display:flex; align-items:center; gap:8px;">
                <i class="fa-solid fa-triangle-exclamation" style="font-size:16px;"></i>
                <div>
                    <strong>Invoice pembelian ini sudah lunas dibayar penuh ke supplier.</strong> Retur tidak dapat diproses otomatis karena akan menyebabkan kelebihan pembayaran dari sisi kita. Silakan koordinasikan dengan supplier untuk penanganan manual.
                </div>
            </div>
        </div>

        {{-- Items Table --}}
        <div class="card" style="margin-bottom:20px;" x-show="selectedGrn">
            <div class="card-header">
                <h3>Pilih Barang yang Dikembalikan</h3>
                <p style="font-size:12.5px; color:var(--text-secondary); margin:2px 0 0 0;">
                    Kuantitas retur dibatasi oleh sisa barang pada LPB dan stok fisik yang ada di gudang.
                </p>
            </div>
            <div class="table-responsive">
                <table class="erp-table" style="min-width: 900px;">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th style="text-align:center; width:95px;">Sisa LPB</th>
                            <th style="text-align:center; width:100px; color:#15803d;">Stok Fisik</th>
                            <th style="text-align:center; width:120px; color:#c2410c;">Batas Sisa Hutang</th>
                            <th style="text-align:center; width:100px; font-weight:700;">Maks Retur</th>
                            <th style="width:120px;">Qty Retur</th>
                            <th style="width:140px;">Harga Satuan</th>
                            <th>Alasan Item</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(item, idx) in items" :key="item.row_key">
                            <tr :style="item.final_max === 0 ? 'opacity: 0.65; background:#fef2f2;' : ''">
                                <td>
                                    <div style="font-weight:600;" x-text="item.product.name"></div>
                                    <div style="font-size:12px; color:var(--text-secondary);" x-text="item.product.sku"></div>
                                    <input type="hidden" :name="`items[${idx}][goods_receipt_item_id]`" :value="item.id">
                                    <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.product.id">
                                    <input type="hidden" :name="`items[${idx}][source_type]`" :value="item.source_type">
                                </td>
                                <td style="text-align:center; font-weight:600;" x-text="item.qty_grn_available + ' ' + item.product.unit"></td>
                                <td style="text-align:center; font-weight:600; color:#15803d;" x-text="item.source_type === 'accepted' ? item.physical_available + ' ' + item.product.unit : '-'"></td>
                                <td style="text-align:center; font-size:12px;">
                                    <template x-if="item.max_financial === null">
                                        <span style="color:var(--text-secondary); font-size:12px;">-</span>
                                    </template>
                                    <template x-if="item.max_financial !== null">
                                        <span style="font-weight:600; color:#c2410c;" x-text="item.max_financial + ' ' + item.product.unit"></span>
                                    </template>
                                </td>
                                <td style="text-align:center; font-weight:700;">
                                    <template x-if="item.final_max > 0">
                                        <span style="color:#0284c7;" x-text="item.final_max + ' ' + item.product.unit"></span>
                                    </template>
                                    <template x-if="item.final_max === 0">
                                        <span style="color:#b91c1c; font-size:11px; font-weight:700; text-transform:uppercase; padding:2px 6px; background:#fee2e2; border-radius:4px;">
                                            Terkunci (0)
                                        </span>
                                    </template>
                                </td>
                                <td>
                                    <input type="number" 
                                           :name="`items[${idx}][qty]`" 
                                           x-model.number="item.qty_return" 
                                           @input="clearError('items_general')"
                                           class="form-control" 
                                           min="0" 
                                           :max="item.final_max"
                                           :disabled="item.final_max === 0 || isFullyPaid"
                                           placeholder="0">
                                </td>
                                <td>
                                    <input type="number" :name="`items[${idx}][unit_cost]`" x-model.number="item.unit_cost" class="form-control" min="0" readonly>
                                </td>
                                <td>
                                    <input type="text" :name="`items[${idx}][reason]`" class="form-control" placeholder="Alasan retur..." :disabled="item.final_max === 0 || isFullyPaid">
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <template x-if="clientErrors.items_general">
                <div style="padding:12px 20px; border-top:1px solid var(--border); background:#f8fafc;">
                    <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:8px 12px; font-size:12.5px; display:flex; align-items:center; gap:6px;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span x-text="clientErrors.items_general"></span>
                    </div>
                </div>
            </template>
        </div>

        <x-form-actions 
            :cancel-url="route('purchase.returns.index')" 
            submit-label="Simpan Draft Retur" 
        />
    </form>
    @endcan
</div>
@endsection

@push('scripts')
<script>
const allReceipts = @json($receipts->values());
const initialPoId = "{{ old('purchase_order_id', $selectedPoId ?? '') }}";
const initialGrnId = "{{ old('goods_receipt_id', $selectedGrnId ?? '') }}";

function formatDate(dateStr) {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        const day = String(d.getDate()).padStart(2, '0');
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const year = d.getFullYear();
        return `${day}/${month}/${year}`;
    } catch (e) {
        return dateStr;
    }
}

function returnForm() {
    return {
        selectedPoId: initialPoId,
        selectedGrnId: initialGrnId,
        selectedGrn: null,
        invoice: null,
        isFullyPaid: false,
        items: [],
        clientErrors: {},

        clearError(key) {
            if (this.clientErrors[key]) {
                const copy = { ...this.clientErrors };
                delete copy[key];
                this.clientErrors = copy;
            }
        },

        init() {
            if (this.selectedGrnId) {
                const found = allReceipts.find(r => r.id == this.selectedGrnId);
                if (found && !this.selectedPoId) {
                    this.selectedPoId = String(found.purchase_order_id);
                }
                this.onGrnChange();
            } else if (this.selectedPoId) {
                this.onPoChange();
            }
        },

        get filteredReceipts() {
            if (!this.selectedPoId) return [];
            return allReceipts.filter(r => r.purchase_order_id == this.selectedPoId);
        },

        onPoChange() {
            const available = this.filteredReceipts;
            if (!available.some(r => r.id == this.selectedGrnId)) {
                this.selectedGrnId = '';
                this.selectedGrn = null;
                this.invoice = null;
                this.isFullyPaid = false;
                this.items = [];
            }
            if (available.length === 1) {
                this.selectedGrnId = String(available[0].id);
                this.onGrnChange();
            }
        },

        onGrnChange() {
            if (!this.selectedGrnId) {
                this.selectedGrn = null;
                this.invoice = null;
                this.isFullyPaid = false;
                this.items = [];
                return;
            }

            const found = allReceipts.find(r => r.id == this.selectedGrnId);
            if (!found) {
                this.selectedGrn = null;
                this.invoice = null;
                this.isFullyPaid = false;
                this.items = [];
                return;
            }

            this.selectedGrn = found;
            if (this.selectedGrn.purchase_order_id) {
                this.selectedPoId = String(this.selectedGrn.purchase_order_id);
            }
            this.invoice = this.selectedGrn.purchase_invoice || null;

            let sisaBelumBayar = null;
            if (this.invoice) {
                const totalPaid = (this.invoice.payments || []).reduce((acc, p) => acc + (Number(p.amount) || 0), 0);
                const effectiveTotal = Math.max(0, (Number(this.invoice.total_amount) || 0) - (Number(this.invoice.total_reversed_amount) || 0));
                sisaBelumBayar = Math.max(0, effectiveTotal - totalPaid);
                this.isFullyPaid = sisaBelumBayar <= 0.01;
            } else {
                this.isFullyPaid = false;
            }

            this.items = this.selectedGrn.items.flatMap(item => {
                const product = item.purchase_order_item ? item.purchase_order_item.product : { name: 'Produk', sku: '-', unit: 'pcs' };
                const unitCost = item.unit_cost || (item.purchase_order_item ? item.purchase_order_item.unit_price : 0);
                const rows = [];

                if (item.qty_available_for_return_accepted > 0) {
                    const physicalAvailable = item.physical_available ?? 0;
                    const maxReturnable = Math.min(item.qty_available_for_return_accepted, Math.max(0, physicalAvailable));

                    let maxFinancial = null;
                    let finalMax = maxReturnable;

                    if (this.invoice) {
                        if (this.isFullyPaid) {
                            maxFinancial = 0;
                            finalMax = 0;
                        } else {
                            const invItem = (this.invoice.items || []).find(i => i.goods_receipt_item_id == item.id) || item.purchase_invoice_item;
                            if (invItem && Number(invItem.qty_invoiced) > 0) {
                                const effectiveRate = ((Number(invItem.subtotal) || 0) + (Number(invItem.tax_amount) || 0)) / Number(invItem.qty_invoiced);
                                if (effectiveRate > 0) {
                                    maxFinancial = Math.floor(sisaBelumBayar / effectiveRate);
                                    finalMax = Math.min(maxReturnable, maxFinancial);
                                }
                            }
                        }
                    }

                    rows.push({
                        row_key: `${item.id}-accepted`,
                        id: item.id,
                        product: product,
                        source_type: 'accepted',
                        source_label: 'Diterima Stok',
                        qty_grn_available: item.qty_available_for_return_accepted,
                        physical_available: physicalAvailable,
                        max_returnable: maxReturnable,
                        max_financial: maxFinancial,
                        final_max: finalMax,
                        qty_return: 0,
                        unit_cost: unitCost,
                    });
                }

                if (item.qty_available_for_return_rejected > 0) {
                    const maxReturnable = item.qty_available_for_return_rejected;
                    let maxFinancial = null;
                    let finalMax = maxReturnable;

                    if (this.invoice) {
                        if (this.isFullyPaid) {
                            maxFinancial = 0;
                            finalMax = 0;
                        } else {
                            const invItem = (this.invoice.items || []).find(i => i.goods_receipt_item_id == item.id) || item.purchase_invoice_item;
                            if (invItem && Number(invItem.qty_invoiced) > 0) {
                                const effectiveRate = ((Number(invItem.subtotal) || 0) + (Number(invItem.tax_amount) || 0)) / Number(invItem.qty_invoiced);
                                if (effectiveRate > 0) {
                                    maxFinancial = Math.floor(sisaBelumBayar / effectiveRate);
                                    finalMax = Math.min(maxReturnable, maxFinancial);
                                }
                            }
                        }
                    }

                    rows.push({
                        row_key: `${item.id}-rejected`,
                        id: item.id,
                        product: product,
                        source_type: 'rejected',
                        source_label: 'Rusak / Reject',
                        qty_grn_available: item.qty_available_for_return_rejected,
                        physical_available: 0,
                        max_returnable: maxReturnable,
                        max_financial: maxFinancial,
                        final_max: finalMax,
                        qty_return: finalMax > 0 ? finalMax : 0,
                        unit_cost: unitCost,
                    });
                }

                return rows;
            });
        },

        get hasAnyReturnQty() {
            return this.items.some(it => (Number(it.qty_return) || 0) > 0);
        },

        get isReturnInvalid() {
            return !this.selectedGrn || !this.hasAnyReturnQty || this.isFullyPaid;
        },

        validateForm(e) {
            const errors = {};
            const form = this.$refs.returnForm;
            const returnDate = form?.querySelector("[name='return_date']")?.value?.trim() || '';

            if (!this.selectedPoId) {
                errors.purchase_order_id = 'Purchase Order (PO) wajib dipilih.';
            }
            if (!this.selectedGrn) {
                errors.goods_receipt_id = 'Bukti Penerimaan (LPB) wajib dipilih.';
            }
            if (!returnDate) {
                errors.return_date = 'Tanggal retur wajib diisi.';
            }
            if (this.selectedGrn) {
                if (this.isFullyPaid) {
                    errors.items_general = 'Invoice untuk LPB ini sudah lunas penuh sehingga retur tidak dapat diproses.';
                } else if (!this.hasAnyReturnQty) {
                    errors.items_general = 'Isi minimal 1 jumlah barang yang ingin diretur.';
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
            window.location.href = "{{ route('purchase.returns.index') }}";
        });
    } else {
        alert('Interface Akuntansi belum diatur (' + missingList + '). Silakan atur terlebih dahulu di menu Interface Akuntansi.');
        window.location.href = "{{ route('purchase.returns.index') }}";
    }
});
@endif
</script>
@endpush
