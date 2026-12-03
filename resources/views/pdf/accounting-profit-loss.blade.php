@extends('layouts.pdf')

@section('title', 'Laporan Laba Rugi')
@section('doc-title', 'LAPORAN LABA RUGI (PROFIT & LOSS)')
@section('doc-subtitle', 'Periode: ' . \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') . ' - ' . \Carbon\Carbon::parse($dateTo)->format('d/m/Y'))

@section('extra_css')
<style>
    @page {
        margin: 14mm 12mm 14mm 12mm;
        size: a4 portrait;
    }

    body {
        padding: 20px 28px 26px 28px;
        font-size: 9pt;
    }

    .ledger-table {
        width: 100%;
        border-collapse: collapse;
    }

    .ledger-table th {
        background: #0f172a;
        color: #ffffff;
        font-size: 8.5pt;
        font-weight: 700;
        padding: 6px 8px;
        border: 1px solid #1e293b;
        text-align: left;
    }

    .ledger-table td {
        padding: 5px 8px;
        border: 1px solid #cbd5e1;
        font-size: 8.5pt;
    }

    .section-row td {
        background: #f1f5f9;
        font-weight: 700;
        color: #0f172a;
    }

    .subtotal-row td {
        background: #f8fafc;
        font-weight: 700;
    }

    .grand-row td {
        background: #e2e8f0;
        font-weight: 800;
        font-size: 9.5pt;
        color: #0f172a;
    }
</style>
@endsection

@section('content')
<table class="ledger-table">
    <thead>
        <tr>
            <th>Komponen Laporan</th>
            <th style="text-align:right; width:140px;">Subtotal (Rp)</th>
            <th style="text-align:right; width:140px;">Total (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <tr class="section-row">
            <td colspan="3">1. PENDAPATAN OPERASIONAL</td>
        </tr>
        <tr>
            <td style="padding-left:20px;">4-1100 Penjualan Barang</td>
            <td style="text-align:right;">Rp {{ number_format($salesRevenue, 0, ',', '.') }}</td>
            <td></td>
        </tr>
        <tr>
            <td style="padding-left:20px;">4-1400 Pendapatan Penjualan Reject</td>
            <td style="text-align:right;">Rp {{ number_format($rejectRevenue, 0, ',', '.') }}</td>
            <td></td>
        </tr>
        @if($otherRevenue > 0)
        <tr>
            <td style="padding-left:20px;">4-9100 Pendapatan Lain-lain</td>
            <td style="text-align:right;">Rp {{ number_format($otherRevenue, 0, ',', '.') }}</td>
            <td></td>
        </tr>
        @endif
        @if($salesReturn > 0)
        <tr>
            <td style="padding-left:20px;">4-1200 Dikurangi: Retur Penjualan</td>
            <td style="text-align:right;">(Rp {{ number_format($salesReturn, 0, ',', '.') }})</td>
            <td></td>
        </tr>
        @endif
        @if($salesDiscount > 0)
        <tr>
            <td style="padding-left:20px;">4-1300 Dikurangi: Potongan Penjualan</td>
            <td style="text-align:right;">(Rp {{ number_format($salesDiscount, 0, ',', '.') }})</td>
            <td></td>
        </tr>
        @endif
        <tr class="subtotal-row">
            <td style="padding-left:20px;">TOTAL PENDAPATAN BERSIH</td>
            <td></td>
            <td style="text-align:right;">Rp {{ number_format($netRevenue, 0, ',', '.') }}</td>
        </tr>

        <tr class="section-row">
            <td colspan="3">2. BEBAN POKOK PENJUALAN (HPP)</td>
        </tr>
        <tr>
            <td style="padding-left:20px;">5-1100 HPP Penjualan Utama</td>
            <td style="text-align:right;">Rp {{ number_format($cogsNormal, 0, ',', '.') }}</td>
            <td></td>
        </tr>
        <tr>
            <td style="padding-left:20px;">5-1400 HPP Penjualan Reject</td>
            <td style="text-align:right;">Rp {{ number_format($cogsReject, 0, ',', '.') }}</td>
            <td></td>
        </tr>
        <tr class="subtotal-row">
            <td style="padding-left:20px;">TOTAL BEBAN POKOK PENJUALAN</td>
            <td></td>
            <td style="text-align:right;">(Rp {{ number_format($totalCogs, 0, ',', '.') }})</td>
        </tr>

        <tr class="grand-row">
            <td colspan="2">LABA KOTOR (GROSS PROFIT)</td>
            <td style="text-align:right;">Rp {{ number_format($grossProfit, 0, ',', '.') }}</td>
        </tr>

        <tr class="section-row">
            <td colspan="3">3. BEBAN OPERASIONAL &amp; LAIN-LAIN</td>
        </tr>
        <tr>
            <td style="padding-left:20px;">5-1300 Kerugian Persediaan Rusak (Write-off)</td>
            <td style="text-align:right;">Rp {{ number_format($damagedExpense, 0, ',', '.') }}</td>
            <td></td>
        </tr>
        @if($purchaseReturn > 0)
        <tr>
            <td style="padding-left:20px;">5-1200 Pengurang Beban: Retur Pembelian</td>
            <td style="text-align:right;">(Rp {{ number_format($purchaseReturn, 0, ',', '.') }})</td>
            <td></td>
        </tr>
        @endif
        @if($otherExpenses > 0)
        <tr>
            <td style="padding-left:20px;">Beban Operasional Lainnya</td>
            <td style="text-align:right;">Rp {{ number_format($otherExpenses, 0, ',', '.') }}</td>
            <td></td>
        </tr>
        @endif
        <tr class="subtotal-row">
            <td style="padding-left:20px;">TOTAL BEBAN OPERASIONAL</td>
            <td></td>
            <td style="text-align:right;">(Rp {{ number_format($totalOperatingExpense, 0, ',', '.') }})</td>
        </tr>

        <tr class="grand-row">
            <td colspan="2">LABA / (RUGI) BERSIH</td>
            <td style="text-align:right;">Rp {{ number_format($netProfit, 0, ',', '.') }}</td>
        </tr>
    </tbody>
</table>
@endsection
