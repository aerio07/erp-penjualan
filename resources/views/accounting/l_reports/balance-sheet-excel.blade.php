<table>
    <tr>
        <th colspan="3" style="font-size:14pt; font-weight:bold; text-align:left;">LAPORAN NERACA (BALANCE SHEET)</th>
    </tr>
    <tr>
        <td colspan="3" style="text-align:left;">Per Tanggal: {{ \Carbon\Carbon::parse($asOfDate)->format('d/m/Y') }}</td>
    </tr>
    <tr><td colspan="3"></td></tr>
    <tr>
        <th style="background:#0f172a; color:#ffffff; font-weight:bold;">Kode Akun</th>
        <th style="background:#0f172a; color:#ffffff; font-weight:bold;">Nama Akun</th>
        <th style="background:#0f172a; color:#ffffff; font-weight:bold; text-align:right;">Saldo</th>
    </tr>
    <tr>
        <td colspan="3" style="font-weight:bold; background:#f1f5f9;">1. ASET (ASSETS)</td>
    </tr>
    @foreach($assets as $ast)
    <tr>
        <td>{{ $ast['code'] }}</td>
        <td>{{ $ast['name'] }}</td>
        <td data-num="1">{{ round((float) $ast['balance'], 2) }}</td>
    </tr>
    @endforeach
    <tr>
        <td colspan="2" style="font-weight:bold;">TOTAL ASET</td>
        <td data-num="1" style="font-weight:bold;">{{ round((float) $totalAssets, 2) }}</td>
    </tr>
    <tr><td colspan="3"></td></tr>
    <tr>
        <td colspan="3" style="font-weight:bold; background:#f1f5f9;">2. KEWAJIBAN (LIABILITIES)</td>
    </tr>
    @foreach($liabilities as $lia)
    <tr>
        <td>{{ $lia['code'] }}</td>
        <td>{{ $lia['name'] }}</td>
        <td data-num="1">{{ round((float) $lia['balance'], 2) }}</td>
    </tr>
    @endforeach
    <tr>
        <td colspan="2" style="font-weight:bold;">TOTAL KEWAJIBAN</td>
        <td data-num="1" style="font-weight:bold;">{{ round((float) $totalLiabilities, 2) }}</td>
    </tr>
    <tr><td colspan="3"></td></tr>
    <tr>
        <td colspan="3" style="font-weight:bold; background:#f1f5f9;">3. EKUITAS (EQUITY)</td>
    </tr>
    @foreach($equities as $eq)
    <tr>
        <td>{{ $eq['code'] }}</td>
        <td>{{ $eq['name'] }}</td>
        <td data-num="1">{{ round((float) $eq['balance'], 2) }}</td>
    </tr>
    @endforeach
    <tr>
        <td>-</td>
        <td>Laba / (Rugi) Berjalan</td>
        <td data-num="1">{{ round((float) $currentProfit, 2) }}</td>
    </tr>
    <tr>
        <td colspan="2" style="font-weight:bold;">TOTAL EKUITAS</td>
        <td data-num="1" style="font-weight:bold;">{{ round((float) $totalEquity, 2) }}</td>
    </tr>
    <tr>
        <td colspan="2" style="font-weight:bold;">TOTAL KEWAJIBAN + EKUITAS</td>
        <td data-num="1" style="font-weight:bold;">{{ round((float) $totalLiabilitiesAndEquity, 2) }}</td>
    </tr>
</table>
