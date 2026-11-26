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
            <td colspan="9" class="font-bold" style="font-size: 14px; border: none;">REKAP PEMBELIAN PER BARANG</td>
        </tr>
        <tr>
            <td colspan="9" style="border: none;">
                Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
            </td>
        </tr>
        <tr><td colspan="9" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th>SKU</th>
                <th>Nama Produk</th>
                <th>Kategori</th>
                <th class="text-center">Satuan</th>
                <th class="text-center">Qty Dibeli</th>
                <th class="text-right">Total Nilai Pembelian (Rp)</th>
                <th class="text-right">Rata-rata Harga Beli (Rp)</th>
                <th class="text-center">Jumlah Transaksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $i => $p)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $p->sku }}</td>
                <td>{{ $p->name }}</td>
                <td>{{ $p->category_name }}</td>
                <td class="text-center">{{ $p->unit ?? 'pcs' }}</td>
                <td class="text-center">{{ (int) ($p->total_qty ?: 0) }}</td>
                <td class="text-right">{{ round($p->total_amount ?: 0, 2) }}</td>
                <td class="text-right">{{ $p->total_qty > 0 ? round($p->avg_price, 2) : 0 }}</td>
                <td class="text-center">{{ (int) $p->transaction_count }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9;" class="font-bold">
                <td colspan="5" class="text-right">TOTAL KESELURUHAN</td>
                <td class="text-center">{{ (int) $totalItemsPurchased }}</td>
                <td class="text-right">{{ round($totalSpend, 2) }}</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
