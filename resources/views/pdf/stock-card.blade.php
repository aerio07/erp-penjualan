@extends('layouts.pdf')

@section('title', 'Kartu Stok')
@section('doc-title', 'KARTU STOK (STOCK CARD)')
@section('doc-subtitle', 'Periode: ' . \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') . ' - ' . \Carbon\Carbon::parse($dateTo)->format('d/m/Y'))

@section('extra_css')
<style>
    @page {
        margin: 12mm 10mm 12mm 10mm;
        size: a4 landscape;
    }

    body {
        padding: 20px 28px 26px 28px;
        font-size: 7.8pt;
    }

    .doc-header { margin-bottom: 8px; }
    .doc-title { font-size: 16pt; }
    .header-divider { margin: 8px 0 10px 0; }

    .ledger-summary {
        width: 100%;
        margin-bottom: 12px;
        border: 1px solid #d6d6d6;
        border-collapse: collapse;
    }

    .ledger-summary td {
        width: 33.33%;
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

    .card-block {
        margin-bottom: 14px;
        page-break-inside: avoid;
    }

    .card-meta {
        width: 100%;
        border: 1px solid #cbd5e1;
        border-bottom: none;
        background: #f8fafc;
        border-collapse: collapse;
    }

    .card-meta td {
        padding: 6px 8px;
        font-size: 7.5pt;
    }

    .ledger-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .ledger-table th {
        background: #0f172a;
        color: #ffffff;
        font-size: 7pt;
        font-weight: 700;
        padding: 5px 6px;
        border: 1px solid #1e293b;
        text-align: left;
    }

    .ledger-table td {
        padding: 4px 6px;
        border: 1px solid #cbd5e1;
        font-size: 7.2pt;
        word-wrap: break-word;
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
            <span class="summary-value">{{ $selectedProduct ? "[{$selectedProduct->sku}] {$selectedProduct->name}" : 'Semua Barang' }}</span>
        </td>
    </tr>
</table>

@forelse($cards as $card)
<div class="card-block">
    <table class="card-meta">
        <tr>
            <td style="width:65%;">
                <strong>Gudang: {{ $card->warehouse_code }}</strong><br>
                Item Code: {{ $card->item_code }}<br>
                Item Name: {{ $card->item_name }}
            </td>
            <td style="width:35%; text-align:right;">
                Company: <strong>{{ $card->company }}</strong><br>
                Periode: <strong>{{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</strong>
            </td>
        </tr>
    </table>
    <table class="ledger-table">
        <thead>
            <tr>
                <th class="text-center" style="width:6%;">NO</th>
                <th class="text-center" style="width:12%;">DATE</th>
                <th style="width:24%;">TRANSACTION TYPE</th>
                <th style="width:22%;">TRANSACTION CODE</th>
                <th class="text-right" style="width:12%;">QTY IN</th>
                <th class="text-right" style="width:12%;">QTY OUT</th>
                <th class="text-right" style="width:12%;">BALANCE</th>
            </tr>
        </thead>
        <tbody>
            @foreach($card->rows as $row)
            <tr>
                <td class="text-center">{{ $row->no }}</td>
                <td class="text-center">{{ $row->date ? $row->date->format('d/m/Y') : '-' }}</td>
                <td>{{ $row->transaction_type }}</td>
                <td>{{ $row->transaction_code }}</td>
                <td class="text-right">{{ number_format($row->qty_in, 2, ',', '.') }}</td>
                <td class="text-right">{{ number_format($row->qty_out, 2, ',', '.') }}</td>
                <td class="text-right" style="font-weight:700;">{{ number_format($row->balance, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="text-right">TOTAL</td>
                <td class="text-right">{{ number_format($card->total_in, 2, ',', '.') }}</td>
                <td class="text-right">{{ number_format($card->total_out, 2, ',', '.') }}</td>
                <td class="text-right">{{ number_format($card->ending_balance, 2, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
</div>
@empty
<p style="text-align:center; padding:24px; color:#64748b;">Tidak ada data kartu stok pada periode &amp; filter yang dipilih.</p>
@endforelse
@endsection
