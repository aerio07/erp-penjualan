<html>
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        th { background-color: #f1f5f9; font-weight: bold; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
    </style>
</head>
<body>
    @if(($reportType ?? 'summary') === 'summary')
    <table>
        <tr>
            <td colspan="12" class="font-bold" style="font-size: 14px; border: none;">LAPORAN STATUS PEMENUHAN PURCHASE ORDER (SUMMARY)</td>
        </tr>
        <tr>
            <td colspan="12" style="border: none;">
                Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
            </td>
        </tr>
        <tr><td colspan="12" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>No. PO</th>
                <th>Tanggal PO</th>
                <th>Supplier</th>
                <th class="text-center">Status PO</th>
                <th class="text-right">Nilai Pesanan (Rp)</th>
                <th class="text-center">Penerimaan (LPB)</th>
                <th class="text-center">Penagihan (Invoice)</th>
                <th class="text-right">Total Tagihan (Rp)</th>
                <th class="text-right">Sudah Dibayar (Rp)</th>
                <th class="text-right">Sisa Hutang (Rp)</th>
                <th class="text-center">Status Bayar</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orders as $i => $order)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $order->po_number }}</td>
                <td>{{ $order->order_date ? $order->order_date->format('d/m/Y') : '-' }}</td>
                <td>{{ $order->supplier->name ?? '-' }}</td>
                <td class="text-center">{{ $order->status_label ?? (is_object($order->status) ? $order->status->label() : $order->status) }}</td>
                <td class="text-right">{{ round($order->total_amount, 0) }}</td>
                <td class="text-center">{{ (int) $order->net_qty_received }} / {{ (int) $order->qty_ordered_sum }}</td>
                <td class="text-center">{{ (int) $order->net_qty_invoiced }} / {{ (int) $order->net_qty_received }}</td>
                <td class="text-right">{{ round($order->effective_total_invoice, 0) }}</td>
                <td class="text-right">{{ round($order->total_paid_sum, 0) }}</td>
                <td class="text-right">{{ round($order->remaining_balance, 0) }}</td>
                <td class="text-center">{{ $order->payment_status_label }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <table>
        <tr>
            <td colspan="14" class="font-bold" style="font-size: 14px; border: none;">LAPORAN STATUS PEMENUHAN PURCHASE ORDER (DETAIL)</td>
        </tr>
        <tr>
            <td colspan="14" style="border: none;">
                Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
            </td>
        </tr>
        <tr><td colspan="14" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>No. PO</th>
                <th>Tanggal PO</th>
                <th>Supplier</th>
                <th>Kode Barang</th>
                <th>Nama Barang</th>
                <th class="text-right">Qty Order</th>
                <th class="text-right">Qty Terima (PB)</th>
                <th class="text-right">Sisa Terima</th>
                <th class="text-right">Qty Retur</th>
                <th class="text-right">Qty Invoice</th>
                <th class="text-right">Harga Satuan</th>
                <th class="text-right">Subtotal</th>
                <th class="text-center">Status PO</th>
            </tr>
        </thead>
        <tbody>
            @foreach($detailRows as $i => $d)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $d->po_number }}</td>
                <td>{{ $d->order_date?->format('d/m/Y') ?? '-' }}</td>
                <td>{{ $d->supplier_name }}</td>
                <td>{{ $d->item_code }}</td>
                <td>{{ $d->item_name }}</td>
                <td class="text-right">{{ round($d->qty_ordered, 0) }}</td>
                <td class="text-right">{{ round($d->qty_received, 0) }}</td>
                <td class="text-right">{{ round($d->qty_remaining, 0) }}</td>
                <td class="text-right">{{ round($d->qty_returned, 0) }}</td>
                <td class="text-right">{{ round($d->qty_invoiced, 0) }}</td>
                <td class="text-right">{{ round($d->unit_price, 0) }}</td>
                <td class="text-right">{{ round($d->subtotal, 0) }}</td>
                <td class="text-center">{{ $d->status_label }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</body>
</html>
