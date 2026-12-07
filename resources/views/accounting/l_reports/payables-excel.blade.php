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
@if($reportType === 'SUMMARY')
    <table>
        <tr><td colspan="10" class="font-bold" style="font-size: 14px; border: none;">LAPORAN UMUR HUTANG (AP AGING) - SUMMARY</td></tr>
        <tr><td colspan="10" style="border: none;">Supplier: {{ $selectedSupplierName }} | Kategori Umur: {{ $selectedBucketLabel }} | Per Tanggal: {{ now()->format('d/m/Y') }}</td></tr>
        <tr><td colspan="10" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>Supplier</th>
                <th class="text-right">Total Tagihan (Rp)</th>
                <th class="text-right">Total Dibayar (Rp)</th>
                <th class="text-right">Sisa Hutang (Rp)</th>
                <th class="text-right">Belum Jatuh Tempo (Rp)</th>
                <th class="text-right">1 - 30 Hari (Rp)</th>
                <th class="text-right">31 - 60 Hari (Rp)</th>
                <th class="text-right">61 - 90 Hari (Rp)</th>
                <th class="text-right">&gt; 90 Hari (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($summaryRows as $i => $row)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $row->supplier_code !== '-' ? $row->supplier_code . ' - ' : '' }}{{ $row->supplier_name }}</td>
                <td class="text-right">{{ round($row->total_billed) }}</td>
                <td class="text-right">{{ round($row->total_paid) }}</td>
                <td class="text-right">{{ round($row->total_payable) }}</td>
                <td class="text-right">{{ round($row->bucket_current) }}</td>
                <td class="text-right">{{ round($row->bucket_1_30) }}</td>
                <td class="text-right">{{ round($row->bucket_31_60) }}</td>
                <td class="text-right">{{ round($row->bucket_61_90) }}</td>
                <td class="text-right">{{ round($row->bucket_over_90) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9;" class="font-bold">
                <td colspan="2" class="text-right">TOTAL KESELURUHAN</td>
                <td class="text-right">{{ round($totalBilled) }}</td>
                <td class="text-right">{{ round($totalPaid) }}</td>
                <td class="text-right">{{ round($totalOutstanding) }}</td>
                <td class="text-right">{{ round($bucketCurrent) }}</td>
                <td class="text-right">{{ round($bucket1to30) }}</td>
                <td class="text-right">{{ round($bucket31to60) }}</td>
                <td class="text-right">{{ round($bucket61to90) }}</td>
                <td class="text-right">{{ round($bucketOver90) }}</td>
            </tr>
        </tfoot>
    </table>
@else
    <table>
        <tr><td colspan="13" class="font-bold" style="font-size: 14px; border: none;">LAPORAN UMUR HUTANG (AP AGING) - DETAIL</td></tr>
        <tr><td colspan="13" style="border: none;">Supplier: {{ $selectedSupplierName }} | Kategori Umur: {{ $selectedBucketLabel }} | Per Tanggal: {{ now()->format('d/m/Y') }}</td></tr>
        <tr><td colspan="13" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>Supplier</th>
                <th>No. Invoice</th>
                <th>Tgl Invoice</th>
                <th>Jatuh Tempo</th>
                <th class="text-right">Total Tagihan (Rp)</th>
                <th class="text-right">Total Dibayar (Rp)</th>
                <th class="text-right">Sisa Hutang (Rp)</th>
                <th class="text-right">Belum Jatuh Tempo (Rp)</th>
                <th class="text-right">1 - 30 Hari (Rp)</th>
                <th class="text-right">31 - 60 Hari (Rp)</th>
                <th class="text-right">61 - 90 Hari (Rp)</th>
                <th class="text-right">&gt; 90 Hari (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($summaryRows as $sIdx => $row)
                @foreach($row->invoices as $invIdx => $inv)
                <tr>
                    <td class="text-center">{{ $invIdx === 0 ? $sIdx + 1 : '' }}</td>
                    <td>{{ $invIdx === 0 ? (($row->supplier_code !== '-' ? $row->supplier_code . ' - ' : '') . $row->supplier_name) : '' }}</td>
                    <td>{{ $inv->invoice_number }}</td>
                    <td>{{ $inv->invoice_date ? $inv->invoice_date->format('d/m/Y') : '-' }}</td>
                    <td>{{ $inv->due_date ? $inv->due_date->format('d/m/Y') : '-' }}</td>
                    <td class="text-right">{{ round($inv->total_paid + $inv->outstanding_amount) }}</td>
                    <td class="text-right">{{ round($inv->total_paid) }}</td>
                    <td class="text-right">{{ round($inv->outstanding_amount) }}</td>
                    <td class="text-right">{{ $inv->aging_bucket === 'current' ? round($inv->outstanding_amount) : 0 }}</td>
                    <td class="text-right">{{ $inv->aging_bucket === '1_30' ? round($inv->outstanding_amount) : 0 }}</td>
                    <td class="text-right">{{ $inv->aging_bucket === '31_60' ? round($inv->outstanding_amount) : 0 }}</td>
                    <td class="text-right">{{ $inv->aging_bucket === '61_90' ? round($inv->outstanding_amount) : 0 }}</td>
                    <td class="text-right">{{ $inv->aging_bucket === 'over_90' ? round($inv->outstanding_amount) : 0 }}</td>
                </tr>
                @endforeach
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9;" class="font-bold">
                <td colspan="5" class="text-right">TOTAL KESELURUHAN</td>
                <td class="text-right">{{ round($totalBilled) }}</td>
                <td class="text-right">{{ round($totalPaid) }}</td>
                <td class="text-right">{{ round($totalOutstanding) }}</td>
                <td class="text-right">{{ round($bucketCurrent) }}</td>
                <td class="text-right">{{ round($bucket1to30) }}</td>
                <td class="text-right">{{ round($bucket31to60) }}</td>
                <td class="text-right">{{ round($bucket61to90) }}</td>
                <td class="text-right">{{ round($bucketOver90) }}</td>
            </tr>
        </tfoot>
    </table>
@endif
</body>
</html>
