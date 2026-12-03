@extends('layouts.pdf')

@section('title', $reportTitle . ' - ' . ucfirst($reportType))
@section('doc-title', strtoupper($reportTitle) . ' (' . strtoupper($reportType) . (!empty($showGroupByFilter) ? ' - ' . ($groupBy === 'by_customer' ? 'BY CUSTOMER' : 'BY ITEM') : '') . ')')
@section('doc-subtitle', 'Periode: ' . \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') . ' - ' . \Carbon\Carbon::parse($dateTo)->format('d/m/Y'))

@section('extra_css')
<style>
    @page {
        margin: 12mm 10mm 12mm 10mm;
        size: a4 landscape;
    }

    body {
        padding: 20px 28px 26px 28px;
        font-size: 7.5pt;
    }

    .doc-header { margin-bottom: 8px; }
    .doc-title { font-size: 15pt; }
    .header-divider { margin: 8px 0 10px 0; }

    .ledger-table {
        width: 100%;
        border-collapse: collapse;
    }

    .ledger-table th {
        background: #0f172a;
        color: #ffffff;
        font-size: 7pt;
        font-weight: 700;
        padding: 5px 5px;
        border: 1px solid #1e293b;
        text-align: left;
    }

    .ledger-table td {
        padding: 4px 5px;
        border: 1px solid #cbd5e1;
        font-size: 7pt;
        vertical-align: top;
    }

    .ledger-table tfoot td {
        background: #f1f5f9;
        font-weight: 800;
        border-top: 2px solid #334155;
    }

    .text-right { text-align: right !important; }
    .text-center { text-align: center !important; }
</style>
@endsection

@section('content')
<table class="ledger-table">
    <thead>
        <tr>
            @foreach($columns as $col)
            <th class="text-{{ $col['align'] }}">{{ $col['label'] }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $row)
        <tr>
            @foreach($columns as $col)
            @php $val = $row[$col['key']] ?? '-'; @endphp
            <td class="text-{{ $col['align'] }}">
                @if($col['format'] === 'number')
                    {{ number_format((float) $val, 0, ',', '.') }}
                @elseif($col['format'] === 'int')
                    {{ (int) $val }}
                @else
                    {{ $val }}
                @endif
            </td>
            @endforeach
        </tr>
        @empty
        <tr>
            <td colspan="{{ count($columns) }}" class="text-center" style="padding:18px;">Tidak ada data pada periode yang dipilih.</td>
        </tr>
        @endforelse
    </tbody>
    @if($rows->isNotEmpty() && !empty($totals))
    <tfoot>
        <tr>
            @foreach($columns as $idx => $col)
                @if($idx === 0)
                    <td class="text-right">TOTAL</td>
                @elseif(array_key_exists($col['key'], $totals))
                    <td class="text-right">{{ number_format((float) $totals[$col['key']], 0, ',', '.') }}</td>
                @else
                    <td></td>
                @endif
            @endforeach
        </tr>
    </tfoot>
    @endif
</table>
@endsection
