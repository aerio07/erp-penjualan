@extends('layouts.app')
@section('title', 'Rekap Stock')
@section('page-title', 'Rekap Stock')

@section('content')
<div class="animate-in">
    @php
        $exportParams = [
            'report_type'  => $reportType,
            'date_from'    => $dateFrom,
            'date_to'      => $dateTo,
            'warehouse_id' => $warehouseId,
            'product_id'   => $productId,
            'q'            => $search,
        ];
        $fmtQty = fn($v) => abs((float) $v) < 0.0001 ? '-' : number_format((float) $v, 2, ',', '.');
        $fmtVal = fn($v) => abs((float) $v) < 0.005 ? '-' : number_format((float) $v, 2, ',', '.');
        $productOptions = $products->map(fn($p) => (object) ['id' => $p->id, 'name' => "[{$p->sku}] {$p->name}"]);
    @endphp

    <x-page-header
        title="Rekap Stock ({{ strtoupper($reportType) }})"
        subtitle="Laporan mutasi persediaan periode {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}">
        <x-slot:actions>
            <a href="{{ route('inventory.stock-summary.pdf', $exportParams) }}" target="_blank" class="btn btn-secondary">
                <i class="fa-solid fa-file-pdf" style="color:#dc2626;"></i> Export PDF
            </a>
            <a href="{{ route('inventory.stock-summary.excel', $exportParams) }}" class="btn btn-secondary">
                <i class="fa-solid fa-file-excel" style="color:#16a34a;"></i> Export Excel
            </a>
            @can('inventory.stock-card.view')
            <a href="{{ route('inventory.stock-card') }}" class="btn btn-secondary">
                <i class="fa-solid fa-rectangle-list"></i> Kartu Stok
            </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    {{-- Filter Bar: Tipe (Summary / Detail), Periode, Gudang, dan Item/Barang --}}
    <div class="card" style="margin-bottom: 18px;">
        <div class="card-body" style="padding: 14px 18px;">
            <form method="GET" action="{{ route('inventory.stock-summary') }}" style="display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end;">
                <div style="min-width: 150px;">
                    <label style="display:block; font-size:12px; font-weight:600; color:var(--text-secondary); margin-bottom:4px;">Tipe Laporan</label>
                    <select name="report_type" class="form-control">
                        <option value="summary" {{ $reportType === 'summary' ? 'selected' : '' }}>Summary</option>
                        <option value="detail" {{ $reportType === 'detail' ? 'selected' : '' }}>Detail</option>
                    </select>
                </div>

                <div>
                    <label style="display:block; font-size:12px; font-weight:600; color:var(--text-secondary); margin-bottom:4px;">Periode Dari</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control">
                </div>

                <div>
                    <label style="display:block; font-size:12px; font-weight:600; color:var(--text-secondary); margin-bottom:4px;">Sampai</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control">
                </div>

                <div style="min-width: 220px;">
                    <label style="display:block; font-size:12px; font-weight:600; color:var(--text-secondary); margin-bottom:4px;">Gudang</label>
                    <x-searchable-select
                        name="warehouse_id"
                        :options="$warehouses"
                        :value="$warehouseId"
                        placeholder="-- Semua Gudang --"
                        search-placeholder="Cari gudang..."
                    />
                </div>

                <div style="min-width: 260px;">
                    <label style="display:block; font-size:12px; font-weight:600; color:var(--text-secondary); margin-bottom:4px;">Item / Barang</label>
                    <x-searchable-select
                        name="product_id"
                        :options="$productOptions"
                        :value="$productId"
                        placeholder="-- Semua Barang --"
                        search-placeholder="Cari SKU / nama barang..."
                    />
                </div>

                <div style="min-width: 190px; flex:1;">
                    <label style="display:block; font-size:12px; font-weight:600; color:var(--text-secondary); margin-bottom:4px;">Kata Kunci</label>
                    <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Cari SKU / nama...">
                </div>

                <div style="display:flex; gap:8px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-filter"></i> Tampilkan
                    </button>
                    <a href="{{ route('inventory.stock-summary') }}" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    @if($reportType === 'summary')
    {{-- MODE SUMMARY --}}
    <div class="card">
        <div class="card-header">
            <div>
                <h3>Report Rekap Stock — Summary</h3>
                <div style="font-size:13px; color:var(--text-secondary); margin-top:2px;">
                    Total Item/Gudang: <strong>{{ number_format($summaryRows->count()) }}</strong>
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
                        <th rowspan="3" style="vertical-align:middle;">COMPANY</th>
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
                        <td>{{ $row->company }}</td>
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
                        <td colspan="27" style="text-align:center; padding:32px; color:var(--text-muted);">
                            Tidak ada data mutasi stok pada periode &amp; filter yang dipilih.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($summaryRows->isNotEmpty())
                <tfoot>
                    <tr style="font-weight:700; background:#f8fafc;">
                        <td colspan="5" style="text-align:right;">TOTAL</td>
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
                    Total Transaksi: <strong>{{ number_format($detailRows->count()) }}</strong>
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
                        <th rowspan="2" style="vertical-align:middle;">COMPANY</th>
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
                        <td>{{ $row->company }}</td>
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
                        <td colspan="17" style="text-align:center; padding:32px; color:var(--text-muted);">
                            Tidak ada transaksi mutasi stok pada periode &amp; filter yang dipilih.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($detailRows->isNotEmpty())
                <tfoot>
                    <tr style="font-weight:700; background:#f8fafc;">
                        <td colspan="9" style="text-align:right;">TOTAL</td>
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
</div>
@endsection
