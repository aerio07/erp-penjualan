@extends('layouts.pdf')

@section('title', 'Rekap Pembelian per Barang')
@section('doc-title', 'REKAP PEMBELIAN PER BARANG')
@section('doc-subtitle', 'Periode ' . \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($dateTo)->format('d/m/Y'))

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
        width: 33.33%;
        padding: 6px 8px;
        border-right: 1px solid #d6d6d6;
        vertical-align: top;
    }

    .ledger-summary td:last-child { border-right: none; }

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

    .text-right { text-align: right; }
    .text-center { text-align: center; }
</style>
@endsection

@section('content')
    <table class="ledger-summary">
        <tr>
            <td>
                <span class="summary-label">Total Kuantitas Dibeli</span>
                <span class="summary-value">{{ number_format($totalItemsPurchased) }} Unit / Pcs</span>
            </td>
            <td>
                <span class="summary-label">Total Pengeluaran Belanja (DPP)</span>
                <span class="summary-value">Rp {{ number_format($totalSpend, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Rata-rata Belanja per Item</span>
                <span class="summary-value">Rp {{ number_format($totalItemsPurchased > 0 ? ($totalSpend / $totalItemsPurchased) : 0, 0, ',', '.') }}</span>
            </td>
        </tr>
    </table>

    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 14%;">SKU</th>
                <th style="width: 25%;">Nama Produk</th>
                <th style="width: 14%;">Kategori</th>
                <th style="width: 10%;" class="text-center">Qty Dibeli</th>
                <th style="width: 12%;" class="text-right">Total Nilai</th>
                <th style="width: 11%;" class="text-right">Rata-rata Beli</th>
                <th style="width: 9%;" class="text-center">Transaksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($products as $i => $p)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $p->sku }}</td>
                <td>{{ $p->name }}</td>
                <td>{{ $p->category_name }}</td>
                <td class="text-center">{{ number_format($p->total_qty ?: 0) }} {{ $p->unit }}</td>
                <td class="text-right">Rp {{ number_format($p->total_amount ?: 0, 0, ',', '.') }}</td>
                <td class="text-right">{{ $p->total_qty > 0 ? 'Rp ' . number_format($p->avg_price, 0, ',', '.') : '-' }}</td>
                <td class="text-center">{{ $p->transaction_count }} Invoice</td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="text-center">Tidak ada data pembelian produk pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="text-right">TOTAL KESELURUHAN</td>
                <td class="text-center">{{ number_format($totalItemsPurchased) }}</td>
                <td class="text-right">Rp {{ number_format($totalSpend, 0, ',', '.') }}</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>
@endsection
