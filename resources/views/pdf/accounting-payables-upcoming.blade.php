@extends('layouts.pdf')

@section('title', 'Laporan Hutang Jatuh Tempo')
@section('doc-title', 'LAPORAN HUTANG JATUH TEMPO')
@section('doc-subtitle', 'Rentang: ' . $daysLabel . ' • ' . ($selectedSupplier ? 'Supplier: ' . $selectedSupplier->name : 'Semua Supplier'))

@section('extra_css')
<style>
    @page {
        margin: 12mm 10mm 12mm 10mm;
        size: a4 landscape;
    }
    body {
        padding: 24px 34px 30px 34px;
        font-size: 8pt;
    }
    .doc-header { margin-bottom: 9px; }
    .doc-title { font-size: 16pt; }
    .header-divider { margin: 10px 0 12px 0; }
    .ledger-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .ledger-table thead th {
        background: #f2f2f2;
        color: #111111;
        font-size: 7.4pt;
        font-weight: 800;
        padding: 6px 6px;
        border-top: 1px solid #dcdcdc;
        border-bottom: 1px solid #dcdcdc;
        text-transform: uppercase;
        text-align: left;
    }
    .ledger-table tbody td,
    .ledger-table tfoot td {
        font-size: 7.5pt;
        color: #222222;
        padding: 5px 6px;
        border-bottom: 1px solid #eeeeee;
        vertical-align: top;
    }
    .ledger-table tfoot td {
        background: #f7f7f7;
        border-top: 1.5px solid #222222;
        border-bottom: 1px solid #dcdcdc;
        font-weight: 800;
    }
    .text-right { text-align: right !important; }
    .text-center { text-align: center !important; }
</style>
@endsection

@section('content')
<table class="ledger-table">
    <thead>
        <tr>
            <th style="width: 13%;">No. Invoice</th>
            <th style="width: 19%;">Supplier</th>
            <th style="width: 9%;">Tgl Invoice</th>
            <th style="width: 9%;">Jatuh Tempo</th>
            <th class="text-center" style="width: 10%;">Sisa Hari</th>
            <th class="text-right" style="width: 10%;">Total Tagihan</th>
            <th class="text-right" style="width: 10%;">Retur (-)</th>
            <th class="text-right" style="width: 10%;">Dibayar (-)</th>
            <th class="text-right" style="width: 10%;">Sisa Hutang</th>
        </tr>
    </thead>
    <tbody>
        @forelse($invoices as $inv)
        <tr>
            <td>
                <strong>{{ $inv->invoice_number }}</strong><br>
                <span style="color:#666;">PO: {{ $inv->purchaseOrder?->po_number ?? '-' }}</span>
            </td>
            <td>{{ $inv->purchaseOrder?->supplier?->name ?? 'Supplier Umum' }}</td>
            <td>{{ \Carbon\Carbon::parse($inv->invoice_date)->format('d/m/Y') }}</td>
            <td>{{ \Carbon\Carbon::parse($inv->due_date)->format('d/m/Y') }}</td>
            <td class="text-center">{{ $inv->days_remaining == 0 ? 'Hari Ini' : $inv->days_remaining . ' hari' }}</td>
            <td class="text-right">Rp {{ number_format($inv->total_amount, 0, ',', '.') }}</td>
            <td class="text-right">{{ $inv->total_reversed_amount > 0 ? '- Rp ' . number_format($inv->total_reversed_amount, 0, ',', '.') : '-' }}</td>
            <td class="text-right">{{ $inv->total_paid > 0 ? '- Rp ' . number_format($inv->total_paid, 0, ',', '.') : '-' }}</td>
            <td class="text-right"><strong>Rp {{ number_format($inv->outstanding_amount, 0, ',', '.') }}</strong></td>
        </tr>
        @empty
        <tr>
            <td colspan="9" class="text-center" style="padding: 18px;">Tidak ada tagihan hutang yang akan jatuh tempo pada rentang {{ $daysLabel }}.</td>
        </tr>
        @endforelse
    </tbody>
    @if($invoices->isNotEmpty())
    <tfoot>
        <tr>
            <td colspan="5" class="text-right">TOTAL KESELURUHAN:</td>
            <td class="text-right">Rp {{ number_format($totalInvoiceAmount, 0, ',', '.') }}</td>
            <td class="text-right">- Rp {{ number_format($totalReversedAmount, 0, ',', '.') }}</td>
            <td class="text-right">- Rp {{ number_format($totalPaidAmount, 0, ',', '.') }}</td>
            <td class="text-right">Rp {{ number_format($totalUpcomingAmount, 0, ',', '.') }}</td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection
