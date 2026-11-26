@extends('layouts.pdf')

@section('title', 'Rekap Piutang per Customer')
@section('doc-title', 'LAPORAN REKAP PIUTANG PER CUSTOMER')
@section('doc-subtitle', $scopeLabel . ' • ' . ($selectedCustomer ? 'Customer: ' . $selectedCustomer->name : 'Semua Customer'))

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
            <th style="width: 11%;">Kode</th>
            <th style="width: 24%;">Nama Customer</th>
            <th class="text-center" style="width: 11%;">Invoice Aktif</th>
            <th class="text-right" style="width: 16%;">Total Piutang</th>
            <th style="width: 15%;">Invoice Tertua</th>
            <th style="width: 11%;">Jatuh Tempo</th>
            <th class="text-center" style="width: 12%;">Keterlambatan</th>
        </tr>
    </thead>
    <tbody>
        @forelse($customers as $c)
        <tr>
            <td>{{ $c->code }}</td>
            <td><strong>{{ $c->name }}</strong></td>
            <td class="text-center">{{ $c->open_invoices_count > 0 ? $c->open_invoices_count . ' Inv' : 'Lunas' }}</td>
            <td class="text-right"><strong>Rp {{ number_format($c->total_receivable, 0, ',', '.') }}</strong></td>
            <td>{{ $c->oldest_invoice_number ?? '-' }}</td>
            <td>{{ $c->oldest_due_date ? date('d/m/Y', strtotime($c->oldest_due_date)) : '-' }}</td>
            <td class="text-center">
                @if($c->max_overdue_days > 0)
                    Lewat {{ $c->max_overdue_days }} hari
                @elseif($c->total_receivable > 0)
                    Belum Jatuh Tempo
                @else
                    -
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" class="text-center" style="padding: 18px;">Tidak ada data piutang customer sesuai filter.</td>
        </tr>
        @endforelse
    </tbody>
    @if($customers->isNotEmpty())
    <tfoot>
        <tr>
            <td colspan="2" class="text-right">TOTAL KESELURUHAN ({{ $customers->count() }} CUSTOMER):</td>
            <td class="text-center">{{ number_format($totalOpenInvoices) }} Inv</td>
            <td class="text-right">Rp {{ number_format($totalAllReceivable, 0, ',', '.') }}</td>
            <td colspan="3"></td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection
