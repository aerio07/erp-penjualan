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
@if($reportType === 'general_journal')
    <table>
        <tr><td colspan="7" class="font-bold" style="font-size: 14px; border: none;">LAPORAN GENERAL JOURNAL</td></tr>
        <tr><td colspan="7" style="border: none;">Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</td></tr>
        <tr><td colspan="7" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>No. Jurnal</th>
                <th>Sumber</th>
                <th>Kode Akun</th>
                <th>Nama Akun / Keterangan</th>
                <th class="text-right">Debit (Rp)</th>
                <th class="text-right">Kredit (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($entries as $entry)
                <tr style="background-color: #f8fafc;" class="font-bold">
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
                    <td>{{ $line->chartOfAccount->name ?? '-' }}{{ ($line->description && $line->description !== $entry->description) ? ' - ' . $line->description : '' }}</td>
                    <td class="text-right">{{ round($line->debit, 2) }}</td>
                    <td class="text-right">{{ round($line->credit, 2) }}</td>
                </tr>
                @endforeach
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9;" class="font-bold">
                <td colspan="5" class="text-right">TOTAL KESELURUHAN</td>
                <td class="text-right">{{ round($grandTotalDebit, 2) }}</td>
                <td class="text-right">{{ round($grandTotalCredit, 2) }}</td>
            </tr>
        </tfoot>
    </table>
@elseif($reportType === 'general_ledger')
    <table>
        <tr><td colspan="6" class="font-bold" style="font-size: 14px; border: none;">LAPORAN GENERAL LEDGER (BUKU BESAR)</td></tr>
        <tr>
            <td colspan="6" style="border: none;">
                Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }} |
                Akun: {{ $selectedAccount ? $selectedAccount->code . ' - ' . $selectedAccount->name : 'Semua Akun COA' }}
            </td>
        </tr>
        <tr><td colspan="6" style="border: none;"></td></tr>
    </table>
    @foreach($ledgerGroups as $group)
    <table style="margin-bottom: 14px;">
        <tr>
            <td colspan="6" class="font-bold" style="background-color: #e2e8f0;">
                {{ $group->account->code }} - {{ $group->account->name }} ({{ strtoupper($group->account->type) }})
            </td>
        </tr>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>No. Jurnal</th>
                <th>Keterangan</th>
                <th class="text-right">Debit (Rp)</th>
                <th class="text-right">Kredit (Rp)</th>
                <th class="text-right">Saldo Berjalan (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr style="background-color: #f8fafc;" class="font-bold">
                <td>{{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }}</td>
                <td>-</td>
                <td>Saldo Awal Periode</td>
                <td class="text-right">0</td>
                <td class="text-right">0</td>
                <td class="text-right">{{ round($group->openingBalance, 2) }}</td>
            </tr>
            @foreach($group->lines as $line)
            <tr>
                <td>{{ $line->journalEntry->entry_date ? $line->journalEntry->entry_date->format('d/m/Y') : '-' }}</td>
                <td>{{ $line->journalEntry->entry_number }}</td>
                <td>{{ $line->description ?? $line->journalEntry->description }}</td>
                <td class="text-right">{{ round($line->debit, 2) }}</td>
                <td class="text-right">{{ round($line->credit, 2) }}</td>
                <td class="text-right">{{ round($line->running_balance, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9;" class="font-bold">
                <td colspan="3" class="text-right">TOTAL MUTASI &amp; SALDO AKHIR</td>
                <td class="text-right">{{ round($group->totalDebit, 2) }}</td>
                <td class="text-right">{{ round($group->totalCredit, 2) }}</td>
                <td class="text-right">{{ round($group->endingBalance, 2) }}</td>
            </tr>
        </tfoot>
    </table>
    @endforeach
@elseif($reportType === 'trial_balance')
    <table>
        <tr><td colspan="5" class="font-bold" style="font-size: 14px; border: none;">LAPORAN TRIAL BALANCE (NERACA SALDO)</td></tr>
        <tr><td colspan="5" style="border: none;">Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</td></tr>
        <tr><td colspan="5" style="border: none;"></td></tr>
        <thead>
            <tr>
                <th>Kode COA</th>
                <th>Nama Akun</th>
                <th>Tipe</th>
                <th class="text-right">Total Debit (Rp)</th>
                <th class="text-right">Total Kredit (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($trialAccounts as $acc)
            <tr>
                <td>{{ $acc->code }}</td>
                <td>{{ $acc->name }}</td>
                <td>{{ ucfirst($acc->type) }}</td>
                <td class="text-right">{{ round($acc->total_debit, 2) }}</td>
                <td class="text-right">{{ round($acc->total_credit, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9;" class="font-bold">
                <td colspan="3" class="text-right">TOTAL KESELURUHAN</td>
                <td class="text-right">{{ round($grandTotalDebit, 2) }}</td>
                <td class="text-right">{{ round($grandTotalCredit, 2) }}</td>
            </tr>
        </tfoot>
    </table>
@endif
</body>
</html>
