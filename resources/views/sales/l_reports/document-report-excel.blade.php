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
        <tr>
            <td colspan="{{ count($columns) }}" class="font-bold text-left" style="font-size:14px; border:none;">
                {{ strtoupper($reportTitle) }} - {{ strtoupper($reportType) }}
                @if(!empty($showGroupByFilter))
                    ({{ $groupBy === 'by_customer' ? 'BY CUSTOMER' : 'BY ITEM' }})
                @endif
            </td>
        </tr>
        <tr><td colspan="{{ count($columns) }}" class="text-left" style="border:none;">Periode : {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</td></tr>
        <tr><td colspan="{{ count($columns) }}" style="border:none;"></td></tr>
        <thead>
            <tr>
                @foreach($columns as $col)
                <th>{{ $col['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
            <tr>
                @foreach($columns as $col)
                @php $val = $row[$col['key']] ?? '-'; @endphp
                <td class="text-{{ $col['align'] }}">
                    @if($col['format'] === 'number')
                        {{ round((float) $val, 0) }}
                    @elseif($col['format'] === 'int')
                        {{ (int) $val }}
                    @else
                        {{ $val }}
                    @endif
                </td>
                @endforeach
            </tr>
            @endforeach
            @if(!empty($totals))
            <tr class="font-bold" style="background-color:#f8fafc;">
                @foreach($columns as $idx => $col)
                    @if($idx === 0)
                        <td class="text-right">TOTAL</td>
                    @elseif(array_key_exists($col['key'], $totals))
                        <td class="text-right">{{ round((float) $totals[$col['key']], 0) }}</td>
                    @else
                        <td></td>
                    @endif
                @endforeach
            </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
