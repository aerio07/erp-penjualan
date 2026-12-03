@extends('layouts.app')
@section('title', 'Laporan Laba Rugi')
@section('page-title', 'Laporan Laba Rugi')

@section('content')
<div class="animate-in flex flex-col gap-6" x-data="{
    errorMsg: '',
    getValues() {
        const form = this.$refs.filterForm;
        return {
            dateFrom: form?.querySelector('[name=date_from]')?.value || '',
            dateTo: form?.querySelector('[name=date_to]')?.value || '',
        };
    },
    validateInputs() {
        const { dateFrom, dateTo } = this.getValues();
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
        const { dateFrom, dateTo } = this.getValues();
        return new URLSearchParams({
            date_from: dateFrom,
            date_to: dateTo,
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
        window.open('{{ route('accounting.reports.profit-loss.pdf') }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route('accounting.reports.profit-loss.excel') }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>Laporan Laba Rugi</h1>
            <p>Ringkasan kinerja pendapatan, HPP, beban operasional, dan laba bersih perusahaan berdasarkan periode</p>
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
            <h3>Filter Laporan Laba Rugi</h3>
        </div>
        <div class="card-body">
            @can('accounting.reports.profit-loss.view')
            <form x-ref="filterForm" method="GET" action="{{ route('accounting.reports.profit-loss') }}" @submit="submitView($event)">
                <input type="hidden" name="view" value="1">

                <div class="form-row form-row-2" style="margin-bottom: 18px; align-items: center;">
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
                    <a href="{{ route('accounting.reports.profit-loss') }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
                        <i class="fa-solid fa-rotate-left"></i> Clear
                    </a>
                </div>
            </form>
            @endcan
        </div>
    </div>

    @if($hasViewed)
    {{-- Stats Cards Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="stat-card border-l-4 border-emerald-500">
            <div class="stat-icon" style="background:#d1fae5; color:#065f46;">
                <i class="fa-solid fa-arrow-trend-up"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Pendapatan Bersih</div>
                <div class="stat-value text-emerald-600">Rp {{ number_format($netRevenue, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-rose-500">
            <div class="stat-icon" style="background:#fee2e2; color:#991b1b;">
                <i class="fa-solid fa-boxes-packing"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Total HPP (COGS)</div>
                <div class="stat-value text-rose-600">Rp {{ number_format($totalCogs, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-purple-500">
            <div class="stat-icon" style="background:#ede9fe; color:#6d28d9;">
                <i class="fa-solid fa-chart-pie"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Laba Kotor</div>
                <div class="stat-value text-purple-700">Rp {{ number_format($grossProfit, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="stat-card border-l-4 {{ $netProfit >= 0 ? 'border-emerald-600' : 'border-rose-600' }}">
            <div class="stat-icon" style="background:{{ $netProfit >= 0 ? '#d1fae5' : '#fee2e2' }}; color:{{ $netProfit >= 0 ? '#065f46' : '#991b1b' }};">
                <i class="fa-solid fa-calculator"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Laba / (Rugi) Bersih</div>
                <div class="stat-value {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                    Rp {{ number_format($netProfit, 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>

    {{-- Detail Financial Statement Layout --}}
    <div class="card mb-0">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <h3>Struktur Laporan Laba Rugi</h3>
            <span style="font-size:12px; color:var(--text-secondary);">
                Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
            </span>
        </div>
        <div class="table-responsive mb-0">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Komponen Laporan</th>
                        <th style="text-align:right;">Subtotal (Rp)</th>
                        <th style="text-align:right;">Total (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- 1. PENDAPATAN --}}
                    <tr style="background:#f8fafc; font-weight:700;">
                        <td colspan="3" class="text-emerald-700"><i class="fa-solid fa-arrow-trend-up"></i> 1. PENDAPATAN OPERASIONAL</td>
                    </tr>
                    <tr>
                        <td style="padding-left:32px;">4-1100 Penjualan Barang</td>
                        <td style="text-align:right;">Rp {{ number_format($salesRevenue, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td style="padding-left:32px;">4-1400 Pendapatan Penjualan Reject</td>
                        <td style="text-align:right;">Rp {{ number_format($rejectRevenue, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    @if($otherRevenue > 0)
                    <tr>
                        <td style="padding-left:32px;">4-9100 Pendapatan Lain-lain</td>
                        <td style="text-align:right;">Rp {{ number_format($otherRevenue, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    @endif
                    @if($salesReturn > 0)
                    <tr>
                        <td style="padding-left:32px;" class="text-rose-600">4-1200 Dikurangi: Retur Penjualan</td>
                        <td style="text-align:right;" class="text-rose-600">(Rp {{ number_format($salesReturn, 0, ',', '.') }})</td>
                        <td></td>
                    </tr>
                    @endif
                    @if($salesDiscount > 0)
                    <tr>
                        <td style="padding-left:32px;" class="text-rose-600">4-1300 Dikurangi: Potongan Penjualan</td>
                        <td style="text-align:right;" class="text-rose-600">(Rp {{ number_format($salesDiscount, 0, ',', '.') }})</td>
                        <td></td>
                    </tr>
                    @endif
                    <tr class="font-bold bg-emerald-50">
                        <td style="padding-left:32px;">TOTAL PENDAPATAN BERSIH:</td>
                        <td></td>
                        <td style="text-align:right;" class="text-emerald-700 text-sm font-bold">Rp {{ number_format($netRevenue, 0, ',', '.') }}</td>
                    </tr>

                    {{-- 2. HPP --}}
                    <tr style="background:#f8fafc; font-weight:700;">
                        <td colspan="3" class="text-rose-700"><i class="fa-solid fa-boxes-packing"></i> 2. BEBAN POKOK PENJUALAN (HPP)</td>
                    </tr>
                    <tr>
                        <td style="padding-left:32px;">5-1100 HPP Penjualan Utama</td>
                        <td style="text-align:right;">Rp {{ number_format($cogsNormal, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td style="padding-left:32px;">5-1400 HPP Penjualan Reject</td>
                        <td style="text-align:right;">Rp {{ number_format($cogsReject, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    <tr class="font-bold bg-rose-50">
                        <td style="padding-left:32px;">TOTAL BEBAN POKOK PENJUALAN:</td>
                        <td></td>
                        <td style="text-align:right;" class="text-rose-700 text-sm font-bold">(Rp {{ number_format($totalCogs, 0, ',', '.') }})</td>
                    </tr>

                    {{-- LABA KOTOR --}}
                    <tr class="bg-purple-100 text-base font-extrabold">
                        <td colspan="2" class="text-purple-900">LABA KOTOR (GROSS PROFIT):</td>
                        <td style="text-align:right;" class="text-purple-800">Rp {{ number_format($grossProfit, 0, ',', '.') }}</td>
                    </tr>

                    {{-- 3. BEBAN OPERASIONAL --}}
                    <tr style="background:#f8fafc; font-weight:700;">
                        <td colspan="3" class="text-rose-700"><i class="fa-solid fa-file-invoice-dollar"></i> 3. BEBAN OPERASIONAL &amp; LAIN-LAIN</td>
                    </tr>
                    <tr>
                        <td style="padding-left:32px;">5-1300 Kerugian Persediaan Rusak (Write-off)</td>
                        <td style="text-align:right;">Rp {{ number_format($damagedExpense, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    @if($purchaseReturn > 0)
                    <tr>
                        <td style="padding-left:32px;" class="text-emerald-700">5-1200 Pengurang Beban: Retur Pembelian</td>
                        <td style="text-align:right;" class="text-emerald-700">(Rp {{ number_format($purchaseReturn, 0, ',', '.') }})</td>
                        <td></td>
                    </tr>
                    @endif
                    @if($otherExpenses > 0)
                    <tr>
                        <td style="padding-left:32px;">Beban Operasional Lainnya (Gaji/Sewa/Listrik/Lain-lain)</td>
                        <td style="text-align:right;">Rp {{ number_format($otherExpenses, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    @endif
                    <tr class="font-bold bg-rose-50">
                        <td style="padding-left:32px;">TOTAL BEBAN OPERASIONAL:</td>
                        <td></td>
                        <td style="text-align:right;" class="text-rose-700 text-sm font-bold">(Rp {{ number_format($totalOperatingExpense, 0, ',', '.') }})</td>
                    </tr>

                    {{-- LABA/RUGI BERSIH --}}
                    <tr style="background:{{ $netProfit >= 0 ? '#d1fae5' : '#fee2e2' }};" class="text-base font-extrabold border-t-2 border-slate-300">
                        <td colspan="2" style="color:{{ $netProfit >= 0 ? '#065f46' : '#991b1b' }};">LABA / (RUGI) BERSIH:</td>
                        <td style="text-align:right; color:{{ $netProfit >= 0 ? '#166534' : '#991b1b' }}; font-size:1.125rem;">
                            Rp {{ number_format($netProfit, 0, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    @else
    <div class="card mb-0">
        <div class="card-body" style="text-align:center; padding:44px 20px; color:var(--text-muted);">
            <i class="fa-solid fa-chart-line" style="font-size:32px; opacity:.35; margin-bottom:10px;"></i>
            <div style="font-size:14px; font-weight:600; color:var(--text-primary); margin-bottom:4px;">Silakan Tentukan Periode Laporan</div>
            <div style="font-size:13px;">Pilih <strong>Tanggal Mulai</strong> dan <strong>Tanggal Akhir</strong>, lalu klik <strong>View Report</strong>, <strong>Export to PDF</strong>, atau <strong>Export to Excel</strong>.</div>
        </div>
    </div>
    @endif
</div>
@endsection
