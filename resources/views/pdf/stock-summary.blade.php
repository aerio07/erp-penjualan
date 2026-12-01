@extends('layouts.pdf')

@section('title', 'Report Rekap Stock - ' . ucfirst($reportType))
@section('doc-title', 'REPORT REKAP STOCK (' . strtoupper($reportType) . ')')
@section('doc-subtitle', 'Periode: ' . \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') . ' - ' . \Carbon\Carbon::parse($dateTo)->format('d/m/Y'))

@section('extra_css')
<style>
    @page {
        margin: 12mm 10mm 12mm 10mm;
        size: a4 landscape;
    }

    body {
        padding: 20px 28px 26px 28px;
        font-size: 7.5pt;
    }

    .doc-header { margin-bottom: 8px; }
    .doc-title { font-size: 16pt; }
    .header-divider { margin: 8px 0 10px 0; }

    .ledger-summary {
        width: 100%;
        margin-bottom: 10px;
        border: 1px solid #d6d6d6;
        border-collapse: collapse;
    }

    .ledger-summary td {
        width: 25%;
        padding: 5px 8px;
        border-right: 1px solid #d6d6d6;
        vertical-align: top;
    }

    .ledger-summary td:last-child { border-right: none; }

    .summary-label {
        display: block;
        font-size: 6.5pt;
        color: #666666;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 2px;
    }

    .summary-value {
        display: block;
        font-size: 8pt;
        color: #111111;
        font-weight: 800;
    }

    .ledger-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .ledger-table th {
        background: #0f172a;
        color: #ffffff;
        font-size: 6.8pt;
        font-weight: 700;
        padding: 5px 4px;
        border: 1px solid #1e293b;
        text-align: left;
        word-wrap: break-word;
    }

    .ledger-table td {
        padding: 4px;
        border: 1px solid #e2e8f0;
        font-size: 6.8pt;
        word-wrap: break-word;
        vertical-align: top;
    }

    .ledger-table tfoot td {
        background: #f1f5f9;
        font-weight: 800;
        border-top: 2px solid #334155;
    }

    .text-right { text-align: right !important; }
    .text-center { text-align: center !important; }
</style>
@endsection

@section('content')
<table class="ledger-summary">
    <tr>
        <td>
            <span class="summary-label">Perusahaan</span>
            <span class="summary-value">{{ $companyName }}</span>
        </td>
        <td>
            <span class="summary-label">Gudang</span>
            <span class="summary-value">{{ $selectedWarehouse ? $selectedWarehouse->name : 'Semua Gudang' }}</span>
        </td>
        <td>
            <span class="summary-label">Item / Barang</span>
            <span class="summary-value">{{ $selectedProduct ? "[{$selectedProduct->sku}] {$selectedProduct->name}" : ($search !== '' ? "Filter: {$search}" : 'Semua Barang') }}</span>
        </td>
        <td>
            @if($reportType === 'summary')
                <span class="summary-label">Total Closing Value</span>
                <span class="summary-value">Rp {{ number_format($summaryRows->sum('closing_value'), 2, ',', '.') }}</span>
            @else
                <span class="summary-label">Total Transaksi</span>
                <span class="summary-value">{{ number_format($detailRows->count()) }} Mutasi</span>
            @endif
        </td>
    </tr>
</table>

@if($reportType === 'summary')
<table class="ledger-table">
    <thead>
        <tr>
            <th class="text-center" style="width:3%;">No</th>
            <th style="width:10%;">Company</th>
            <th style="width:6%;">Warehouse</th>
            <th style="width:8%;">Item Code</th>
            <th style="width:17%;">Item Name</th>
            <th class="text-right" style="width:6%;">Opening Qty</th>
            <th class="text-right" style="width:8%;">Opening Value</th>
            <th class="text-right" style="width:6%;">Mutation In Qty</th>
            <th class="text-right" style="width:8%;">Mutation In Value</th>
            <th class="text-right" style="width:6%;">Mutation Out Qty</th>
            <th class="text-right" style="width:8%;">Mutation Out Value</th>
            <th class="text-right" style="width:6%;">Closing Qty</th>
            <th class="text-right" style="width:8%;">Closing Value</th>
        </tr>
    </thead>
    <tbody>
        @forelse($summaryRows as $idx => $row)
        <tr>
            <td class="text-center">{{ $idx + 1 }}</td>
            <td>{{ $row->company }}</td>
            <td>{{ $row->warehouse_code }}</td>
            <td>{{ $row->item_code }}</td>
            <td>{{ $row->item_name }}</td>
            <td class="text-right">{{ number_format($row->opening_qty, 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($row->opening_value, 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($row->total_in_qty, 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($row->total_in_val, 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($row->total_out_qty, 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($row->total_out_val, 2, ',', '.') }}</td>
            <td class="text-right" style="font-weight:700;">{{ number_format($row->closing_qty, 2, ',', '.') }}</td>
            <td class="text-right" style="font-weight:700;">{{ number_format($row->closing_value, 2, ',', '.') }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="13" class="text-center" style="padding:18px;">Tidak ada data mutasi stok pada periode yang dipilih.</td>
        </tr>
        @endforelse
    </tbody>
    @if($summaryRows->isNotEmpty())
    <tfoot>
        <tr>
            <td colspan="5" class="text-right">TOTAL</td>
            <td class="text-right">{{ number_format($summaryRows->sum('opening_qty'), 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($summaryRows->sum('opening_value'), 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($summaryRows->sum('total_in_qty'), 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($summaryRows->sum('total_in_val'), 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($summaryRows->sum('total_out_qty'), 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($summaryRows->sum('total_out_val'), 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($summaryRows->sum('closing_qty'), 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($summaryRows->sum('closing_value'), 2, ',', '.') }}</td>
        </tr>
    </tfoot>
    @endif
</table>
@else
<table class="ledger-table">
    <thead>
        <tr>
            <th class="text-center" style="width:3%;">No</th>
            <th style="width:6%;">Date</th>
            <th style="width:5%;">WH</th>
            <th style="width:7%;">Item Code</th>
            <th style="width:13%;">Item Name</th>
            <th style="width:9%;">Trans Type</th>
            <th style="width:9%;">Trans Code</th>
            <th style="width:11%;">Customer / Supplier</th>
            <th class="text-right" style="width:5%;">In Qty</th>
            <th class="text-right" style="width:5%;">Out Qty</th>
            <th class="text-right" style="width:5%;">Bal Qty</th>
            <th class="text-right" style="width:6%;">COGS</th>
            <th class="text-right" style="width:5%;">In Amt</th>
            <th class="text-right" style="width:5%;">Out Amt</th>
            <th class="text-right" style="width:6%;">Bal Amt</th>
        </tr>
    </thead>
    <tbody>
        @forelse($detailRows as $idx => $row)
        <tr>
            <td class="text-center">{{ $idx + 1 }}</td>
            <td>{{ $row->date->format('d/m/Y') }}</td>
            <td>{{ $row->warehouse_code }}</td>
            <td>{{ $row->item_code }}</td>
            <td>{{ $row->item_name }}</td>
            <td>{{ $row->transaction_type }}</td>
            <td>{{ $row->transaction_code }}</td>
            <td>{{ $row->party }}</td>
            <td class="text-right">{{ number_format($row->qty_in, 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($row->qty_out, 2, ',', '.') }}</td>
            <td class="text-right" style="font-weight:700;">{{ number_format($row->qty_balance, 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($row->cogs, 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($row->amount_in, 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($row->amount_out, 2, ',', '.') }}</td>
            <td class="text-right" style="font-weight:700;">{{ number_format($row->amount_balance, 2, ',', '.') }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="15" class="text-center" style="padding:18px;">Tidak ada transaksi mutasi stok pada periode yang dipilih.</td>
        </tr>
        @endforelse
    </tbody>
    @if($detailRows->isNotEmpty())
    <tfoot>
        <tr>
            <td colspan="8" class="text-right">TOTAL</td>
            <td class="text-right">{{ number_format($detailRows->sum('qty_in'), 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($detailRows->sum('qty_out'), 2, ',', '.') }}</td>
            <td class="text-right">-</td>
            <td class="text-right">-</td>
            <td class="text-right">{{ number_format($detailRows->sum('amount_in'), 2, ',', '.') }}</td>
            <td class="text-right">{{ number_format($detailRows->sum('amount_out'), 2, ',', '.') }}</td>
            <td class="text-right">-</td>
        </tr>
    </tfoot>
    @endif
</table>
@endif
@endsection
