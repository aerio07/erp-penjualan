@extends('layouts.pdf')

@section('title', 'Status Pemenuhan Purchase Order')
@section('doc-title', 'LAPORAN STATUS PEMENUHAN PURCHASE ORDER')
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
        width: 25%;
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
                <span class="summary-label">Total Purchase Order</span>
                <span class="summary-value">{{ number_format($totalOrdersCount) }} PO (Rp {{ number_format($totalOrdersAmount, 0, ',', '.') }})</span>
            </td>
            <td>
                <span class="summary-label">Total Ter-Invoice (Bersih)</span>
                <span class="summary-value">Rp {{ number_format($totalInvoicedAmount, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Hutang Terbayar</span>
                <span class="summary-value">Rp {{ number_format($totalPaidAmount, 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Sisa Hutang</span>
                <span class="summary-value">Rp {{ number_format($totalOutstandingAmount, 0, ',', '.') }}</span>
            </td>
        </tr>
    </table>

    @if(($reportType ?? 'summary') === 'summary')
    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 12%;">No. PO</th>
                <th style="width: 9%;">Tanggal</th>
                <th style="width: 17%;">Supplier</th>
                <th style="width: 9%;" class="text-center">Status PO</th>
                <th style="width: 11%;" class="text-right">Nilai PO</th>
                <th style="width: 8%;" class="text-center">Terima (LPB)</th>
                <th style="width: 8%;" class="text-center">Tagih</th>
                <th style="width: 11%;" class="text-right">Sisa Hutang</th>
                <th style="width: 11%;" class="text-center">Status Bayar</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $i => $order)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $order->po_number }}</td>
                <td>{{ $order->order_date ? $order->order_date->format('d/m/Y') : '-' }}</td>
                <td>{{ $order->supplier->name ?? '-' }}</td>
                <td class="text-center">{{ $order->status_label ?? (is_object($order->status) ? $order->status->label() : $order->status) }}</td>
                <td class="text-right">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                <td class="text-center">{{ number_format($order->net_qty_received) }} / {{ number_format($order->qty_ordered_sum) }}</td>
                <td class="text-center">{{ number_format($order->net_qty_invoiced) }} / {{ number_format($order->net_qty_received) }}</td>
                <td class="text-right">Rp {{ number_format($order->remaining_balance, 0, ',', '.') }}</td>
                <td class="text-center">{{ $order->payment_status_label }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="10" class="text-center">Tidak ada data Purchase Order pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    @else
    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width: 3%;" class="text-center">No</th>
                <th style="width: 10%;">No. PO</th>
                <th style="width: 7%;">Tgl</th>
                <th style="width: 13%;">Supplier</th>
                <th style="width: 8%;">Kode</th>
                <th style="width: 16%;">Nama Barang</th>
                <th style="width: 6%;" class="text-right">Order</th>
                <th style="width: 6%;" class="text-right">Terima</th>
                <th style="width: 6%;" class="text-right">Sisa</th>
                <th style="width: 6%;" class="text-right">Retur</th>
                <th style="width: 6%;" class="text-right">Inv</th>
                <th style="width: 13%;" class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($detailRows as $i => $d)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $d->po_number }}</td>
                <td>{{ $d->order_date?->format('d/m/Y') ?? '-' }}</td>
                <td>{{ $d->supplier_name }}</td>
                <td>{{ $d->item_code }}</td>
                <td>{{ $d->item_name }}</td>
                <td class="text-right">{{ number_format($d->qty_ordered, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($d->qty_received, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($d->qty_remaining, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($d->qty_returned, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($d->qty_invoiced, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($d->subtotal, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="12" class="text-center">Tidak ada data item Purchase Order pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    @endif
@endsection
