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
            <td colspan="10" class="font-bold" style="font-size: 14px; border: none;">LAPORAN UMUR PIUTANG (AR AGING)</td>
        </tr>
        <tr>
            <td colspan="10" style="border: none;">
                Customer: {{ $selectedCustomerName }} | Kategori Umur: {{ $selectedBucketLabel }} | Per Tanggal: {{ now()->format('d/m/Y') }}
            </td>
        </tr>
        <tr><td colspan="10" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>No. Invoice</th>
                <th>Customer</th>
                <th>Tgl Invoice</th>
                <th>Jatuh Tempo</th>
                <th class="text-center">Umur (Aging)</th>
                <th class="text-right">Tagihan Efektif (Rp)</th>
                <th class="text-right">Credit Note (Rp)</th>
                <th class="text-right">Debit Note (Rp)</th>
                <th class="text-right">Sisa Piutang (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($openInvoices as $i => $inv)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $inv->invoice_number }}</td>
                <td>{{ $inv->salesOrder?->customer?->name ?? '-' }}</td>
                <td>{{ $inv->invoice_date ? $inv->invoice_date->format('d/m/Y') : '-' }}</td>
                <td>{{ $inv->due_date ? $inv->due_date->format('d/m/Y') : '-' }}</td>
                <td class="text-center">
                    @if($inv->aging_bucket === 'current') Belum Jatuh Tempo
                    @elseif($inv->aging_bucket === '1_30') 1 - 30 Hari
                    @elseif($inv->aging_bucket === '31_60') 31 - 60 Hari
                    @elseif($inv->aging_bucket === '61_90') 61 - 90 Hari
                    @else &gt; 90 Hari
                    @endif
                </td>
                <td class="text-right">{{ round($inv->effective_total_amount, 2) }}</td>
                <td class="text-right">{{ round($inv->total_credit_note_amount, 2) }}</td>
                <td class="text-right">{{ round($inv->total_debit_note_amount, 2) }}</td>
                <td class="text-right">{{ round($inv->outstanding_amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9;" class="font-bold">
                <td colspan="9" class="text-right">TOTAL SISA PIUTANG</td>
                <td class="text-right">{{ round($totalOutstanding, 2) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
