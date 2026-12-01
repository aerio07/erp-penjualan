<html>
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; }
        th { background-color: #f1f5f9; font-weight: bold; text-align: center; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
    </style>
</head>
<body>
    <table>
        <tr><td colspan="7" class="font-bold text-left" style="font-size:13px; border:none;">{{ $companyName }}</td></tr>
        <tr><td colspan="7" class="font-bold text-left" style="font-size:14px; border:none;">KARTU STOK</td></tr>
        <tr><td colspan="7" class="text-left" style="border:none;">Periode : {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</td></tr>
        <tr><td colspan="7" style="border:none;"></td></tr>

        @foreach($cards as $card)
        <tr>
            <td colspan="4" class="font-bold text-left" style="background-color:#f8fafc;">
                Gudang: {{ $card->warehouse_code }} | Item Code: {{ $card->item_code }} | Item Name: {{ $card->item_name }}
            </td>
            <td colspan="3" class="text-right" style="background-color:#f8fafc;">
                Company: {{ $card->company }}
            </td>
        </tr>
        <tr>
            <th>NO</th>
            <th>DATE</th>
            <th>TRANSACTION TYPE</th>
            <th>TRANSACTION CODE</th>
            <th>QTY IN</th>
            <th>QTY OUT</th>
            <th>BALANCE</th>
        </tr>
        @foreach($card->rows as $row)
        <tr>
            <td class="text-center">{{ $row->no }}</td>
            <td class="text-center">{{ $row->date ? $row->date->format('d/m/Y') : '-' }}</td>
            <td>{{ $row->transaction_type }}</td>
            <td>{{ $row->transaction_code }}</td>
            <td class="text-right">{{ round($row->qty_in, 2) }}</td>
            <td class="text-right">{{ round($row->qty_out, 2) }}</td>
            <td class="text-right font-bold">{{ round($row->balance, 2) }}</td>
        </tr>
        @endforeach
        <tr class="font-bold" style="background-color:#f8fafc;">
            <td colspan="4" class="text-right">TOTAL</td>
            <td class="text-right">{{ round($card->total_in, 2) }}</td>
            <td class="text-right">{{ round($card->total_out, 2) }}</td>
            <td class="text-right">{{ round($card->ending_balance, 2) }}</td>
        </tr>
        <tr><td colspan="7" style="border:none;"></td></tr>
        @endforeach
    </table>
</body>
</html>
