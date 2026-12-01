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
    @if($reportType === 'summary')
    <table>
        <tr><td colspan="27" class="font-bold text-left" style="font-size:13px; border:none;">{{ $companyName }}</td></tr>
        <tr><td colspan="27" class="font-bold text-left" style="font-size:14px; border:none;">REPORT REKAP STOK - SUMMARY</td></tr>
        <tr><td colspan="27" class="text-left" style="border:none;">Periode : {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</td></tr>
        <tr><td colspan="27" style="border:none;"></td></tr>
        <thead>
            <tr>
                <th rowspan="3">No</th>
                <th rowspan="3">Company</th>
                <th rowspan="3">Warehouse</th>
                <th rowspan="3">Item Code</th>
                <th rowspan="3">Item Name</th>
                <th colspan="2">Opening Balance</th>
                <th colspan="10">Mutation In</th>
                <th colspan="8">Mutation Out</th>
                <th colspan="2">Closing Balance</th>
            </tr>
            <tr>
                <th rowspan="2">Qty</th>
                <th rowspan="2">Value</th>
                <th colspan="2">PURCHASE_RECEIPT</th>
                <th colspan="2">RETURN_INWARDS</th>
                <th colspan="2">TRANSFER_IN</th>
                <th colspan="2">ADJUSTMENT_IN</th>
                <th colspan="2">OPENING_BALANCE</th>
                <th colspan="2">SALES_ISSUE</th>
                <th colspan="2">PURCHASE_RETURN</th>
                <th colspan="2">TRANSFER_OUT</th>
                <th colspan="2">ADJUSTMENT_OUT</th>
                <th rowspan="2">Qty</th>
                <th rowspan="2">Value</th>
            </tr>
            <tr>
                <th>Qty</th><th>Value</th>
                <th>Qty</th><th>Value</th>
                <th>Qty</th><th>Value</th>
                <th>Qty</th><th>Value</th>
                <th>Qty</th><th>Value</th>
                <th>Qty</th><th>Value</th>
                <th>Qty</th><th>Value</th>
                <th>Qty</th><th>Value</th>
                <th>Qty</th><th>Value</th>
            </tr>
        </thead>
        <tbody>
            @foreach($summaryRows as $idx => $row)
            <tr>
                <td class="text-center">{{ $idx + 1 }}</td>
                <td>{{ $row->company }}</td>
                <td>{{ $row->warehouse_code }}</td>
                <td>{{ $row->item_code }}</td>
                <td>{{ $row->item_name }}</td>
                <td class="text-right">{{ round($row->opening_qty, 2) }}</td>
                <td class="text-right">{{ round($row->opening_value, 2) }}</td>
                <td class="text-right">{{ round($row->purchase_receipt_qty, 2) }}</td>
                <td class="text-right">{{ round($row->purchase_receipt_val, 2) }}</td>
                <td class="text-right">{{ round($row->return_in_qty, 2) }}</td>
                <td class="text-right">{{ round($row->return_in_val, 2) }}</td>
                <td class="text-right">{{ round($row->transfer_in_qty, 2) }}</td>
                <td class="text-right">{{ round($row->transfer_in_val, 2) }}</td>
                <td class="text-right">{{ round($row->adjustment_in_qty, 2) }}</td>
                <td class="text-right">{{ round($row->adjustment_in_val, 2) }}</td>
                <td class="text-right">{{ round($row->opening_in_qty, 2) }}</td>
                <td class="text-right">{{ round($row->opening_in_val, 2) }}</td>
                <td class="text-right">{{ round($row->sales_issue_qty, 2) }}</td>
                <td class="text-right">{{ round($row->sales_issue_val, 2) }}</td>
                <td class="text-right">{{ round($row->purchase_return_qty, 2) }}</td>
                <td class="text-right">{{ round($row->purchase_return_val, 2) }}</td>
                <td class="text-right">{{ round($row->transfer_out_qty, 2) }}</td>
                <td class="text-right">{{ round($row->transfer_out_val, 2) }}</td>
                <td class="text-right">{{ round($row->adjustment_out_qty, 2) }}</td>
                <td class="text-right">{{ round($row->adjustment_out_val, 2) }}</td>
                <td class="text-right font-bold">{{ round($row->closing_qty, 2) }}</td>
                <td class="text-right font-bold">{{ round($row->closing_value, 2) }}</td>
            </tr>
            @endforeach
            <tr class="font-bold" style="background-color:#f8fafc;">
                <td colspan="5" class="text-right">TOTAL</td>
                <td class="text-right">{{ round($summaryRows->sum('opening_qty'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('opening_value'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('purchase_receipt_qty'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('purchase_receipt_val'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('return_in_qty'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('return_in_val'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('transfer_in_qty'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('transfer_in_val'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('adjustment_in_qty'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('adjustment_in_val'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('opening_in_qty'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('opening_in_val'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('sales_issue_qty'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('sales_issue_val'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('purchase_return_qty'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('purchase_return_val'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('transfer_out_qty'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('transfer_out_val'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('adjustment_out_qty'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('adjustment_out_val'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('closing_qty'), 2) }}</td>
                <td class="text-right">{{ round($summaryRows->sum('closing_value'), 2) }}</td>
            </tr>
        </tbody>
    </table>
    @else
    <table>
        <tr><td colspan="17" class="font-bold text-left" style="font-size:13px; border:none;">{{ $companyName }}</td></tr>
        <tr><td colspan="17" class="font-bold text-left" style="font-size:14px; border:none;">REPORT REKAP STOK - DETAIL</td></tr>
        <tr><td colspan="17" class="text-left" style="border:none;">Periode : {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</td></tr>
        <tr><td colspan="17" style="border:none;"></td></tr>
        <thead>
            <tr>
                <th rowspan="2">NO</th>
                <th rowspan="2">COMPANY</th>
                <th rowspan="2">DATE</th>
                <th rowspan="2">WAREHOUSE</th>
                <th rowspan="2">ITEM CODE</th>
                <th rowspan="2">ITEM NAME</th>
                <th rowspan="2">TRANSACTION TYPE</th>
                <th rowspan="2">TRANSACTION CODE</th>
                <th rowspan="2">CUSTOMER / SUPPLIER</th>
                <th rowspan="2">TRANSACTION VALUE</th>
                <th colspan="3">QTY MUTATION</th>
                <th rowspan="2">COGS</th>
                <th colspan="3">MUTATION AMOUNT</th>
            </tr>
            <tr>
                <th>IN</th><th>OUT</th><th>BALANCE</th>
                <th>IN</th><th>OUT</th><th>BALANCE</th>
            </tr>
        </thead>
        <tbody>
            @foreach($detailRows as $idx => $row)
            <tr>
                <td class="text-center">{{ $idx + 1 }}</td>
                <td>{{ $row->company }}</td>
                <td>{{ $row->date->format('d/m/Y') }}</td>
                <td>{{ $row->warehouse_code }}</td>
                <td>{{ $row->item_code }}</td>
                <td>{{ $row->item_name }}</td>
                <td>{{ $row->transaction_type }}</td>
                <td>{{ $row->transaction_code }}</td>
                <td>{{ $row->party }}</td>
                <td class="text-right">{{ round($row->transaction_value, 2) }}</td>
                <td class="text-right">{{ round($row->qty_in, 2) }}</td>
                <td class="text-right">{{ round($row->qty_out, 2) }}</td>
                <td class="text-right font-bold">{{ round($row->qty_balance, 2) }}</td>
                <td class="text-right">{{ round($row->cogs, 2) }}</td>
                <td class="text-right">{{ round($row->amount_in, 2) }}</td>
                <td class="text-right">{{ round($row->amount_out, 2) }}</td>
                <td class="text-right font-bold">{{ round($row->amount_balance, 2) }}</td>
            </tr>
            @endforeach
            <tr class="font-bold" style="background-color:#f8fafc;">
                <td colspan="9" class="text-right">TOTAL</td>
                <td class="text-right">{{ round($detailRows->sum('transaction_value'), 2) }}</td>
                <td class="text-right">{{ round($detailRows->sum('qty_in'), 2) }}</td>
                <td class="text-right">{{ round($detailRows->sum('qty_out'), 2) }}</td>
                <td class="text-right">-</td>
                <td class="text-right">-</td>
                <td class="text-right">{{ round($detailRows->sum('amount_in'), 2) }}</td>
                <td class="text-right">{{ round($detailRows->sum('amount_out'), 2) }}</td>
                <td class="text-right">-</td>
            </tr>
        </tbody>
    </table>
    @endif
</body>
</html>
