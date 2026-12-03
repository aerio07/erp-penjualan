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
        <tr><td colspan="8" class="font-bold" style="font-size: 14px; border: none;">LAPORAN REKAP HUTANG PER VENDOR</td></tr>
        <tr>
            <td colspan="8" style="border: none;">
                Status Saldo: {{ $scopeLabel }} |
                Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }} |
                Vendor: {{ $selectedSupplier ? $selectedSupplier->name : 'Semua Vendor' }}
            </td>
        </tr>
        <tr><td colspan="8" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Vendor</th>
                <th>Telepon</th>
                <th class="text-center">Invoice Aktif</th>
                <th class="text-right">Total Hutang (Rp)</th>
                <th>Invoice Terlama</th>
                <th>Jatuh Tempo</th>
                <th class="text-center">Keterlambatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($suppliers as $s)
            <tr>
                <td>{{ $s->code }}</td>
                <td>{{ $s->name }}</td>
                <td>{{ $s->phone ?? '-' }}</td>
                <td class="text-center">{{ $s->open_invoices_count }}</td>
                <td class="text-right">{{ round($s->total_payable, 2) }}</td>
                <td>{{ $s->oldest_invoice_number ?? '-' }}</td>
                <td>{{ $s->oldest_due_date ? date('d/m/Y', strtotime($s->oldest_due_date)) : '-' }}</td>
                <td class="text-center">
                    @if($s->max_overdue_days > 0)
                        Lewat {{ $s->max_overdue_days }} hari
                    @elseif($s->total_payable > 0)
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
                <td colspan="3" class="text-right">TOTAL KESELURUHAN ({{ $suppliers->count() }} VENDOR)</td>
                <td class="text-center">{{ $totalOpenInvoices }}</td>
                <td class="text-right">{{ round($totalAllPayable, 2) }}</td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
