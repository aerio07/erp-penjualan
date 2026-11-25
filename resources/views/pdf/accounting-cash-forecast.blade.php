@extends('layouts.pdf')

@section('title', 'Proyeksi Kas')
@section('doc-title', 'PROYEKSI KAS')
@section('doc-subtitle', 'Jatuh Tempo ' . \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($dateTo)->format('d/m/Y') . ' • Tipe Kas Awal: ' . ($cashType === 'ALL' ? 'Semua (Kas & Bank)' : $cashType))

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

    .doc-header {
        margin-bottom: 9px;
    }

    .doc-title {
        font-size: 17pt;
    }

    .header-divider {
        margin: 10px 0 12px 0;
    }

    .ledger-summary {
        width: 100%;
        margin-bottom: 12px;
        border: 1px solid #d6d6d6;
        border-collapse: collapse;
    }

    .ledger-summary td {
        width: 25%;
        padding: 6px 8px;
        border-right: 1px solid #d6d6d6;
        vertical-align: top;
    }

    .ledger-summary td:last-child {
        border-right: none;
    }

    .summary-label {
        display: block;
        font-size: 7pt;
        color: #666666;
        font-weight: 700;
        letter-spacing: .4px;
        text-transform: uppercase;
        margin-bottom: 2px;
    }

    .summary-value {
        display: block;
        font-size: 8.5pt;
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

    .opening-row td {
        background: #fafafa;
        font-weight: 700;
    }
</style>
@endsection

@section('content')
    <table class="ledger-summary">
        <tr>
            <td>
                <span class="summary-label">Saldo Kas Awal</span>
                <span class="summary-value">Rp {{ number_format($openingBalance, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Est. Piutang Masuk</span>
                <span class="summary-value" style="color:#047857;">+ Rp {{ number_format($totalInflow, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Est. Hutang Keluar</span>
                <span class="summary-value" style="color:#b91c1c;">- Rp {{ number_format($totalOutflow, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Proyeksi Saldo Akhir</span>
                <span class="summary-value" style="color:{{ $closingBalance < 0 ? '#b91c1c' : '#111111' }};">Rp {{ number_format($closingBalance, 0, ',', '.') }}</span>
            </td>
        </tr>
    </table>

    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width: 4%; text-align:center;">No</th>
                <th style="width: 10%;">Jatuh Tempo</th>
                <th style="width: 14%;">No. Invoice</th>
                <th style="width: 8%; text-align:center;">Tipe</th>
                <th style="width: 24%;">Customer / Supplier</th>
                <th style="width: 9%; text-align:center;">Status</th>
                <th style="width: 10%; text-align:right;">Masuk (Rp)</th>
                <th style="width: 10%; text-align:right;">Keluar (Rp)</th>
                <th style="width: 11%; text-align:right;">Proyeksi Saldo</th>
            </tr>
        </thead>
        <tbody>
            <tr class="opening-row">
                <td style="text-align:center;">-</td>
                <td>{{ now()->format('d/m/Y') }}</td>
                <td>-</td>
                <td style="text-align:center;">{{ $cashType }}</td>
                <td>Saldo Kas Awal Aktual</td>
                <td style="text-align:center;">-</td>
                <td style="text-align:right;">-</td>
                <td style="text-align:right;">-</td>
                <td style="text-align:right;">Rp {{ number_format($openingBalance, 0, ',', '.') }}</td>
            </tr>
            @forelse($items as $i => $item)
            <tr>
                <td style="text-align:center;">{{ $i + 1 }}</td>
                <td>{{ $item->due_date ? \Carbon\Carbon::parse($item->due_date)->format('d/m/Y') : '-' }}</td>
                <td style="font-family:monospace;">{{ $item->invoice_number }}</td>
                <td style="text-align:center;">{{ $item->type }}</td>
                <td>{{ $item->party_name }}</td>
                <td style="text-align:center;">{{ $item->status_label }}</td>
                <td style="text-align:right; color:#047857;">{{ $item->inflow > 0 ? number_format($item->inflow, 0, ',', '.') : '-' }}</td>
                <td style="text-align:right; color:#b91c1c;">{{ $item->outflow > 0 ? number_format($item->outflow, 0, ',', '.') : '-' }}</td>
                <td style="text-align:right; font-weight:700;">Rp {{ number_format($item->running_balance, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="9" style="text-align:center; padding: 14px; color: #666666;">
                    Tidak ada tagihan piutang atau hutang yang jatuh tempo pada periode ini.
                </td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6" style="text-align:right;">TOTAL PROYEKSI &amp; SALDO AKHIR:</td>
                <td style="text-align:right; color:#047857;">Rp {{ number_format($totalInflow, 0, ',', '.') }}</td>
                <td style="text-align:right; color:#b91c1c;">Rp {{ number_format($totalOutflow, 0, ',', '.') }}</td>
                <td style="text-align:right;">Rp {{ number_format($closingBalance, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
@endsection
