@extends('layouts.app')
@section('title', 'Proyeksi Kas')
@section('page-title', 'Proyeksi Kas')

@section('content')
<div class="animate-in flex flex-col gap-6" x-data="{
    errorMsg: '',
    getValues() {
        const form = this.$refs.filterForm;
        return {
            cashType: form?.querySelector('[name=cash_type]')?.value || '',
            dateFrom: form?.querySelector('[name=date_from]')?.value || '',
            dateTo: form?.querySelector('[name=date_to]')?.value || '',
        };
    },
    validateInputs() {
        const { cashType, dateFrom, dateTo } = this.getValues();
        if (!cashType) {
            this.errorMsg = 'Tipe Kas / Bank wajib dipilih terlebih dahulu.';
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
        const { cashType, dateFrom, dateTo } = this.getValues();
        return new URLSearchParams({
            date_from: dateFrom,
            date_to: dateTo,
            cash_type: cashType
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
        window.open('{{ route('accounting.reports.cash-forecast.pdf') }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route('accounting.reports.cash-forecast.excel') }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>Proyeksi Kas</h1>
            <p>Estimasi posisi kas berdasarkan jadwal jatuh tempo piutang &amp; hutang yang belum lunas</p>
        </div>
        <div>
            @can('accounting.reports.cash-flow.view')
            <a href="{{ route('accounting.reports.cash-flow') }}" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 14px; font-size: 12px; border-radius: 6px;">
                <i class="fa-solid fa-arrow-left text-xs"></i>
                <span>Laporan Arus Kas</span>
            </a>
            @endcan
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
            <h3>Filter Proyeksi Kas</h3>
        </div>
        <div class="card-body">
            @can('accounting.reports.cash-forecast.view')
            <form x-ref="filterForm" method="GET" action="{{ route('accounting.reports.cash-forecast') }}" @submit="submitView($event)">
                <input type="hidden" name="view" value="1">

                <div class="form-row" style="margin-bottom: 18px; align-items: center;">
                    {{-- Kiri: Type --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Type <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="cash_type" class="form-control" required style="height: 40px !important; width: 100% !important;">
                                <option value="" {{ $cashType === '' ? 'selected' : '' }}>-- Pilih Tipe --</option>
                                <option value="ALL" {{ $cashType === 'ALL' ? 'selected' : '' }}>Semua (Kas &amp; Bank)</option>
                                <option value="KAS" {{ $cashType === 'KAS' ? 'selected' : '' }}>KAS</option>
                                <option value="BANK" {{ $cashType === 'BANK' ? 'selected' : '' }}>BANK</option>
                            </select>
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
                    <a href="{{ route('accounting.reports.cash-forecast') }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
                        <i class="fa-solid fa-rotate-left"></i> Clear
                    </a>
                </div>
            </form>
            @endcan
        </div>
    </div>

    @if($hasViewed)
    {{-- Stats Cards Summary --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="stat-card border-l-4 border-[#0284c7]">
            <div class="stat-icon" style="background:#e0f2fe; color:#0284c7;">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Saldo Kas Awal</div>
                <div class="stat-value">Rp {{ number_format($openingBalance, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-[#16a34a]">
            <div class="stat-icon" style="background:#d1fae5; color:#059669;">
                <i class="fa-solid fa-circle-arrow-down"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Est. Piutang Masuk</div>
                <div class="stat-value" style="color:var(--success);">+ Rp {{ number_format($totalInflow, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-[#dc2626]">
            <div class="stat-icon" style="background:#fee2e2; color:#dc2626;">
                <i class="fa-solid fa-circle-arrow-up"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Est. Hutang Keluar</div>
                <div class="stat-value" style="color:var(--danger);">- Rp {{ number_format($totalOutflow, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="stat-card border-l-4 {{ $closingBalance < 0 ? 'border-[#dc2626]' : 'border-[#7e22ce]' }}">
            <div class="stat-icon" style="background:{{ $closingBalance < 0 ? '#fee2e2' : '#f3e8ff' }}; color:{{ $closingBalance < 0 ? '#dc2626' : '#7e22ce' }};">
                <i class="fa-solid fa-sack-dollar"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Proyeksi Saldo Akhir</div>
                <div class="stat-value" style="color:{{ $closingBalance < 0 ? 'var(--danger)' : 'var(--primary)' }};">Rp {{ number_format($closingBalance, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    @endif

    {{-- Tabel Proyeksi Kas --}}
    <div class="card mb-0">
        @if($hasViewed)
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <h3>Rincian Proyeksi Arus Kas ({{ $cashType === 'ALL' ? 'Kas & Bank' : $cashType }})</h3>
            <span style="font-size:12px; color:var(--text-secondary);">
                Jatuh Tempo {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
                • {{ $items->count() }} tagihan
            </span>
        </div>
        @endif
        <div class="table-responsive mb-0">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th style="width:40px; text-align:center;">No</th>
                        <th style="white-space:nowrap;">Jatuh Tempo</th>
                        <th style="white-space:nowrap;">No. Invoice</th>
                        <th style="text-align:center;">Tipe</th>
                        <th>Customer / Supplier</th>
                        <th style="text-align:center;">Status</th>
                        <th style="text-align:right; white-space:nowrap;">Masuk (Rp)</th>
                        <th style="text-align:right; white-space:nowrap;">Keluar (Rp)</th>
                        <th style="text-align:right; white-space:nowrap;">Proyeksi Saldo (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @if(!$hasViewed)
                    <tr>
                        <td colspan="9" class="text-center py-10 text-slate-400 font-sans">
                            No data found. Silakan pilih <strong>Type</strong> dan <strong>Period</strong> terlebih dahulu, lalu klik <strong>View Report</strong>.
                        </td>
                    </tr>
                    @else
                        <tr style="background:#f8fafc; font-weight:700;">
                            <td style="text-align:center;">-</td>
                            <td>{{ now()->format('d/m/Y') }}</td>
                            <td>-</td>
                            <td style="text-align:center;">
                                <span class="badge badge-secondary">{{ $cashType }}</span>
                            </td>
                            <td>Saldo Kas Awal Aktual</td>
                            <td style="text-align:center;">-</td>
                            <td style="text-align:right;">-</td>
                            <td style="text-align:right;">-</td>
                            <td style="text-align:right; color:var(--primary);">Rp {{ number_format($openingBalance, 0, ',', '.') }}</td>
                        </tr>
                        @forelse($items as $i => $item)
                        <tr>
                            <td style="text-align:center;">{{ $i + 1 }}</td>
                            <td>{{ $item->due_date ? \Carbon\Carbon::parse($item->due_date)->format('d/m/Y') : '-' }}</td>
                            <td style="font-family:monospace; font-weight:600;">
                                <a href="{{ $item->route }}" style="color:var(--primary); text-decoration:none;">
                                    {{ $item->invoice_number }}
                                </a>
                            </td>
                            <td style="text-align:center;">
                                <span class="badge badge-{{ $item->type === 'PIUTANG' ? 'done' : 'rejected' }}">{{ $item->type }}</span>
                            </td>
                            <td style="font-weight:600;">{{ $item->party_name }}</td>
                            <td style="text-align:center;">
                                <span class="badge badge-{{ $item->is_overdue ? 'pending' : 'confirmed' }}">{{ $item->status_label }}</span>
                            </td>
                            <td style="text-align:right; font-weight:600; color:#059669;">
                                {{ $item->inflow > 0 ? 'Rp ' . number_format($item->inflow, 0, ',', '.') : '-' }}
                            </td>
                            <td style="text-align:right; font-weight:600; color:#dc2626;">
                                {{ $item->outflow > 0 ? 'Rp ' . number_format($item->outflow, 0, ',', '.') : '-' }}
                            </td>
                            <td style="text-align:right; font-weight:700; color:{{ $item->running_balance < 0 ? '#dc2626' : '#0f172a' }};">
                                Rp {{ number_format($item->running_balance, 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-8 text-slate-400 font-sans">
                                Tidak ada tagihan piutang atau hutang yang jatuh tempo pada periode ini.
                            </td>
                        </tr>
                        @endforelse
                    @endif
                </tbody>
                @if($hasViewed)
                <tfoot>
                    <tr style="background:#f1f5f9; font-weight:700;">
                        <td colspan="6" style="text-align:right;">TOTAL PROYEKSI &amp; SALDO AKHIR:</td>
                        <td style="text-align:right; color:#059669;">Rp {{ number_format($totalInflow, 0, ',', '.') }}</td>
                        <td style="text-align:right; color:#dc2626;">Rp {{ number_format($totalOutflow, 0, ',', '.') }}</td>
                        <td style="text-align:right; color:{{ $closingBalance < 0 ? '#dc2626' : 'var(--primary)' }}; font-size:14px;">Rp {{ number_format($closingBalance, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
