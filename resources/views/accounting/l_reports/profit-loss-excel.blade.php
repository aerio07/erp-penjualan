<table>
    <tr>
        <th colspan="3" style="font-size:14pt; font-weight:bold; text-align:left;">LAPORAN LABA RUGI (PROFIT &amp; LOSS)</th>
    </tr>
    <tr>
        <td colspan="3" style="text-align:left;">Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</td>
    </tr>
    <tr><td colspan="3"></td></tr>
    <tr>
        <th style="background:#0f172a; color:#ffffff; font-weight:bold;">Komponen Laporan</th>
        <th style="background:#0f172a; color:#ffffff; font-weight:bold; text-align:right;">Subtotal</th>
        <th style="background:#0f172a; color:#ffffff; font-weight:bold; text-align:right;">Total</th>
    </tr>
    <tr>
        <td colspan="3" style="font-weight:bold; background:#f1f5f9;">1. PENDAPATAN OPERASIONAL</td>
    </tr>
    <tr>
        <td>4-1100 Penjualan Barang</td>
        <td data-num="1">{{ round($salesRevenue) }}</td>
        <td></td>
    </tr>
    <tr>
        <td>4-1400 Pendapatan Penjualan Reject</td>
        <td data-num="1">{{ round($rejectRevenue) }}</td>
        <td></td>
    </tr>
    @if($otherRevenue > 0)
    <tr>
        <td>4-9100 Pendapatan Lain-lain</td>
        <td data-num="1">{{ round($otherRevenue) }}</td>
        <td></td>
    </tr>
    @endif
    @if($salesReturn > 0)
    <tr>
        <td>4-1200 Dikurangi: Retur Penjualan</td>
        <td data-num="1">{{ -round($salesReturn) }}</td>
        <td></td>
    </tr>
    @endif
    @if($salesDiscount > 0)
    <tr>
        <td>4-1300 Dikurangi: Potongan Penjualan</td>
        <td data-num="1">{{ -round($salesDiscount) }}</td>
        <td></td>
    </tr>
    @endif
    <tr>
        <td style="font-weight:bold;">TOTAL PENDAPATAN BERSIH</td>
        <td></td>
        <td data-num="1" style="font-weight:bold;">{{ round($netRevenue) }}</td>
    </tr>

    <tr>
        <td colspan="3" style="font-weight:bold; background:#f1f5f9;">2. BEBAN POKOK PENJUALAN (HPP)</td>
    </tr>
    <tr>
        <td>5-1100 HPP Penjualan Utama</td>
        <td data-num="1">{{ round($cogsNormal) }}</td>
        <td></td>
    </tr>
    <tr>
        <td>5-1400 HPP Penjualan Reject</td>
        <td data-num="1">{{ round($cogsReject) }}</td>
        <td></td>
    </tr>
    <tr>
        <td style="font-weight:bold;">TOTAL BEBAN POKOK PENJUALAN</td>
        <td></td>
        <td data-num="1" style="font-weight:bold;">{{ round($totalCogs) }}</td>
    </tr>

    <tr>
        <td colspan="2" style="font-weight:bold; background:#ede9fe;">LABA KOTOR (GROSS PROFIT)</td>
        <td data-num="1" style="font-weight:bold; background:#ede9fe;">{{ round($grossProfit) }}</td>
    </tr>

    <tr>
        <td colspan="3" style="font-weight:bold; background:#f1f5f9;">3. BEBAN OPERASIONAL &amp; LAIN-LAIN</td>
    </tr>
    <tr>
        <td>5-1300 Kerugian Persediaan Rusak (Write-off)</td>
        <td data-num="1">{{ round($damagedExpense) }}</td>
        <td></td>
    </tr>
    @if($purchaseReturn > 0)
    <tr>
        <td>5-1200 Pengurang Beban: Retur Pembelian</td>
        <td data-num="1">{{ -round($purchaseReturn) }}</td>
        <td></td>
    </tr>
    @endif
    @if($otherExpenses > 0)
    <tr>
        <td>Beban Operasional Lainnya</td>
        <td data-num="1">{{ round($otherExpenses) }}</td>
        <td></td>
    </tr>
    @endif
    <tr>
        <td style="font-weight:bold;">TOTAL BEBAN OPERASIONAL</td>
        <td></td>
        <td data-num="1" style="font-weight:bold;">{{ round($totalOperatingExpense) }}</td>
    </tr>

    <tr>
        <td colspan="2" style="font-weight:bold; background:#e2e8f0;">LABA / (RUGI) BERSIH</td>
        <td data-num="1" style="font-weight:bold; background:#e2e8f0;">{{ round($netProfit) }}</td>
    </tr>
</table>
