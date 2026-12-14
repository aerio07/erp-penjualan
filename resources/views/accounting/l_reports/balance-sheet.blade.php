@extends('layouts.app')
@section('title', 'Laporan Neraca')
@section('page-title', 'Laporan Neraca')

@section('content')
@php
    $fmtBs = function ($val): string {
        $num = round((float) $val, 2);
        $dec = (abs($num - round($num)) >= 0.005) ? 2 : 0;
        return number_format($num, $dec, ',', '.');
    };
@endphp
<div class="animate-in flex flex-col gap-6" x-data="{
    errorMsg: '',
    getValues() {
        const form = this.$refs.filterForm;
        return {
            asOfDate: form?.querySelector('[name=as_of_date]')?.value || '',
            showZero: form?.querySelector('[name=show_zero]')?.checked ? '1' : '0',
        };
    },
    validateInputs() {
        const { asOfDate } = this.getValues();
        if (!asOfDate) {
            this.errorMsg = 'Per Tanggal (As of Date) wajib diisi terlebih dahulu.';
            return false;
        }
        this.errorMsg = '';
        return true;
    },
    get queryParams() {
        const { asOfDate, showZero } = this.getValues();
        return new URLSearchParams({
            as_of_date: asOfDate,
            show_zero: showZero,
        }).toString();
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
        window.open('{{ route('accounting.reports.balance-sheet.pdf') }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route('accounting.reports.balance-sheet.excel') }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>Laporan Neraca</h1>
            <p>Posisi Aset, Kewajiban, dan Ekuitas perusahaan per tanggal tertentu</p>
        </div>
    </div>

    @if(session('error'))
    <div class="alert alert-danger" style="margin-bottom: 0; display: flex; align-items: center; gap: 10px;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size: 18px;"></i>
        <div>{{ session('error') }}</div>
    </div>
    @endif

    {{-- Filter Card --}}
    <div class="card mb-0">
        <div class="card-header">
            <h3>Filter Laporan Neraca</h3>
        </div>
        <div class="card-body">
            @can('accounting.reports.balance-sheet.view')
            <form x-ref="filterForm" method="GET" action="{{ route('accounting.reports.balance-sheet') }}" @submit="submitView($event)">
                <input type="hidden" name="view" value="1">

                <div class="form-row form-row-2" style="margin-bottom: 18px; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 110px !important; margin-bottom: 0 !important; flex-shrink: 0;">Per Tanggal <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="date" name="as_of_date" value="{{ $asOfDate ?: date('Y-m-d') }}" class="form-control" style="height: 40px !important; flex: 1;" title="Per Tanggal (As of Date)">
                    </div>
                    <div style="display: flex; align-items: center;">
                        <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; color:var(--text-secondary); user-select:none;">
                            <input type="checkbox" name="show_zero" value="1" {{ !empty($showZero) ? 'checked' : '' }} style="width:16px; height:16px; accent-color:var(--primary);">
                            <span>Tampilkan akun bersaldo 0</span>
                        </label>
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
                    <a href="{{ route('accounting.reports.balance-sheet') }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
                        <i class="fa-solid fa-rotate-left"></i> Clear
                    </a>
                </div>
            </form>
            @endcan
        </div>
    </div>

    @if($hasViewed)
    {{-- Status Keseimbangan --}}
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div style="font-size:13px; color:var(--text-secondary);">
            Posisi Per Tanggal: <strong>{{ \Carbon\Carbon::parse($asOfDate)->format('d/m/Y') }}</strong>
        </div>
        @if($isBalanced)
            <span class="badge badge-done" style="padding: 6px 12px; font-size: 12px;">
                <i class="fa-solid fa-circle-check" style="margin-right:4px;"></i> BALANCED (Aset = Kewajiban + Ekuitas)
            </span>
        @else
            <span class="badge badge-cancelled" style="padding: 6px 12px; font-size: 12px;">
                <i class="fa-solid fa-triangle-exclamation" style="margin-right:4px;"></i> UNBALANCED! Selisih: {{ $fmtBs(abs($difference ?? ($totalAssets - $totalLiabilitiesAndEquity))) }}
            </span>
        @endif
    </div>

    @if(isset($unbalancedEntries) && $unbalancedEntries->isNotEmpty())
    <div class="card mb-0" style="border-left: 4px solid #dc2626; background: #fef2f2;">
        <div class="card-body" style="padding: 14px 18px;">
            <div style="font-weight:700; color:#991b1b; font-size:14px; margin-bottom:6px;">
                <i class="fa-solid fa-triangle-exclamation"></i> Ditemukan {{ $unbalancedEntries->count() }} Jurnal Posted Tidak Balance hingga {{ \Carbon\Carbon::parse($asOfDate)->format('d/m/Y') }}
            </div>
            <div style="font-size:12.5px; color:#7f1d1d;">
                Periksa jurnal berikut karena selisih Debit ≠ Kredit pada jurnal langsung memengaruhi keseimbangan Neraca:
                <ul style="margin:6px 0 0 18px; padding:0;">
                    @foreach($unbalancedEntries as $ue)
                    <li>
                        <strong>{{ $ue->entry_number }}</strong> ({{ \Carbon\Carbon::parse($ue->entry_date)->format('d/m/Y') }}) — Debit: {{ $fmtBs($ue->sum_debit) }}, Kredit: {{ $fmtBs($ue->sum_credit) }}, Selisih: {{ $fmtBs(abs((float)$ue->sum_debit - (float)$ue->sum_credit)) }}
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    @endif

    <div class="grid grid-1 lg:grid-cols-2 gap-6 items-start">
        {{-- SISI ASET --}}
        <div class="card">
            <div class="card-header" style="background:#f8fafc; border-bottom:2px solid var(--primary);">
                <h3 style="color:var(--primary);"><i class="fa-solid fa-building-columns"></i> ASET (ASSETS)</h3>
            </div>
            <div class="table-responsive">
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th>Kode & Nama Akun</th>
                            <th style="text-align:right;">Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assets as $ast)
                        <tr>
                            <td>
                                <div style="font-weight:600;">
                                    {{ $ast['code'] }} - {{ $ast['name'] }}
                                    @if(isset($ast['is_active']) && !$ast['is_active'])
                                        <span class="badge badge-pending" style="font-size:10px; margin-left:4px;">Non-Aktif</span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align:right; font-weight:600; {{ $ast['balance'] < 0 ? 'color:var(--danger);' : '' }}">
                                {{ $fmtBs($ast['balance']) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="2" style="text-align:center; padding:24px; color:var(--text-secondary); font-size:13px;">
                                Belum ada saldo akun aset per {{ \Carbon\Carbon::parse($asOfDate)->format('d/m/Y') }}.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background:#eff6ff; font-size:15px; font-weight:800; border-top:2px solid var(--primary);">
                            <td>TOTAL ASET</td>
                            <td style="text-align:right; color:var(--primary);">
                                {{ $fmtBs($totalAssets) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- SISI KEWAJIBAN & EKUITAS --}}
        <div>
            {{-- Kewajiban --}}
            <div class="card" style="margin-bottom:20px;">
                <div class="card-header" style="background:#f8fafc; border-bottom:2px solid var(--danger);">
                    <h3 style="color:var(--danger);"><i class="fa-solid fa-hand-holding-dollar"></i> KEWAJIBAN (LIABILITIES)</h3>
                </div>
                <div class="table-responsive">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th>Kode & Nama Akun</th>
                                <th style="text-align:right;">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($liabilities as $lia)
                            <tr>
                                <td>
                                    <div style="font-weight:600;">
                                        {{ $lia['code'] }} - {{ $lia['name'] }}
                                        @if(isset($lia['is_active']) && !$lia['is_active'])
                                            <span class="badge badge-pending" style="font-size:10px; margin-left:4px;">Non-Aktif</span>
                                        @endif
                                    </div>
                                </td>
                                <td style="text-align:right; font-weight:600; {{ $lia['balance'] < 0 ? 'color:var(--danger);' : '' }}">
                                    {{ $fmtBs($lia['balance']) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="2" style="text-align:center; padding:24px; color:var(--text-secondary); font-size:13px;">
                                    Belum ada saldo akun kewajiban per {{ \Carbon\Carbon::parse($asOfDate)->format('d/m/Y') }}.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr style="background:#fef2f2; font-size:14px; font-weight:700;">
                                <td>TOTAL KEWAJIBAN</td>
                                <td style="text-align:right; color:var(--danger);">
                                    {{ $fmtBs($totalLiabilities) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Ekuitas --}}
            <div class="card">
                <div class="card-header" style="background:#f8fafc; border-bottom:2px solid var(--success);">
                    <h3 style="color:var(--success);"><i class="fa-solid fa-piggy-bank"></i> EKUITAS (EQUITY)</h3>
                </div>
                <div class="table-responsive">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th>Komponen Ekuitas</th>
                                <th style="text-align:right;">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($equities as $eq)
                            <tr>
                                <td>
                                    <div style="font-weight:600;">
                                        {{ $eq['code'] }} - {{ $eq['name'] }}
                                        @if(isset($eq['is_active']) && !$eq['is_active'])
                                            <span class="badge badge-pending" style="font-size:10px; margin-left:4px;">Non-Aktif</span>
                                        @endif
                                    </div>
                                </td>
                                <td style="text-align:right; font-weight:600; {{ $eq['balance'] < 0 ? 'color:var(--danger);' : '' }}">
                                    {{ $fmtBs($eq['balance']) }}
                                </td>
                            </tr>
                            @endforeach
                            <tr>
                                <td>
                                    <div style="font-weight:600; color:var(--primary);">Laba / (Rugi) Berjalan</div>
                                    <div style="font-size:11px; color:var(--text-secondary);">Akumulasi Laba/Rugi hingga {{ \Carbon\Carbon::parse($asOfDate)->format('d/m/Y') }}</div>
                                </td>
                                <td style="text-align:right; font-weight:700; color:{{ $currentProfit < 0 ? 'var(--danger)' : 'var(--primary)' }};">
                                    {{ $fmtBs($currentProfit) }}
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr style="background:#f0fdf4; font-size:14px; font-weight:700;">
                                <td>TOTAL EKUITAS</td>
                                <td style="text-align:right; color:var(--success);">
                                    {{ $fmtBs($totalEquity) }}
                                </td>
                            </tr>
                            <tr style="background:#e0f2fe; font-size:15px; font-weight:800; border-top:2px solid var(--primary);">
                                <td>TOTAL KEWAJIBAN + EKUITAS</td>
                                <td style="text-align:right; color:var(--primary);">
                                    {{ $fmtBs($totalLiabilitiesAndEquity) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
