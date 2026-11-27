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
        <tr><td colspan="10" class="font-bold" style="font-size: 14px; border: none;">LAPORAN HUTANG JATUH TEMPO</td></tr>
        <tr>
            <td colspan="10" style="border: none;">
                Rentang: {{ $daysLabel }} |
                Supplier: {{ $selectedSupplier ? $selectedSupplier->name : 'Semua Supplier' }}
            </td>
        </tr>
        <tr><td colspan="10" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th>No. Invoice</th>
                <th>No. PO</th>
                <th>Supplier</th>
                <th>Tgl Invoice</th>
                <th>Jatuh Tempo</th>
                <th class="text-center">Sisa Hari</th>
                <th class="text-right">Total Tagihan (Rp)</th>
                <th class="text-right">Retur (Rp)</th>
                <th class="text-right">Dibayar (Rp)</th>
                <th class="text-right">Sisa Hutang (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoices as $inv)
            <tr>
                <td>{{ $inv->invoice_number }}</td>
                <td>{{ $inv->purchaseOrder?->po_number ?? '-' }}</td>
                <td>{{ $inv->purchaseOrder?->supplier?->name ?? 'Supplier Umum' }}</td>
                <td>{{ \Carbon\Carbon::parse($inv->invoice_date)->format('d/m/Y') }}</td>
                <td>{{ \Carbon\Carbon::parse($inv->due_date)->format('d/m/Y') }}</td>
                <td class="text-center">{{ $inv->days_remaining == 0 ? 'Hari Ini' : $inv->days_remaining . ' hari' }}</td>
                <td class="text-right">{{ round($inv->total_amount, 2) }}</td>
                <td class="text-right">{{ round($inv->total_reversed_amount, 2) }}</td>
                <td class="text-right">{{ round($inv->total_paid, 2) }}</td>
                <td class="text-right">{{ round($inv->outstanding_amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9;" class="font-bold">
                <td colspan="6" class="text-right">TOTAL KESELURUHAN</td>
                <td class="text-right">{{ round($totalInvoiceAmount, 2) }}</td>
                <td class="text-right">{{ round($totalReversedAmount, 2) }}</td>
                <td class="text-right">{{ round($totalPaidAmount, 2) }}</td>
                <td class="text-right">{{ round($totalUpcomingAmount, 2) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
