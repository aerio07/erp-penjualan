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
            <td colspan="9" class="font-bold" style="font-size: 14px; border: none;">LAPORAN ARUS KAS (CASH FLOW)</td>
        </tr>
        <tr>
            <td colspan="9" style="border: none;">
                Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }} |
                Tipe: {{ $cashType === 'ALL' ? 'Semua (Kas & Bank)' : $cashType }}
            </td>
        </tr>
        <tr><td colspan="9" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>Tanggal</th>
                <th>No. Jurnal</th>
                <th class="text-center">Tipe</th>
                <th>Kode Akun</th>
                <th>Nama Akun Kas / Bank</th>
                <th>Keterangan</th>
                <th class="text-right">Masuk (Rp)</th>
                <th class="text-right">Keluar (Rp)</th>
                <th class="text-right">Saldo (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr style="background-color: #f8fafc;" class="font-bold">
                <td class="text-center">-</td>
                <td>{{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }}</td>
                <td>-</td>
                <td class="text-center">{{ $cashType }}</td>
                <td>-</td>
                <td>Saldo Awal Periode</td>
                <td>Posisi kas sebelum {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }}</td>
                <td class="text-right">0</td>
                <td class="text-right">0</td>
                <td class="text-right">{{ round($openingBalance, 2) }}</td>
            </tr>
            @foreach($mutations as $i => $m)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $m->date ? \Carbon\Carbon::parse($m->date)->format('d/m/Y') : '-' }}</td>
                <td>{{ $m->entry_number }}</td>
                <td class="text-center">{{ $m->cash_type }}</td>
                <td>{{ $m->account_code }}</td>
                <td>{{ $m->account_name }}</td>
                <td>{{ $m->description }}</td>
                <td class="text-right">{{ round($m->debit, 2) }}</td>
                <td class="text-right">{{ round($m->credit, 2) }}</td>
                <td class="text-right">{{ round($m->running_balance, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9;" class="font-bold">
                <td colspan="7" class="text-right">TOTAL MUTASI &amp; SALDO AKHIR</td>
                <td class="text-right">{{ round($totalInflow, 2) }}</td>
                <td class="text-right">{{ round($totalOutflow, 2) }}</td>
                <td class="text-right">{{ round($closingBalance, 2) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
