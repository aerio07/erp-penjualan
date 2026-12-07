@extends('layouts.pdf')

@section('title', 'Laporan Umur Piutang')
@section('doc-title', 'LAPORAN UMUR PIUTANG (AR AGING) - ' . $reportType)
@section('doc-subtitle', 'Customer: ' . $selectedCustomerName . ' • Kategori Umur: ' . $selectedBucketLabel . ' • Per Tanggal ' . now()->format('d/m/Y'))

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
        font-size: 7.2pt;
        font-weight: 800;
        padding: 6px 5px;
        border-top: 1px solid #dcdcdc;
        border-bottom: 1px solid #dcdcdc;
        text-transform: uppercase;
        text-align: left;
    }
    .ledger-table tbody td,
    .ledger-table tfoot td {
        font-size: 7.4pt;
        color: #222222;
        padding: 5px 5px;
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
@if($reportType === 'SUMMARY')
    <table class="ledger-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 21%;">Customer</th>
                <th class="text-right" style="width: 10%;">Tagihan</th>
                <th class="text-right" style="width: 10%;">Diterima</th>
                <th class="text-right" style="width: 10%;">Sisa Piutang</th>
                <th class="text-right" style="width: 9%;">Belum J.T</th>
                <th class="text-right" style="width: 9%;">1 - 30 Hr</th>
                <th class="text-right" style="width: 9%;">31 - 60 Hr</th>
                <th class="text-right" style="width: 9%;">61 - 90 Hr</th>
                <th class="text-right" style="width: 9%;">&gt; 90 Hr</th>
            </tr>
        </thead>
        <tbody>
            @forelse($summaryRows as $i => $row)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td><strong>{{ $row->customer_code !== '-' ? $row->customer_code . ' - ' : '' }}{{ $row->customer_name }}</strong></td>
                <td class="text-right">Rp {{ number_format($row->total_billed, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($row->total_received, 0, ',', '.') }}</td>
                <td class="text-right"><strong>Rp {{ number_format($row->total_receivable, 0, ',', '.') }}</strong></td>
                <td class="text-right">Rp {{ number_format($row->bucket_current, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($row->bucket_1_30, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($row->bucket_31_60, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($row->bucket_61_90, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($row->bucket_over_90, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="10" class="text-center" style="padding: 18px;">Tidak ada piutang beredar pada filter yang dipilih.</td>
            </tr>
            @endforelse
        </tbody>
        @if($summaryRows->isNotEmpty())
        <tfoot>
            <tr>
                <td colspan="2" class="text-right">TOTAL KESELURUHAN:</td>
                <td class="text-right">Rp {{ number_format($totalBilled, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($totalReceived, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($totalOutstanding, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($bucketCurrent, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($bucket1to30, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($bucket31to60, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($bucket61to90, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($bucketOver90, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
        @endif
    </table>
@else
    <table class="ledger-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 3%;">No</th>
                <th style="width: 13%;">Customer</th>
                <th style="width: 10%;">No. Invoice</th>
                <th style="width: 6%;">Tgl Inv</th>
                <th style="width: 6%;">J. Tempo</th>
                <th class="text-right" style="width: 9%;">Tagihan</th>
                <th class="text-right" style="width: 9%;">Diterima</th>
                <th class="text-right" style="width: 9%;">Sisa Piutang</th>
                <th class="text-right" style="width: 7%;">Belum J.T</th>
                <th class="text-right" style="width: 7%;">1 - 30 Hr</th>
                <th class="text-right" style="width: 7%;">31 - 60 Hr</th>
                <th class="text-right" style="width: 7%;">61 - 90 Hr</th>
                <th class="text-right" style="width: 7%;">&gt; 90 Hr</th>
            </tr>
        </thead>
        <tbody>
            @forelse($summaryRows as $cIdx => $row)
                @foreach($row->invoices as $invIdx => $inv)
                <tr>
                    <td class="text-center">{{ $invIdx === 0 ? $cIdx + 1 : '' }}</td>
                    <td>
                        @if($invIdx === 0)
                            <strong>{{ $row->customer_code !== '-' ? $row->customer_code . ' - ' : '' }}{{ $row->customer_name }}</strong>
                        @endif
                    </td>
                    <td>{{ $inv->invoice_number }}</td>
                    <td>{{ $inv->invoice_date ? $inv->invoice_date->format('d/m/Y') : '-' }}</td>
                    <td>{{ $inv->due_date ? $inv->due_date->format('d/m/Y') : '-' }}</td>
                    <td class="text-right">Rp {{ number_format($inv->total_paid + $inv->outstanding_amount, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($inv->total_paid, 0, ',', '.') }}</td>
                    <td class="text-right"><strong>Rp {{ number_format($inv->outstanding_amount, 0, ',', '.') }}</strong></td>
                    <td class="text-right">Rp {{ number_format($inv->aging_bucket === 'current' ? $inv->outstanding_amount : 0, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($inv->aging_bucket === '1_30' ? $inv->outstanding_amount : 0, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($inv->aging_bucket === '31_60' ? $inv->outstanding_amount : 0, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($inv->aging_bucket === '61_90' ? $inv->outstanding_amount : 0, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($inv->aging_bucket === 'over_90' ? $inv->outstanding_amount : 0, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            @empty
            <tr>
                <td colspan="13" class="text-center" style="padding: 18px;">Tidak ada piutang beredar pada filter yang dipilih.</td>
            </tr>
            @endforelse
        </tbody>
        @if($openInvoices->isNotEmpty())
        <tfoot>
            <tr>
                <td colspan="5" class="text-right">TOTAL KESELURUHAN:</td>
                <td class="text-right">Rp {{ number_format($totalBilled, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($totalReceived, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($totalOutstanding, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($bucketCurrent, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($bucket1to30, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($bucket31to60, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($bucket61to90, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($bucketOver90, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
        @endif
    </table>
@endif
@endsection
