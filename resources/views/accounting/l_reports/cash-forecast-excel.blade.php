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
            <td colspan="9" class="font-bold" style="font-size: 14px; border: none;">PROYEKSI KAS (CASH FORECAST)</td>
        </tr>
        <tr>
            <td colspan="9" style="border: none;">
                Jatuh Tempo: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }} |
                Tipe Kas Awal: {{ $cashType === 'ALL' ? 'Semua (Kas & Bank)' : $cashType }}
            </td>
        </tr>
        <tr><td colspan="9" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>Jatuh Tempo</th>
                <th>No. Invoice</th>
                <th class="text-center">Tipe</th>
                <th>Customer / Supplier</th>
                <th class="text-center">Status</th>
                <th class="text-right">Masuk (Rp)</th>
                <th class="text-right">Keluar (Rp)</th>
                <th class="text-right">Proyeksi Saldo (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr style="background-color: #f8fafc;" class="font-bold">
                <td class="text-center">-</td>
                <td>{{ now()->format('d/m/Y') }}</td>
                <td>-</td>
                <td class="text-center">{{ $cashType }}</td>
                <td>Saldo Kas Awal Aktual</td>
                <td class="text-center">-</td>
                <td class="text-right">0</td>
                <td class="text-right">0</td>
                <td class="text-right">{{ round($openingBalance, 2) }}</td>
            </tr>
            @foreach($items as $i => $item)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $item->due_date ? \Carbon\Carbon::parse($item->due_date)->format('d/m/Y') : '-' }}</td>
                <td>{{ $item->invoice_number }}</td>
                <td class="text-center">{{ $item->type }}</td>
                <td>{{ $item->party_name }}</td>
                <td class="text-center">{{ $item->status_label }}</td>
                <td class="text-right">{{ round($item->inflow, 2) }}</td>
                <td class="text-right">{{ round($item->outflow, 2) }}</td>
                <td class="text-right">{{ round($item->running_balance, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9;" class="font-bold">
                <td colspan="6" class="text-right">TOTAL PROYEKSI &amp; SALDO AKHIR</td>
                <td class="text-right">{{ round($totalInflow, 2) }}</td>
                <td class="text-right">{{ round($totalOutflow, 2) }}</td>
                <td class="text-right">{{ round($closingBalance, 2) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
