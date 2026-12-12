@extends('layouts.app')
@section('title', 'Edit Draft Faktur - ' . $invoice->invoice_number)
@section('page-title', 'Edit Draft Faktur Pembelian')

@section('content')
<div class="animate-in" x-data="invEditForm()">
    <x-page-header 
        :title="'Edit Draft Faktur #' . $invoice->invoice_number" 
        :subtitle="'Ref PO: ' . ($invoice->purchaseOrder->po_number ?? '-') . ($invoice->goodsReceipt ? ' · Ref LPB: ' . $invoice->goodsReceipt->receipt_number : '')"
        :back-url="route('purchase.invoices.index')"
    />

    <form action="{{ route('purchase.invoices.update', $invoice) }}" method="POST" id="editDraftForm" x-ref="invForm" novalidate @submit="validateForm($event)" @change="if($event.target.name) clearError($event.target.name)" @input="if($event.target.name) clearError($event.target.name)">
        @csrf
        @method('PUT')

        {{-- Referensi PO & LPB (Read-Only) --}}
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header">
                <h3>Referensi Dokumen Sumber (Read-Only)</h3>
                <span class="badge" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; font-weight:600;">Draft</span>
            </div>
            <div class="card-body">
                <div class="form-row form-row-3">
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Supplier</div>
                        <div style="font-weight:600;">{{ $invoice->purchaseOrder->supplier->name ?? '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Nomor Purchase Order</div>
                        <div style="font-weight:600; color:var(--primary);">
                            {{ $invoice->purchaseOrder->po_number ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Nomor Laporan Penerimaan Barang (LPB)</div>
                        <div style="font-weight:600; color:var(--primary);">
                            {{ $invoice->goodsReceipt->receipt_number ?? '-' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Form Edit Data Faktur --}}
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header">
                <h3>Parameter Faktur</h3>
            </div>
            <div class="card-body">
                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label class="form-label">No. Faktur Pembelian / PI <span style="font-size:11px; color:var(--text-secondary); font-weight:500;">(Otomatis)</span></label>
                        <input
                            type="text"
                            class="form-control"
                            value="{{ $invoice->invoice_number }}"
                            readonly
                            disabled
                            style="background:#f8fafc; color:#334155; font-weight:600; cursor:not-allowed;"
                        >
                        <div style="font-size:12px; color:var(--text-secondary); margin-top:4px;">
                            Digenerate otomatis urut oleh sistem (tidak dapat diubah manual).
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="supplier_invoice_number" class="form-label">No. Faktur / Nota dari Supplier <span style="font-size:11px; color:var(--text-secondary); font-weight:500;">(Opsional)</span></label>
                        <input 
                            type="text" 
                            name="supplier_invoice_number" 
                            id="supplier_invoice_number" 
                            class="form-control @error('supplier_invoice_number') is-invalid @enderror"
                            value="{{ old('supplier_invoice_number', $invoice->supplier_invoice_number) }}"
                            placeholder="Contoh: INV-SUP-2026-0091"
                        >
                        @error('supplier_invoice_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div style="font-size:12px; color:var(--text-secondary); margin-top:4px;">
                            Nomor referensi faktur fisik dari vendor (opsional).
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="tax_rate" class="form-label">Tarif PPN (%) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input 
                            type="number" 
                            name="tax_rate" 
                            id="tax_rate" 
                            step="0.01" 
                            min="0" 
                            max="100" 
                            class="form-control @error('tax_rate') is-invalid @enderror"
                            :class="{ 'is-invalid': clientErrors.tax_rate }"
                            value="{{ old('tax_rate', $invoice->tax_rate) }}"
                        >
                        @error('tax_rate')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <template x-if="clientErrors.tax_rate">
                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="clientErrors.tax_rate"></span>
                            </div>
                        </template>
                        <div style="font-size:12px; color:var(--text-secondary); margin-top:4px;">
                            Mengubah tarif PPN akan otomatis mengkalkulasi ulang nilai PPN dan total tagihan draft.
                        </div>
                    </div>
                </div>

                <div class="form-row form-row-2" style="margin-top:12px;">
                    <div class="form-group">
                        <label for="invoice_date" class="form-label">Tanggal Invoice <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input 
                            type="date" 
                            name="invoice_date" 
                            id="invoice_date" 
                            class="form-control @error('invoice_date') is-invalid @enderror"
                            :class="{ 'is-invalid': clientErrors.invoice_date }"
                            value="{{ old('invoice_date', $invoice->invoice_date ? $invoice->invoice_date->toDateString() : date('Y-m-d')) }}"
                        >
                        @error('invoice_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <template x-if="clientErrors.invoice_date">
                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="clientErrors.invoice_date"></span>
                            </div>
                        </template>
                    </div>

                    <div class="form-group">
                        <label for="due_date" class="form-label">Tanggal Jatuh Tempo <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input 
                            type="date" 
                            name="due_date" 
                            id="due_date" 
                            class="form-control @error('due_date') is-invalid @enderror"
                            :class="{ 'is-invalid': clientErrors.due_date }"
                            value="{{ old('due_date', $invoice->due_date ? $invoice->due_date->toDateString() : date('Y-m-d', strtotime('+30 days'))) }}"
                        >
                        @error('due_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <template x-if="clientErrors.due_date">
                            <div style="color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px; font-size:12px; margin-top:6px; display:flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="clientErrors.due_date"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="form-group" style="margin-top:12px;">
                    <label for="notes" class="form-label">Catatan / Keterangan</label>
                    <textarea 
                        name="notes" 
                        id="notes" 
                        rows="3" 
                        class="form-control @error('notes') is-invalid @enderror"
                        placeholder="Catatan internal atau keterangan tambahan mengenai faktur ini..."
                    >{{ old('notes', (!empty($invoice->notes) && !str_starts_with($invoice->notes, 'Auto-generated dari LPB') ? $invoice->notes : '')) }}</textarea>
                    @error('notes')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Rincian Item --}}
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header">
                <h3>Rincian Item Ditagih (Dari LPB)</h3>
            </div>
            <div class="table-responsive">
                <table class="erp-table" style="min-width: 800px;">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th style="text-align:center; width:120px;">Qty Ditagih</th>
                            <th style="text-align:right; width:150px;">Harga Satuan</th>
                            <th style="text-align:center; width:90px;">Diskon</th>
                            <th style="text-align:right; width:160px;">Subtotal (DPP)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoice->items as $item)
                        <tr>
                            <td>
                                <div style="font-weight:600;">{{ $item->product->name ?? $item->fixedAsset->name ?? '-' }}</div>
                                <div style="font-size:12px; color:var(--text-secondary);">
                                    {{ $item->product->sku ?? $item->fixedAsset->asset_code ?? '-' }}
                                </div>
                            </td>
                            <td style="text-align:center;">
                                <span class="badge badge-done" style="font-weight:700;">
                                    {{ number_format($item->qty_invoiced) }} {{ $item->product->unit ?? 'unit' }}
                                </span>
                            </td>
                            <td style="text-align:right;">
                                Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                            </td>
                            <td style="text-align:center;">
                                {{ $item->discount_percent > 0 ? fmt_pct($item->discount_percent) . '%' : '-' }}
                            </td>
                            <td style="text-align:right; font-weight:600; color:var(--primary);">
                                @php
                                    // Tampilkan subtotal per baris murni (tanpa potongan diskon header)
                                    $lineBase = $item->qty_invoiced * $item->unit_price;
                                    $lineDisc = $lineBase * (($item->discount_percent ?? 0) / 100);
                                @endphp
                                Rp {{ number_format($lineBase - $lineDisc, 0, ',', '.') }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background:#f8fafc; font-weight:700;">
                            <td colspan="4" style="text-align:right;">Total DPP:</td>
                            <td style="text-align:right; color:var(--primary);">
                                Rp {{ number_format($invoice->amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <x-form-actions 
            :cancel-url="route('purchase.invoices.index')" 
            submit-label="Simpan Perubahan Draft" 
        />
    </form>
</div>
@endsection

@push('scripts')
<script>
function invEditForm() {
    return {
        clientErrors: {},
        clearError(key) {
            if (this.clientErrors[key]) {
                const copy = { ...this.clientErrors };
                delete copy[key];
                this.clientErrors = copy;
            }
        },
        validateForm(e) {
            const errors = {};
            const form = this.$refs.invForm;
            const taxVal = form?.querySelector("[name='tax_rate']")?.value?.trim() || '';
            const invDate = form?.querySelector("[name='invoice_date']")?.value?.trim() || '';
            const dDate = form?.querySelector("[name='due_date']")?.value?.trim() || '';

            if (taxVal === '' || isNaN(Number(taxVal)) || Number(taxVal) < 0 || Number(taxVal) > 100) {
                errors.tax_rate = 'Tarif PPN harus antara 0% sampai 100%.';
            }
            if (!invDate) {
                errors.invoice_date = 'Tanggal invoice wajib diisi.';
            }
            if (!dDate) {
                errors.due_date = 'Tanggal jatuh tempo wajib diisi.';
            } else if (invDate && dDate < invDate) {
                errors.due_date = 'Tanggal jatuh tempo harus sama atau setelah tanggal invoice.';
            }

            this.clientErrors = errors;
            if (Object.keys(errors).length > 0) {
                e.preventDefault();
                return false;
            }
            return true;
        }
    };
}
</script>
@endpush
