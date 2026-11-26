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
        <tr><td colspan="8" class="font-bold" style="font-size: 14px; border: none;">LAPORAN REKAP PIUTANG PER CUSTOMER</td></tr>
        <tr>
            <td colspan="8" style="border: none;">
                Status Saldo: {{ $scopeLabel }} |
                Customer: {{ $selectedCustomer ? $selectedCustomer->name : 'Semua Customer' }}
            </td>
        </tr>
        <tr><td colspan="8" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Customer</th>
                <th>Telepon</th>
                <th class="text-center">Invoice Aktif</th>
                <th class="text-right">Total Piutang (Rp)</th>
                <th>Invoice Tertua</th>
                <th>Jatuh Tempo</th>
                <th class="text-center">Keterlambatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($customers as $c)
            <tr>
                <td>{{ $c->code }}</td>
                <td>{{ $c->name }}</td>
                <td>{{ $c->phone ?? '-' }}</td>
                <td class="text-center">{{ $c->open_invoices_count }}</td>
                <td class="text-right">{{ round($c->total_receivable, 2) }}</td>
                <td>{{ $c->oldest_invoice_number ?? '-' }}</td>
                <td>{{ $c->oldest_due_date ? date('d/m/Y', strtotime($c->oldest_due_date)) : '-' }}</td>
                <td class="text-center">
                    @if($c->max_overdue_days > 0)
                        Lewat {{ $c->max_overdue_days }} hari
                    @elseif($c->total_receivable > 0)
                        Belum Jatuh Tempo
                    @else
                        -
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9;" class="font-bold">
                <td colspan="3" class="text-right">TOTAL KESELURUHAN ({{ $customers->count() }} CUSTOMER)</td>
                <td class="text-center">{{ $totalOpenInvoices }}</td>
                <td class="text-right">{{ round($totalAllReceivable, 2) }}</td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
