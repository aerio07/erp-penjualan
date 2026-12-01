@extends('layouts.app')
@section('title', 'Rekap Stock')
@section('page-title', 'Rekap Stock')

@php
    $warehouseOptions = collect([['id' => '', 'name' => '-- Semua Gudang --']])->concat(
        $warehouses->map(fn($w) => [
            'id'   => (string) $w->id,
            'name' => $w->name . ($w->code ? " ({$w->code})" : ''),
        ])
    );
    $productOptions = collect([['id' => '', 'name' => '-- Semua Barang --']])->concat(
        $products->map(fn($p) => [
            'id'      => (string) $p->id,
            'name'    => $p->name . ' (' . $p->sku . ')',
            'subtext' => $p->sku,
        ])
    );
    $fmtQty = fn($v) => abs((float) $v) < 0.0001 ? '-' : number_format((float) $v, 2, ',', '.');
    $fmtVal = fn($v) => abs((float) $v) < 0.005 ? '-' : number_format((float) $v, 2, ',', '.');
@endphp

@section('content')
<div class="animate-in flex flex-col gap-6" x-data="{
    errorMsg: '',
    getValues() {
        const form = this.$refs.filterForm;
        return {
            reportType: form?.querySelector('[name=report_type]')?.value || 'summary',
            warehouseId: form?.querySelector('[name=warehouse_id]')?.value || '',
            productId: form?.querySelector('[name=product_id]')?.value || '',
            dateFrom: form?.querySelector('[name=date_from]')?.value || '',
            dateTo: form?.querySelector('[name=date_to]')?.value || '',
            q: form?.querySelector('[name=q]')?.value || '',
        };
    },
    validateInputs() {
        const { dateFrom, dateTo } = this.getValues();
        if (!dateFrom || !dateTo) {
            this.errorMsg = 'Tanggal Mulai (Start) dan Tanggal Akhir (End) wajib diisi terlebih dahulu.';
            return false;
        }
        if (dateFrom > dateTo) {
            this.errorMsg = 'Tanggal Mulai tidak boleh lebih besar dari Tanggal Akhir.';
            return false;
        }
        this.errorMsg = '';
        return true;
    },
    get queryParams() {
        const { reportType, warehouseId, productId, dateFrom, dateTo, q } = this.getValues();
        return new URLSearchParams({
            report_type: reportType,
            date_from: dateFrom,
            date_to: dateTo,
            warehouse_id: warehouseId,
            product_id: productId,
            q: q
        }).toString();
    },
    submitView(e) {
        if (!this.validateInputs()) {
            e.preventDefault();
            return false;
        }
        return true;
    },
    exportPdf() {
        if (!this.validateInputs()) return;
        window.open('{{ route('inventory.stock-summary.pdf') }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route('inventory.stock-summary.excel') }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>Rekap Stock</h1>
            <p>Laporan mutasi persediaan (Summary &amp; Detail) berdasarkan periode, gudang, dan barang</p>
        </div>
        @can('inventory.stock-card.view')
        <div>
            <a href="{{ route('inventory.stock-card') }}" class="btn btn-secondary">
                <i class="fa-solid fa-rectangle-list"></i> Kartu Stok
            </a>
        </div>
        @endcan
    </div>

    @if(session('error'))
    <div class="alert alert-danger" style="margin-bottom: 0; display: flex; align-items: center; gap: 10px;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size: 18px;"></i>
        <div>{{ session('error') }}</div>
    </div>
    @endif

    {{-- Filter Card (Model Horizontal Rapi seperti Laporan Rekap Beli per Barang) --}}
    <div class="card mb-0">
        <div class="card-header">
            <h3>Filter Rekap Stock</h3>
        </div>
        <div class="card-body">
            @can('inventory.stock-summary.view')
            <form x-ref="filterForm" method="GET" action="{{ route('inventory.stock-summary') }}" @submit="submitView($event)">
                <input type="hidden" name="view" value="1">

                <div class="form-row form-row-3" style="margin-bottom: 16px; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Tipe <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="report_type" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="summary" {{ $reportType === 'summary' ? 'selected' : '' }}>Summary</option>
                                <option value="detail" {{ $reportType === 'detail' ? 'selected' : '' }}>Detail</option>
                            </select>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Gudang</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="warehouse_id"
                                :options="$warehouseOptions"
                                :value="(string) ($warehouseId ?? '')"
                                placeholder="-- Semua Gudang --"
                                search-placeholder="Cari nama atau kode gudang..."
                            />
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Period <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;">
                            <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control" style="height: 40px !important; width: 100% !important;" title="Tanggal Mulai">
                            <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control" style="height: 40px !important; width: 100% !important;" title="Tanggal Akhir">
                        </div>
                    </div>
                </div>

                <div class="form-row form-row-2" style="margin-bottom: 18px; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Barang</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="product_id"
                                :options="$productOptions"
                                :value="(string) ($productId ?? '')"
                                placeholder="-- Semua Barang --"
                                search-placeholder="Cari nama atau SKU barang..."
                            />
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Cari</label>
                        <div style="flex: 1; min-width: 0;">
                            <input type="text" name="q" value="{{ $search }}" class="form-control" style="height: 40px !important; width: 100% !important;" placeholder="Cari SKU atau nama barang (opsional)...">
                        </div>
                    </div>
                </div>

                <template x-if="errorMsg">
                    <div style="margin-bottom: 14px; padding: 10px 14px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; color: #b91c1c; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span x-text="errorMsg"></span>
                    </div>
                </template>

                <hr style="border:none; border-top:1px solid var(--border); margin: 0 0 18px 0;">

                {{-- 4 Action Buttons Centered --}}
                <div class="flex flex-wrap justify-center items-center gap-3">
                    <button type="submit" class="btn btn-primary" style="height:40px; padding:0 18px; font-weight:600;">
                        <i class="fa-solid fa-eye"></i> View Report
                    </button>
                    <button type="button" @click="exportPdf()" class="btn btn-danger" style="height:40px; padding:0 18px; font-weight:600;">
                        <i class="fa-solid fa-file-pdf"></i> Export to PDF
                    </button>
                    <button type="button" @click="exportExcel()" class="btn btn-success" style="height:40px; padding:0 18px; font-weight:600; background:#16a34a; color:#fff; border-color:#16a34a;">
                        <i class="fa-solid fa-file-excel"></i> Export to Excel
                    </button>
                    <a href="{{ route('inventory.stock-summary') }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
                        <i class="fa-solid fa-rotate-left"></i> Clear
                    </a>
                </div>
            </form>
            @endcan
        </div>
    </div>

    @if($hasViewed)
        @if($reportType === 'summary')
        {{-- MODE SUMMARY --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3>Report Rekap Stock — Summary</h3>
                    <div style="font-size:13px; color:var(--text-secondary); margin-top:2px;">
                        Periode: <strong>{{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }}</strong> s/d <strong>{{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</strong>
                        · Total Baris: <strong>{{ number_format($summaryRows->count()) }}</strong>
                        · Total Closing Qty: <strong>{{ number_format($summaryRows->sum('closing_qty'), 2, ',', '.') }}</strong>
                        · Total Closing Value: <strong>Rp {{ number_format($summaryRows->sum('closing_value'), 2, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="erp-table" style="font-size:12px; white-space:nowrap;">
                    <thead>
                        <tr>
                            <th rowspan="3" style="vertical-align:middle; text-align:center;">NO</th>
                            <th rowspan="3" style="vertical-align:middle;">WAREHOUSE</th>
                            <th rowspan="3" style="vertical-align:middle;">ITEM CODE</th>
                            <th rowspan="3" style="vertical-align:middle; min-width:220px;">ITEM NAME</th>
                            <th colspan="2" style="text-align:center; background:#f8fafc;">OPENING BALANCE</th>
                            <th colspan="10" style="text-align:center; background:#ecfdf5; color:#065f46;">MUTATION IN</th>
                            <th colspan="8" style="text-align:center; background:#fef2f2; color:#991b1b;">MUTATION OUT</th>
                            <th colspan="2" style="text-align:center; background:#eff6ff; color:#1e40af;">CLOSING BALANCE</th>
                        </tr>
                        <tr>
                            <th rowspan="2" style="text-align:right; vertical-align:middle; background:#f8fafc;">QTY</th>
                            <th rowspan="2" style="text-align:right; vertical-align:middle; background:#f8fafc;">VALUE</th>
                            <th colspan="2" style="text-align:center; background:#ecfdf5;">PURCHASE_RECEIPT</th>
                            <th colspan="2" style="text-align:center; background:#ecfdf5;">RETURN_INWARDS</th>
                            <th colspan="2" style="text-align:center; background:#ecfdf5;">TRANSFER_IN</th>
                            <th colspan="2" style="text-align:center; background:#ecfdf5;">ADJUSTMENT_IN</th>
                            <th colspan="2" style="text-align:center; background:#ecfdf5;">OPENING_BALANCE</th>
                            <th colspan="2" style="text-align:center; background:#fef2f2;">SALES_ISSUE</th>
                            <th colspan="2" style="text-align:center; background:#fef2f2;">PURCHASE_RETURN</th>
                            <th colspan="2" style="text-align:center; background:#fef2f2;">TRANSFER_OUT</th>
                            <th colspan="2" style="text-align:center; background:#fef2f2;">ADJUSTMENT_OUT</th>
                            <th rowspan="2" style="text-align:right; vertical-align:middle; background:#eff6ff;">QTY</th>
                            <th rowspan="2" style="text-align:right; vertical-align:middle; background:#eff6ff;">VALUE</th>
                        </tr>
                        <tr>
                            <th style="text-align:right; background:#ecfdf5;">QTY</th><th style="text-align:right; background:#ecfdf5;">VALUE</th>
                            <th style="text-align:right; background:#ecfdf5;">QTY</th><th style="text-align:right; background:#ecfdf5;">VALUE</th>
                            <th style="text-align:right; background:#ecfdf5;">QTY</th><th style="text-align:right; background:#ecfdf5;">VALUE</th>
                            <th style="text-align:right; background:#ecfdf5;">QTY</th><th style="text-align:right; background:#ecfdf5;">VALUE</th>
                            <th style="text-align:right; background:#ecfdf5;">QTY</th><th style="text-align:right; background:#ecfdf5;">VALUE</th>
                            <th style="text-align:right; background:#fef2f2;">QTY</th><th style="text-align:right; background:#fef2f2;">VALUE</th>
                            <th style="text-align:right; background:#fef2f2;">QTY</th><th style="text-align:right; background:#fef2f2;">VALUE</th>
                            <th style="text-align:right; background:#fef2f2;">QTY</th><th style="text-align:right; background:#fef2f2;">VALUE</th>
                            <th style="text-align:right; background:#fef2f2;">QTY</th><th style="text-align:right; background:#fef2f2;">VALUE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($summaryRows as $idx => $row)
                        <tr>
                            <td style="text-align:center;">{{ $idx + 1 }}</td>
                            <td><span class="badge badge-secondary">{{ $row->warehouse_code }}</span></td>
                            <td class="mono">{{ $row->item_code }}</td>
                            <td style="white-space:normal; min-width:220px;">{{ $row->item_name }}</td>
                            <td style="text-align:right;">{{ number_format($row->opening_qty, 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($row->opening_value, 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ $fmtQty($row->purchase_receipt_qty) }}</td>
                            <td style="text-align:right;">{{ $fmtVal($row->purchase_receipt_val) }}</td>
                            <td style="text-align:right;">{{ $fmtQty($row->return_in_qty) }}</td>
                            <td style="text-align:right;">{{ $fmtVal($row->return_in_val) }}</td>
                            <td style="text-align:right;">{{ $fmtQty($row->transfer_in_qty) }}</td>
                            <td style="text-align:right;">{{ $fmtVal($row->transfer_in_val) }}</td>
                            <td style="text-align:right;">{{ $fmtQty($row->adjustment_in_qty) }}</td>
                            <td style="text-align:right;">{{ $fmtVal($row->adjustment_in_val) }}</td>
                            <td style="text-align:right;">{{ $fmtQty($row->opening_in_qty) }}</td>
                            <td style="text-align:right;">{{ $fmtVal($row->opening_in_val) }}</td>
                            <td style="text-align:right;">{{ $fmtQty($row->sales_issue_qty) }}</td>
                            <td style="text-align:right;">{{ $fmtVal($row->sales_issue_val) }}</td>
                            <td style="text-align:right;">{{ $fmtQty($row->purchase_return_qty) }}</td>
                            <td style="text-align:right;">{{ $fmtVal($row->purchase_return_val) }}</td>
                            <td style="text-align:right;">{{ $fmtQty($row->transfer_out_qty) }}</td>
                            <td style="text-align:right;">{{ $fmtVal($row->transfer_out_val) }}</td>
                            <td style="text-align:right;">{{ $fmtQty($row->adjustment_out_qty) }}</td>
                            <td style="text-align:right;">{{ $fmtVal($row->adjustment_out_val) }}</td>
                            <td style="text-align:right; font-weight:700;">{{ number_format($row->closing_qty, 2, ',', '.') }}</td>
                            <td style="text-align:right; font-weight:700;">{{ number_format($row->closing_value, 2, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="26" style="text-align:center; padding:32px; color:var(--text-muted);">
                                Tidak ada data mutasi stok pada periode &amp; filter yang dipilih.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($summaryRows->isNotEmpty())
                    <tfoot>
                        <tr style="font-weight:700; background:#f8fafc;">
                            <td colspan="4" style="text-align:right;">TOTAL</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('opening_qty'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('opening_value'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('purchase_receipt_qty'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('purchase_receipt_val'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('return_in_qty'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('return_in_val'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('transfer_in_qty'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('transfer_in_val'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('adjustment_in_qty'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('adjustment_in_val'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('opening_in_qty'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('opening_in_val'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('sales_issue_qty'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('sales_issue_val'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('purchase_return_qty'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('purchase_return_val'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('transfer_out_qty'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('transfer_out_val'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('adjustment_out_qty'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('adjustment_out_val'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('closing_qty'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($summaryRows->sum('closing_value'), 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
        @else
        {{-- MODE DETAIL --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h3>Report Rekap Stock — Detail</h3>
                    <div style="font-size:13px; color:var(--text-secondary); margin-top:2px;">
                        Periode: <strong>{{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }}</strong> s/d <strong>{{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</strong>
                        · Total Transaksi: <strong>{{ number_format($detailRows->count()) }}</strong>
                        · Total In: <strong style="color:#16a34a;">{{ number_format($detailRows->sum('qty_in'), 2, ',', '.') }}</strong>
                        · Total Out: <strong style="color:#dc2626;">{{ number_format($detailRows->sum('qty_out'), 2, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="erp-table" style="font-size:12px; white-space:nowrap;">
                    <thead>
                        <tr>
                            <th rowspan="2" style="vertical-align:middle; text-align:center;">NO</th>
                            <th rowspan="2" style="vertical-align:middle;">DATE</th>
                            <th rowspan="2" style="vertical-align:middle;">WAREHOUSE</th>
                            <th rowspan="2" style="vertical-align:middle;">ITEM CODE</th>
                            <th rowspan="2" style="vertical-align:middle; min-width:200px;">ITEM NAME</th>
                            <th rowspan="2" style="vertical-align:middle;">TRANSACTION TYPE</th>
                            <th rowspan="2" style="vertical-align:middle;">TRANSACTION CODE</th>
                            <th rowspan="2" style="vertical-align:middle;">CUSTOMER / SUPPLIER</th>
                            <th rowspan="2" style="vertical-align:middle; text-align:right;">TRANSACTION VALUE</th>
                            <th colspan="3" style="text-align:center; background:#f8fafc;">QTY MUTATION</th>
                            <th rowspan="2" style="vertical-align:middle; text-align:right;">COGS</th>
                            <th colspan="3" style="text-align:center; background:#eff6ff;">MUTATION AMOUNT</th>
                        </tr>
                        <tr>
                            <th style="text-align:right; background:#f8fafc;">IN</th>
                            <th style="text-align:right; background:#f8fafc;">OUT</th>
                            <th style="text-align:right; background:#f8fafc;">BALANCE</th>
                            <th style="text-align:right; background:#eff6ff;">IN</th>
                            <th style="text-align:right; background:#eff6ff;">OUT</th>
                            <th style="text-align:right; background:#eff6ff;">BALANCE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($detailRows as $idx => $row)
                        <tr>
                            <td style="text-align:center;">{{ $idx + 1 }}</td>
                            <td>{{ $row->date->format('d/m/Y') }}</td>
                            <td><span class="badge badge-secondary">{{ $row->warehouse_code }}</span></td>
                            <td class="mono">{{ $row->item_code }}</td>
                            <td style="white-space:normal; min-width:200px;">{{ $row->item_name }}</td>
                            <td><span class="badge badge-info">{{ $row->transaction_type }}</span></td>
                            <td class="mono">
                                @if($row->source_url)
                                    <a href="{{ $row->source_url }}" class="link-primary">{{ $row->transaction_code }}</a>
                                @else
                                    {{ $row->transaction_code }}
                                @endif
                            </td>
                            <td>{{ $row->party }}</td>
                            <td style="text-align:right; {{ $row->transaction_value < 0 ? 'color:#dc2626;' : '' }}">
                                {{ number_format($row->transaction_value, 2, ',', '.') }}
                            </td>
                            <td style="text-align:right; color:#16a34a;">{{ $row->qty_in > 0 ? number_format($row->qty_in, 2, ',', '.') : '0' }}</td>
                            <td style="text-align:right; color:#dc2626;">{{ $row->qty_out > 0 ? number_format($row->qty_out, 2, ',', '.') : '0' }}</td>
                            <td style="text-align:right; font-weight:700;">{{ number_format($row->qty_balance, 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($row->cogs, 2, ',', '.') }}</td>
                            <td style="text-align:right; color:#16a34a;">{{ number_format($row->amount_in, 2, ',', '.') }}</td>
                            <td style="text-align:right; color:#dc2626;">{{ number_format($row->amount_out, 2, ',', '.') }}</td>
                            <td style="text-align:right; font-weight:700;">{{ number_format($row->amount_balance, 2, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="16" style="text-align:center; padding:32px; color:var(--text-muted);">
                                Tidak ada transaksi mutasi stok pada periode &amp; filter yang dipilih.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($detailRows->isNotEmpty())
                    <tfoot>
                        <tr style="font-weight:700; background:#f8fafc;">
                            <td colspan="8" style="text-align:right;">TOTAL</td>
                            <td style="text-align:right;">{{ number_format($detailRows->sum('transaction_value'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($detailRows->sum('qty_in'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($detailRows->sum('qty_out'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">-</td>
                            <td style="text-align:right;">-</td>
                            <td style="text-align:right;">{{ number_format($detailRows->sum('amount_in'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($detailRows->sum('amount_out'), 2, ',', '.') }}</td>
                            <td style="text-align:right;">-</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
        @endif
    @endif
</div>
@endsection
