@extends('layouts.app')
@section('title', 'General Journal')
@section('page-title', 'General Journal')

@section('content')
<div class="animate-in flex flex-col gap-6" x-data="{
    reportType: '{{ $reportType }}',
    errorMsg: '',
    getValues() {
        const form = this.$refs.filterForm;
        return {
            reportType: form?.querySelector('[name=report_type]')?.value || '',
            dateFrom: form?.querySelector('[name=date_from]')?.value || '',
            dateTo: form?.querySelector('[name=date_to]')?.value || '',
            accountId: form?.querySelector('[name=chart_of_account_id]')?.value || '',
        };
    },
    validateInputs() {
        const { reportType, dateFrom, dateTo } = this.getValues();
        if (!reportType) {
            this.errorMsg = 'Type laporan wajib dipilih terlebih dahulu.';
            return false;
        }
        if (!dateFrom || !dateTo) {
            this.errorMsg = 'Tanggal Mulai (Start) dan Tanggal Akhir (End) wajib diisi terlebih dahulu.';
            return false;
        }
        if (dateFrom > dateTo) {
            this.errorMsg = 'Tanggal Mulai tidak boleh lebih besar dari Tanggal Akhir.';
            return false;
        }
        this.errorMsg = '';
        return true;
    },
    get queryParams() {
        const { reportType, dateFrom, dateTo, accountId } = this.getValues();
        const params = {
            report_type: reportType,
            date_from: dateFrom,
            date_to: dateTo,
        };
        if (accountId) {
            params.chart_of_account_id = accountId;
        }
        return new URLSearchParams(params).toString();
    },
    submitView(e) {
        if (!this.validateInputs()) {
            e.preventDefault();
            return false;
        }
        return true;
    },
    exportPdf() {
        if (!this.validateInputs()) return;
        window.open('{{ route('accounting.reports.general-journal.pdf') }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route('accounting.reports.general-journal.excel') }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>General Journal</h1>
            <p>Laporan jurnal terpusat (Posted): General Journal, General Ledger (Buku Besar), dan Trial Balance (Neraca Saldo)</p>
        </div>
    </div>

    @if(session('error'))
    <div class="alert alert-danger" style="margin-bottom: 0; display: flex; align-items: center; gap: 10px;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size: 18px;"></i>
        <div>{{ session('error') }}</div>
    </div>
    @endif

    {{-- Filter Card (Model Horizontal Rapi seperti Laporan Arus Kas) --}}
    <div class="card mb-0">
        <div class="card-header">
            <h3>Filter Laporan General Journal</h3>
        </div>
        <div class="card-body">
            @can('accounting.reports.general-journal.view')
            <form x-ref="filterForm" method="GET" action="{{ route('accounting.reports.general-journal') }}" @submit="submitView($event)" novalidate>
                <input type="hidden" name="view" value="1">

                <div class="form-row form-row-3" style="margin-bottom: 18px; align-items: center;">
                    {{-- Kiri: Type --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Type <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="report_type" x-model="reportType" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="">-- Pilih Tipe --</option>
                                <option value="general_journal" {{ $reportType === 'general_journal' ? 'selected' : '' }}>General Journal</option>
                                <option value="general_ledger" {{ $reportType === 'general_ledger' ? 'selected' : '' }}>General Ledger</option>
                                <option value="trial_balance" {{ $reportType === 'trial_balance' ? 'selected' : '' }}>Trial Balance</option>
                            </select>
                        </div>
                    </div>

                    {{-- Tengah: Akun COA (Opsional & Searchable untuk semua tipe) --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Akun COA</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="chart_of_account_id"
                                :options="$accounts"
                                :value="$accountId"
                                placeholder="-- Semua Akun COA --"
                                search-placeholder="Cari kode atau nama akun COA..."
                            />
                        </div>
                    </div>

                    {{-- Kanan: Period (Start & End) --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Period <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;">
                            <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control" style="height: 40px !important; width: 100% !important;" title="Tanggal Mulai">
                            <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control" style="height: 40px !important; width: 100% !important;" title="Tanggal Akhir">
                        </div>
                    </div>
                </div>

                <template x-if="errorMsg">
                    <div style="margin-bottom: 14px; padding: 10px 14px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; color: #b91c1c; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span x-text="errorMsg"></span>
                    </div>
                </template>

                <hr style="border:none; border-top:1px solid var(--border); margin: 0 0 18px 0;">

                {{-- 4 Action Buttons Centered --}}
                <div class="flex flex-wrap justify-center items-center gap-3">
                    <button type="submit" class="btn btn-primary" style="height:40px; padding:0 18px; font-weight:600;">
                        <i class="fa-solid fa-eye"></i> View Report
                    </button>
                    <button type="button" @click="exportPdf()" class="btn btn-danger" style="height:40px; padding:0 18px; font-weight:600;">
                        <i class="fa-solid fa-file-pdf"></i> Export to PDF
                    </button>
                    <button type="button" @click="exportExcel()" class="btn btn-success" style="height:40px; padding:0 18px; font-weight:600; background:#16a34a; color:#fff; border-color:#16a34a;">
                        <i class="fa-solid fa-file-excel"></i> Export to Excel
                    </button>
                    <a href="{{ route('accounting.reports.general-journal') }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
                        <i class="fa-solid fa-rotate-left"></i> Clear
                    </a>
                </div>
            </form>
            @endcan
        </div>
    </div>

    @if(!$hasViewed)
        <div class="card mb-0">
            <div class="table-responsive mb-0">
                <table class="erp-table">
                    <tbody>
                        <tr>
                            <td class="text-center py-10 text-slate-400 font-sans">
                                No data found. Silakan pilih <strong>Type</strong> dan <strong>Period</strong> terlebih dahulu, lalu klik <strong>View Report</strong>.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($reportType === 'general_journal')
        {{-- Summary Cards: General Journal --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="stat-card border-l-4 border-[#0284c7]">
                <div class="stat-icon" style="background:#e0f2fe; color:#0284c7;">
                    <i class="fa-solid fa-book"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Jurnal (Posted)</div>
                    <div class="stat-value">{{ $entries->count() }} Jurnal</div>
                </div>
            </div>
            <div class="stat-card border-l-4 border-[#16a34a]">
                <div class="stat-icon" style="background:#d1fae5; color:#059669;">
                    <i class="fa-solid fa-arrow-down-short-wide"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Debit</div>
                    <div class="stat-value" style="color:var(--success);">Rp {{ number_format($grandTotalDebit, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="stat-card border-l-4 border-[#dc2626]">
                <div class="stat-icon" style="background:#fee2e2; color:#dc2626;">
                    <i class="fa-solid fa-arrow-up-short-wide"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Kredit</div>
                    <div class="stat-value" style="color:var(--danger);">Rp {{ number_format($grandTotalCredit, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="stat-card border-l-4 {{ $isBalanced ? 'border-[#16a34a]' : 'border-[#dc2626]' }}">
                <div class="stat-icon" style="background:{{ $isBalanced ? '#d1fae5' : '#fee2e2' }}; color:{{ $isBalanced ? '#059669' : '#dc2626' }};">
                    <i class="fa-solid {{ $isBalanced ? 'fa-circle-check' : 'fa-triangle-exclamation' }}"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Status Keseimbangan</div>
                    <div class="stat-value" style="color:{{ $isBalanced ? 'var(--success)' : 'var(--danger)' }};">
                        {{ $isBalanced ? 'Balanced' : 'Unbalanced' }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Table: General Journal --}}
        <div class="card mb-0">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <h3>General Journal (Semua Transaksi Jurnal Posted)</h3>
                <span style="font-size:12px; color:var(--text-secondary);">
                    Periode {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
                    &bull; {{ $entries->count() }} jurnal
                </span>
            </div>
            <div class="table-responsive mb-0">
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th style="width:95px; white-space:nowrap;">Tanggal</th>
                            <th style="width:140px; white-space:nowrap;">No. Jurnal</th>
                            <th style="width:150px;">Sumber</th>
                            <th style="width:110px;">Kode Akun</th>
                            <th>Nama Akun / Keterangan</th>
                            <th style="text-align:right; width:150px;">Debit (Rp)</th>
                            <th style="text-align:right; width:150px;">Kredit (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($entries as $entry)
                            <tr style="background:#f8fafc;">
                                <td style="font-weight:600; white-space:nowrap;">{{ $entry->entry_date ? $entry->entry_date->format('d/m/Y') : '-' }}</td>
                                <td style="font-family:monospace; font-weight:700; white-space:nowrap;">
                                    @can('accounting.journals.view')
                                    <a href="{{ route('accounting.journals.show', $entry->id) }}" style="color:var(--primary); text-decoration:none;">
                                        {{ $entry->entry_number }}
                                    </a>
                                    @endcan
                                </td>
                                <td>
                                    <span class="badge {{ $entry->reference_type ? 'badge-confirmed' : 'badge-secondary' }}">
                                        {{ $entry->source_label }}
                                    </span>
                                </td>
                                <td colspan="4" style="font-weight:600; color:#0f172a;">
                                    {{ $entry->description ?: '-' }}
                                </td>
                            </tr>
                            @foreach($entry->lines as $line)
                            <tr>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td style="font-family:monospace; color:var(--text-secondary);">{{ $line->chartOfAccount->code ?? '-' }}</td>
                                <td>
                                    <span style="font-weight:600;">{{ $line->chartOfAccount->name ?? '-' }}</span>
                                    @if($line->description && $line->description !== $entry->description)
                                        <div style="font-size:11.5px; color:var(--text-secondary);">{{ $line->description }}</div>
                                    @endif
                                </td>
                                <td style="text-align:right; font-weight:600; color:#059669;">
                                    {{ $line->debit > 0 ? 'Rp ' . number_format($line->debit, 0, ',', '.') : '-' }}
                                </td>
                                <td style="text-align:right; font-weight:600; color:#dc2626;">
                                    {{ $line->credit > 0 ? 'Rp ' . number_format($line->credit, 0, ',', '.') : '-' }}
                                </td>
                            </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-8 text-slate-400 font-sans">
                                    Tidak ada jurnal berstatus Posted pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background:#f1f5f9; font-weight:800;">
                            <td colspan="5" style="text-align:right;">TOTAL KESELURUHAN:</td>
                            <td style="text-align:right; color:#059669;">Rp {{ number_format($grandTotalDebit, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#dc2626;">Rp {{ number_format($grandTotalCredit, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @elseif($reportType === 'general_ledger')
        @php
            $endingBalance = $selectedAccount
                ? ($ledgerGroups->first()?->endingBalance ?? $openingBalance)
                : $ledgerGroups->sum('endingBalance');
        @endphp
        {{-- Summary Cards: General Ledger --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="stat-card border-l-4 border-[#0284c7]">
                <div class="stat-icon" style="background:#e0f2fe; color:#0284c7;">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">{{ $selectedAccount ? 'Saldo Awal' : 'Jumlah Akun Aktif' }}</div>
                    <div class="stat-value">
                        @if($selectedAccount)
                            Rp {{ number_format($openingBalance, 0, ',', '.') }}
                        @else
                            {{ $ledgerGroups->count() }} Akun
                        @endif
                    </div>
                </div>
            </div>
            <div class="stat-card border-l-4 border-[#16a34a]">
                <div class="stat-icon" style="background:#d1fae5; color:#059669;">
                    <i class="fa-solid fa-circle-arrow-down"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Debit Periode</div>
                    <div class="stat-value" style="color:var(--success);">Rp {{ number_format($grandTotalDebit, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="stat-card border-l-4 border-[#dc2626]">
                <div class="stat-icon" style="background:#fee2e2; color:#dc2626;">
                    <i class="fa-solid fa-circle-arrow-up"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Kredit Periode</div>
                    <div class="stat-value" style="color:var(--danger);">Rp {{ number_format($grandTotalCredit, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="stat-card border-l-4 border-[#7e22ce]">
                <div class="stat-icon" style="background:#f3e8ff; color:#7e22ce;">
                    <i class="fa-solid fa-sack-dollar"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">{{ $selectedAccount ? 'Saldo Akhir' : 'Total Saldo Akhir' }}</div>
                    <div class="stat-value" style="color:var(--primary);">Rp {{ number_format($endingBalance, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>

        {{-- Table(s): General Ledger --}}
        @forelse($ledgerGroups as $group)
        <div class="card mb-0">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <div>
                    <h3>General Ledger: {{ $group->account->code }} - {{ $group->account->name }}</h3>
                    <div style="font-size:12px; color:var(--text-secondary); margin-top:2px;">
                        Tipe: <strong>{{ strtoupper($group->account->type) }}</strong> &bull; Saldo Normal: <strong>{{ strtoupper($group->account->normal_balance) }}</strong>
                    </div>
                </div>
                <span style="font-size:12px; color:var(--text-secondary);">
                    Periode {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
                    &bull; {{ $group->lines->count() }} mutasi
                </span>
            </div>
            <div class="table-responsive mb-0">
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th style="width:105px; white-space:nowrap;">Tanggal</th>
                            <th style="width:150px; white-space:nowrap;">No. Jurnal</th>
                            <th>Keterangan Transaksi</th>
                            <th style="text-align:right; width:150px;">Debit (Rp)</th>
                            <th style="text-align:right; width:150px;">Kredit (Rp)</th>
                            <th style="text-align:right; width:165px;">Saldo Berjalan (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="background:#f8fafc; font-weight:700;">
                            <td>{{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }}</td>
                            <td>-</td>
                            <td><em>Saldo Awal Periode</em></td>
                            <td style="text-align:right;">-</td>
                            <td style="text-align:right;">-</td>
                            <td style="text-align:right; color:var(--primary);">Rp {{ number_format($group->openingBalance, 0, ',', '.') }}</td>
                        </tr>
                        @forelse($group->lines as $line)
                        <tr>
                            <td>{{ $line->journalEntry->entry_date ? $line->journalEntry->entry_date->format('d/m/Y') : '-' }}</td>
                            <td style="font-family:monospace; font-weight:600;">
                                @can('accounting.journals.view')
                                <a href="{{ route('accounting.journals.show', $line->journalEntry->id) }}" style="color:var(--primary); text-decoration:none;">
                                    {{ $line->journalEntry->entry_number }}
                                </a>
                                @endcan
                            </td>
                            <td>{{ $line->description ?? $line->journalEntry->description }}</td>
                            <td style="text-align:right; font-weight:600; color:#059669;">
                                {{ $line->debit > 0 ? 'Rp ' . number_format($line->debit, 0, ',', '.') : '-' }}
                            </td>
                            <td style="text-align:right; font-weight:600; color:#dc2626;">
                                {{ $line->credit > 0 ? 'Rp ' . number_format($line->credit, 0, ',', '.') : '-' }}
                            </td>
                            <td style="text-align:right; font-weight:700; color:#0f172a;">
                                Rp {{ number_format($line->running_balance, 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-slate-400 font-sans">
                                Tidak ada transaksi mutasi Posted pada rentang tanggal ini.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background:#f1f5f9; font-weight:800;">
                            <td colspan="3" style="text-align:right;">TOTAL MUTASI &amp; SALDO AKHIR:</td>
                            <td style="text-align:right; color:#059669;">Rp {{ number_format($group->totalDebit, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#dc2626;">Rp {{ number_format($group->totalCredit, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:var(--primary);">Rp {{ number_format($group->endingBalance, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @empty
        <div class="card mb-0">
            <div class="table-responsive mb-0">
                <table class="erp-table">
                    <tbody>
                        <tr>
                            <td class="text-center py-8 text-slate-400 font-sans">
                                Tidak ada akun yang memiliki saldo maupun mutasi Posted pada periode ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        @endforelse
    @elseif($reportType === 'trial_balance')
        {{-- Summary Cards: Trial Balance --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="stat-card border-l-4 border-[#16a34a]">
                <div class="stat-icon" style="background:#d1fae5; color:#059669;">
                    <i class="fa-solid fa-arrow-down-short-wide"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Debit</div>
                    <div class="stat-value" style="color:var(--success);">Rp {{ number_format($grandTotalDebit, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="stat-card border-l-4 border-[#dc2626]">
                <div class="stat-icon" style="background:#fee2e2; color:#dc2626;">
                    <i class="fa-solid fa-arrow-up-short-wide"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Kredit</div>
                    <div class="stat-value" style="color:var(--danger);">Rp {{ number_format($grandTotalCredit, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="stat-card border-l-4 {{ $isBalanced ? 'border-[#16a34a]' : 'border-[#dc2626]' }}">
                <div class="stat-icon" style="background:{{ $isBalanced ? '#d1fae5' : '#fee2e2' }}; color:{{ $isBalanced ? '#059669' : '#dc2626' }};">
                    <i class="fa-solid {{ $isBalanced ? 'fa-circle-check' : 'fa-triangle-exclamation' }}"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Status Keseimbangan</div>
                    <div class="stat-value" style="color:{{ $isBalanced ? 'var(--success)' : 'var(--danger)' }};">
                        {{ $isBalanced ? 'DEBIT & KREDIT BALANCED' : 'UNBALANCED' }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Table: Trial Balance --}}
        <div class="card mb-0">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <h3>Trial Balance (Neraca Saldo)</h3>
                <span style="font-size:12px; color:var(--text-secondary);">
                    Periode {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
                </span>
            </div>
            <div class="table-responsive mb-0">
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th style="width:120px;">Kode COA</th>
                            <th>Nama Akun</th>
                            <th style="width:130px;">Tipe</th>
                            <th style="text-align:right; width:180px;">Total Debit (Rp)</th>
                            <th style="text-align:right; width:180px;">Total Kredit (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($trialAccounts as $acc)
                        <tr {{ ($acc->total_debit == 0 && $acc->total_credit == 0) ? 'style=opacity:0.5;' : '' }}>
                            <td style="font-weight:700; font-family:monospace; color:var(--primary);">{{ $acc->code }}</td>
                            <td style="font-weight:500;">
                                @can('accounting.reports.general-journal.view')
                                <a href="{{ route('accounting.reports.general-journal', ['report_type' => 'general_ledger', 'chart_of_account_id' => $acc->id, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'view' => 1]) }}" style="color:inherit; text-decoration:none;">
                                    {{ $acc->name }}
                                </a>
                                @endcan
                            </td>
                            <td><span class="badge badge-draft">{{ ucfirst($acc->type) }}</span></td>
                            <td style="text-align:right; font-weight:600; color:#059669;">
                                {{ $acc->total_debit > 0 ? 'Rp ' . number_format($acc->total_debit, 0, ',', '.') : '0' }}
                            </td>
                            <td style="text-align:right; font-weight:600; color:#dc2626;">
                                {{ $acc->total_credit > 0 ? 'Rp ' . number_format($acc->total_credit, 0, ',', '.') : '0' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background:#f1f5f9; font-size:14px; font-weight:800;">
                            <td colspan="3" style="text-align:right;">TOTAL KESELURUHAN:</td>
                            <td style="text-align:right; color:{{ $isBalanced ? '#059669' : '#dc2626' }};">
                                Rp {{ number_format($grandTotalDebit, 0, ',', '.') }}
                            </td>
                            <td style="text-align:right; color:{{ $isBalanced ? '#059669' : '#dc2626' }};">
                                Rp {{ number_format($grandTotalCredit, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
