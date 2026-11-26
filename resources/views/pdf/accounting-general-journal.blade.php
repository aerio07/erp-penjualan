@extends('layouts.pdf')

@php
    $typeTitles = [
        'general_journal' => 'LAPORAN GENERAL JOURNAL',
        'general_ledger'  => 'LAPORAN GENERAL LEDGER (BUKU BESAR)',
        'trial_balance'   => 'LAPORAN TRIAL BALANCE (NERACA SALDO)',
    ];
    $docTitle = $typeTitles[$reportType] ?? 'LAPORAN GENERAL JOURNAL';
    $subtitle = 'Periode ' . \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($dateTo)->format('d/m/Y');
    if ($selectedAccount) {
        $subtitle .= ' • Akun: ' . $selectedAccount->code . ' - ' . $selectedAccount->name;
    }
@endphp

@section('title', $docTitle)
@section('doc-title', $docTitle)
@section('doc-subtitle', $subtitle)

@section('extra_css')
<style>
    @page {
        margin: 12mm 10mm 12mm 10mm;
        size: a4 landscape;
    }
    body {
        padding: 24px 34px 30px 34px;
        font-size: 8pt;
    }
    .doc-header { margin-bottom: 9px; }
    .doc-title { font-size: 16pt; }
    .header-divider { margin: 10px 0 12px 0; }
    .ledger-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .ledger-table thead th {
        background: #f2f2f2;
        color: #111111;
        font-size: 7.4pt;
        font-weight: 800;
        padding: 6px 6px;
        border-top: 1px solid #dcdcdc;
        border-bottom: 1px solid #dcdcdc;
        text-transform: uppercase;
        text-align: left;
    }
    .ledger-table tbody td,
    .ledger-table tfoot td {
        font-size: 7.5pt;
        color: #222222;
        padding: 5px 6px;
        border-bottom: 1px solid #eeeeee;
        vertical-align: top;
    }
    .ledger-table tfoot td {
        background: #f7f7f7;
        border-top: 1.5px solid #222222;
        border-bottom: 1px solid #dcdcdc;
        font-weight: 800;
    }
    .text-right { text-align: right !important; }
    .text-center { text-align: center !important; }
    .journal-header-row td {
        background: #f8fafc;
        font-weight: 700;
    }
</style>
@endsection

@section('content')
@if($reportType === 'general_journal')
    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 14%;">No. Jurnal</th>
                <th style="width: 14%;">Sumber</th>
                <th style="width: 11%;">Kode Akun</th>
                <th style="width: 27%;">Nama Akun / Keterangan</th>
                <th class="text-right" style="width: 12%;">Debit</th>
                <th class="text-right" style="width: 12%;">Kredit</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $entry)
                <tr class="journal-header-row">
                    <td>{{ $entry->entry_date ? $entry->entry_date->format('d/m/Y') : '-' }}</td>
                    <td>{{ $entry->entry_number }}</td>
                    <td>{{ $entry->source_label }}</td>
                    <td colspan="4">{{ $entry->description ?: '-' }}</td>
                </tr>
                @foreach($entry->lines as $line)
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>{{ $line->chartOfAccount->code ?? '-' }}</td>
                    <td>
                        <strong>{{ $line->chartOfAccount->name ?? '-' }}</strong>
                        @if($line->description && $line->description !== $entry->description)
                            <br><span style="color:#666;">{{ $line->description }}</span>
                        @endif
                    </td>
                    <td class="text-right">{{ $line->debit > 0 ? 'Rp ' . number_format($line->debit, 0, ',', '.') : '-' }}</td>
                    <td class="text-right">{{ $line->credit > 0 ? 'Rp ' . number_format($line->credit, 0, ',', '.') : '-' }}</td>
                </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 18px;">Tidak ada jurnal Posted pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-right">TOTAL KESELURUHAN:</td>
                <td class="text-right">Rp {{ number_format($grandTotalDebit, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($grandTotalCredit, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
@elseif($reportType === 'general_ledger')
    @forelse($ledgerGroups as $group)
        <div style="margin: {{ !$loop->first ? '14px' : '0' }} 0 6px 0; font-weight: 800; font-size: 9pt;">
            {{ $group->account->code }} - {{ $group->account->name }} ({{ strtoupper($group->account->type) }})
        </div>
        <table class="ledger-table">
            <thead>
                <tr>
                    <th style="width: 11%;">Tanggal</th>
                    <th style="width: 15%;">No. Jurnal</th>
                    <th style="width: 35%;">Keterangan</th>
                    <th class="text-right" style="width: 13%;">Debit</th>
                    <th class="text-right" style="width: 13%;">Kredit</th>
                    <th class="text-right" style="width: 13%;">Saldo</th>
                </tr>
            </thead>
            <tbody>
                <tr class="journal-header-row">
                    <td>{{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }}</td>
                    <td>-</td>
                    <td><em>Saldo Awal Periode</em></td>
                    <td class="text-right">-</td>
                    <td class="text-right">-</td>
                    <td class="text-right">Rp {{ number_format($group->openingBalance, 0, ',', '.') }}</td>
                </tr>
                @forelse($group->lines as $line)
                <tr>
                    <td>{{ $line->journalEntry->entry_date ? $line->journalEntry->entry_date->format('d/m/Y') : '-' }}</td>
                    <td>{{ $line->journalEntry->entry_number }}</td>
                    <td>{{ $line->description ?? $line->journalEntry->description }}</td>
                    <td class="text-right">{{ $line->debit > 0 ? 'Rp ' . number_format($line->debit, 0, ',', '.') : '-' }}</td>
                    <td class="text-right">{{ $line->credit > 0 ? 'Rp ' . number_format($line->credit, 0, ',', '.') : '-' }}</td>
                    <td class="text-right">Rp {{ number_format($line->running_balance, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 12px;">Tidak ada mutasi pada periode ini.</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-right">TOTAL MUTASI &amp; SALDO AKHIR:</td>
                    <td class="text-right">Rp {{ number_format($group->totalDebit, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($group->totalCredit, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($group->endingBalance, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    @empty
        <table class="ledger-table">
            <tbody>
                <tr><td class="text-center" style="padding: 18px;">Tidak ada akun yang memiliki saldo maupun mutasi pada periode ini.</td></tr>
            </tbody>
        </table>
    @endforelse
@elseif($reportType === 'trial_balance')
    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width: 14%;">Kode COA</th>
                <th style="width: 42%;">Nama Akun</th>
                <th style="width: 14%;">Tipe</th>
                <th class="text-right" style="width: 15%;">Total Debit</th>
                <th class="text-right" style="width: 15%;">Total Kredit</th>
            </tr>
        </thead>
        <tbody>
            @foreach($trialAccounts as $acc)
            <tr>
                <td>{{ $acc->code }}</td>
                <td>{{ $acc->name }}</td>
                <td>{{ ucfirst($acc->type) }}</td>
                <td class="text-right">{{ $acc->total_debit > 0 ? 'Rp ' . number_format($acc->total_debit, 0, ',', '.') : '-' }}</td>
                <td class="text-right">{{ $acc->total_credit > 0 ? 'Rp ' . number_format($acc->total_credit, 0, ',', '.') : '-' }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="text-right">TOTAL KESELURUHAN:</td>
                <td class="text-right">Rp {{ number_format($grandTotalDebit, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($grandTotalCredit, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
@endif
@endsection
