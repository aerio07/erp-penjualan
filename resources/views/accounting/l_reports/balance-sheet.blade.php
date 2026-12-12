@extends('layouts.app')
@section('title', 'Neraca Keuangan')
@section('page-title', 'Neraca Keuangan')

@section('content')
@php
    $fmtBs = function ($val): string {
        $num = round((float) $val, 2);
        $dec = (abs($num - round($num)) >= 0.005) ? 2 : 0;
        return number_format($num, $dec, ',', '.');
    };
@endphp
<div class="animate-in flex flex-col gap-6">
    <x-page-header title="Neraca Keuangan" subtitle="Posisi Aset, Kewajiban, dan Modal perusahaan pada titik waktu tertentu">
        <x-slot:actions>
            <button type="button" onclick="window.print()" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-print"></i> Cetak Laporan
            </button>
        </x-slot:actions>
    </x-page-header>

    {{-- Filter Form --}}
    <div class="card mb-0">
        <div class="card-body p-0 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            @can('accounting.reports.balance-sheet.view')
            <form method="GET" action="{{ route('accounting.reports.balance-sheet') }}" class="flex flex-col sm:flex-row sm:items-end gap-3 w-full sm:w-auto">
                <div class="w-full sm:w-56">
                    <label class="form-label">Per Tanggal (As of Date)</label>
                    <input type="date" name="as_of_date" value="{{ $asOfDate }}" class="form-control" onchange="this.form.submit()">
                </div>
                <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; color:var(--text-secondary); padding-bottom:8px; user-select:none;">
                    <input type="checkbox" name="show_zero" value="1" {{ !empty($showZero) ? 'checked' : '' }} onchange="this.form.submit()" style="width:16px; height:16px; accent-color:var(--primary);">
                    <span>Tampilkan akun bersaldo 0</span>
                </label>
                <div class="w-full sm:w-auto">
                    <button type="submit" class="btn btn-primary w-full sm:w-auto">
                        <i class="fa-solid fa-filter"></i> Tampilkan
                    </button>
                </div>
            </form>
            @endcan

            <div>
                @if($isBalanced)
                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-emerald-100 border border-emerald-300 text-emerald-800 text-sm font-bold shadow-sm">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i> BALANCED (Aset = Kewajiban + Ekuitas)
                    </span>
                @else
                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-rose-100 border border-rose-300 text-rose-800 text-sm font-bold shadow-sm">
                        <i class="fa-solid fa-triangle-exclamation text-rose-600 text-base"></i> UNBALANCED! Selisih: {{ $fmtBs(abs($difference ?? ($totalAssets - $totalLiabilitiesAndEquity))) }}
                    </span>
                @endif
            </div>
        </div>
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
                        <strong>{{ $ue->entry_number }}</strong> ({{ \Carbon\Carbon::parse($ue->entry_date)->format('d/m/Y') }}) — Debit: Rp {{ $fmtBs($ue->sum_debit) }}, Kredit: Rp {{ $fmtBs($ue->sum_credit) }}, Selisih: Rp {{ $fmtBs(abs((float)$ue->sum_debit - (float)$ue->sum_credit)) }}
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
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
                            <td>TOTAL ASET:</td>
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
                                <td>TOTAL KEWAJIBAN:</td>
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
                                <td>TOTAL EKUITAS:</td>
                                <td style="text-align:right; color:var(--success);">
                                    {{ $fmtBs($totalEquity) }}
                                </td>
                            </tr>
                            <tr style="background:#e0f2fe; font-size:15px; font-weight:800; border-top:2px solid var(--primary);">
                                <td>TOTAL KEWAJIBAN + EKUITAS:</td>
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
</div>
@endsection
