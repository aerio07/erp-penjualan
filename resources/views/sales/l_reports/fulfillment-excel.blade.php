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
            <td colspan="11" class="font-bold" style="font-size: 14px; border: none;">LAPORAN STATUS PEMENUHAN SALES ORDER</td>
        </tr>
        <tr>
            <td colspan="11" style="border: none;">
                Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
            </td>
        </tr>
        <tr><td colspan="11" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>No. SO</th>
                <th>Tanggal SO</th>
                <th>Customer</th>
                <th class="text-center">Status SO</th>
                <th class="text-right">Nilai Pesanan (Rp)</th>
                <th class="text-center">Pengiriman (SJ)</th>
                <th class="text-center">Penagihan (Invoice)</th>
                <th class="text-right">Total Tagihan (Rp)</th>
                <th class="text-right">Sudah Dibayar (Rp)</th>
                <th class="text-right">Sisa Piutang (Rp)</th>
                <th class="text-center">Status Bayar</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orders as $i => $order)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $order->so_number }}</td>
                <td>{{ $order->order_date ? $order->order_date->format('d/m/Y') : '-' }}</td>
                <td>{{ $order->customer->name ?? '-' }}</td>
                <td class="text-center">{{ $order->status_label ?? (is_object($order->status) ? $order->status->label() : $order->status) }}</td>
                <td class="text-right">{{ round($order->total_amount, 2) }}</td>
                <td class="text-center">{{ (int) $order->net_qty_delivered }} / {{ (int) $order->qty_ordered_sum }}</td>
                <td class="text-center">{{ (int) $order->net_qty_invoiced }} / {{ (int) $order->net_qty_delivered }}</td>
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
