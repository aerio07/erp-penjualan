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
    <table>
        <tr>
            <td colspan="12" class="font-bold" style="font-size: 14px; border: none;">LAPORAN STATUS PEMENUHAN PURCHASE ORDER</td>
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
                <td class="text-right">{{ round($order->total_amount, 2) }}</td>
                <td class="text-center">{{ (int) $order->net_qty_received }} / {{ (int) $order->qty_ordered_sum }}</td>
                <td class="text-center">{{ (int) $order->net_qty_invoiced }} / {{ (int) $order->net_qty_received }}</td>
                <td class="text-right">{{ round($order->effective_total_invoice, 2) }}</td>
                <td class="text-right">{{ round($order->total_paid_sum, 2) }}</td>
                <td class="text-right">{{ round($order->remaining_balance, 2) }}</td>
                <td class="text-center">{{ $order->payment_status_label }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
