@extends('layouts.pdf')

@section('title', 'Laporan Neraca')
@section('doc-title', 'LAPORAN NERACA (BALANCE SHEET)')
@section('doc-subtitle', 'Per Tanggal: ' . \Carbon\Carbon::parse($asOfDate)->format('d/m/Y'))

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

    .total-row td {
        background: #e2e8f0;
        font-weight: 700;
        color: #0f172a;
    }
</style>
@endsection

@section('content')
@php
    $fmtBs = function ($val): string {
        $num = round((float) $val, 2);
        $dec = (abs($num - round($num)) >= 0.005) ? 2 : 0;
        return number_format($num, $dec, ',', '.');
    };
@endphp
<table class="ledger-table">
    <thead>
        <tr>
            <th style="width: 18%;">Kode Akun</th>
            <th>Nama Akun</th>
            <th style="width: 24%; text-align: right;">Saldo</th>
        </tr>
    </thead>
    <tbody>
        <tr class="section-row">
            <td colspan="3">1. ASET (ASSETS)</td>
        </tr>
        @forelse($assets as $ast)
        <tr>
            <td>{{ $ast['code'] }}</td>
            <td>{{ $ast['name'] }}</td>
            <td style="text-align: right;">{{ $fmtBs($ast['balance']) }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="3" style="text-align: center; color: #64748b;">Tidak ada saldo akun aset.</td>
        </tr>
        @endforelse
        <tr class="total-row">
            <td colspan="2" style="text-align: right;">TOTAL ASET</td>
            <td style="text-align: right;">{{ $fmtBs($totalAssets) }}</td>
        </tr>

        <tr class="section-row">
            <td colspan="3">2. KEWAJIBAN (LIABILITIES)</td>
        </tr>
        @forelse($liabilities as $lia)
        <tr>
            <td>{{ $lia['code'] }}</td>
            <td>{{ $lia['name'] }}</td>
            <td style="text-align: right;">{{ $fmtBs($lia['balance']) }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="3" style="text-align: center; color: #64748b;">Tidak ada saldo akun kewajiban.</td>
        </tr>
        @endforelse
        <tr class="total-row">
            <td colspan="2" style="text-align: right;">TOTAL KEWAJIBAN</td>
            <td style="text-align: right;">{{ $fmtBs($totalLiabilities) }}</td>
        </tr>

        <tr class="section-row">
            <td colspan="3">3. EKUITAS (EQUITY)</td>
        </tr>
        @foreach($equities as $eq)
        <tr>
            <td>{{ $eq['code'] }}</td>
            <td>{{ $eq['name'] }}</td>
            <td style="text-align: right;">{{ $fmtBs($eq['balance']) }}</td>
        </tr>
        @endforeach
        <tr>
            <td>-</td>
            <td>Laba / (Rugi) Berjalan</td>
            <td style="text-align: right;">{{ $fmtBs($currentProfit) }}</td>
        </tr>
        <tr class="total-row">
            <td colspan="2" style="text-align: right;">TOTAL EKUITAS</td>
            <td style="text-align: right;">{{ $fmtBs($totalEquity) }}</td>
        </tr>
        <tr class="total-row">
            <td colspan="2" style="text-align: right;">TOTAL KEWAJIBAN + EKUITAS</td>
            <td style="text-align: right;">{{ $fmtBs($totalLiabilitiesAndEquity) }}</td>
        </tr>
    </tbody>
</table>
@endsection
