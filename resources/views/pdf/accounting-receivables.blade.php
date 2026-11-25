@extends('layouts.pdf')

@section('title', 'Laporan Umur Piutang')
@section('doc-title', 'LAPORAN UMUR PIUTANG (AR AGING)')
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
    .doc-title { font-size: 17pt; }
    .header-divider { margin: 10px 0 12px 0; }

    .ledger-summary {
        width: 100%;
        margin-bottom: 12px;
        border: 1px solid #d6d6d6;
        border-collapse: collapse;
    }

    .ledger-summary td {
        width: 16.66%;
        padding: 6px 8px;
        border-right: 1px solid #d6d6d6;
        vertical-align: top;
    }

    .ledger-summary td:last-child { border-right: none; }

    .summary-label {
        display: block;
        font-size: 6.8pt;
        color: #666666;
        font-weight: 700;
        letter-spacing: .3px;
        text-transform: uppercase;
        margin-bottom: 2px;
    }

    .summary-value {
        display: block;
        font-size: 8.2pt;
        color: #111111;
        font-weight: 800;
        line-height: 1.25;
    }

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
    }

    .ledger-table tbody td,
    .ledger-table tfoot td {
        font-size: 7.6pt;
        color: #222222;
        padding: 6px 6px;
        border-bottom: 1px solid #eeeeee;
        vertical-align: top;
    }

    .ledger-table tfoot td {
        background: #f7f7f7;
        border-top: 1.5px solid #222222;
        border-bottom: 1px solid #dcdcdc;
        font-weight: 800;
    }
</style>
@endsection

@section('content')
    <table class="ledger-summary">
        <tr>
            <td>
                <span class="summary-label">Total Piutang</span>
                <span class="summary-value">Rp {{ number_format($totalOutstanding, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Belum Jatuh Tempo</span>
                <span class="summary-value">Rp {{ number_format($bucketCurrent, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">1 - 30 Hari</span>
                <span class="summary-value" style="color:#b45309;">Rp {{ number_format($bucket1to30, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">31 - 60 Hari</span>
                <span class="summary-value" style="color:#c2410c;">Rp {{ number_format($bucket31to60, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">61 - 90 Hari</span>
                <span class="summary-value" style="color:#b91c1c;">Rp {{ number_format($bucket61to90, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">&gt; 90 Hari</span>
                <span class="summary-value" style="color:#7f1d1d;">Rp {{ number_format($bucketOver90, 0, ',', '.') }}</span>
            </td>
        </tr>
    </table>

    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width: 4%; text-align:center;">No</th>
                <th style="width: 15%;">No. Invoice</th>
                <th style="width: 24%;">Customer</th>
                <th style="width: 10%;">Tgl Invoice</th>
                <th style="width: 10%;">Jatuh Tempo</th>
                <th style="width: 13%; text-align:center;">Umur (Aging)</th>
                <th style="width: 12%; text-align:right;">Tagihan Efektif</th>
                <th style="width: 12%; text-align:right;">Sisa Piutang</th>
            </tr>
        </thead>
        <tbody>
            @forelse($openInvoices as $i => $inv)
            <tr>
                <td style="text-align:center;">{{ $i + 1 }}</td>
                <td style="font-family:monospace;">{{ $inv->invoice_number }}</td>
                <td>{{ $inv->salesOrder?->customer?->name ?? '-' }}</td>
                <td>{{ $inv->invoice_date ? $inv->invoice_date->format('d/m/Y') : '-' }}</td>
                <td>{{ $inv->due_date ? $inv->due_date->format('d/m/Y') : '-' }}</td>
                <td style="text-align:center;">
                    @if($inv->aging_bucket === 'current') Belum Jatuh Tempo
                    @elseif($inv->aging_bucket === '1_30') 1 - 30 Hari
                    @elseif($inv->aging_bucket === '31_60') 31 - 60 Hari
                    @elseif($inv->aging_bucket === '61_90') 61 - 90 Hari
                    @else &gt; 90 Hari
                    @endif
                </td>
                <td style="text-align:right;">Rp {{ number_format($inv->effective_total_amount, 0, ',', '.') }}</td>
                <td style="text-align:right; font-weight:700; color:#b91c1c;">Rp {{ number_format($inv->outstanding_amount, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align:center; padding: 14px; color: #666666;">
                    Tidak ada piutang beredar pada filter yang dipilih.
                </td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="7" style="text-align:right;">TOTAL SISA PIUTANG:</td>
                <td style="text-align:right; color:#b91c1c;">Rp {{ number_format($totalOutstanding, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
@endsection
