@extends('layouts.app')

@section('title', 'Rekap Hutang per Vendor')
@section('page-title', 'Rekap Hutang per Vendor')

@section('content')
<div class="animate-in flex flex-col gap-6" x-data="{
    errorMsg: '',
    getValues() {
        const form = this.$refs.filterForm;
        return {
            scope: form?.querySelector('[name=scope]')?.value || '',
            dateFrom: form?.querySelector('[name=date_from]')?.value || '',
            dateTo: form?.querySelector('[name=date_to]')?.value || '',
            supplierId: form?.querySelector('[name=supplier_id]')?.value || '',
        };
    },
    validateInputs() {
        const { scope, dateFrom, dateTo } = this.getValues();
        if (!scope) {
            this.errorMsg = 'Status Saldo wajib dipilih terlebih dahulu.';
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
        const { scope, dateFrom, dateTo, supplierId } = this.getValues();
        const params = { scope, date_from: dateFrom, date_to: dateTo };
        if (supplierId) params.supplier_id = supplierId;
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
        window.open('{{ route('accounting.reports.payables-by-vendor.pdf') }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route('accounting.reports.payables-by-vendor.excel') }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>Rekap Hutang per Vendor</h1>
            <p>Ringkasan total tagihan hutang usaha per vendor/supplier beserta umur jatuh tempo. Klik nama vendor untuk membuka Kartu Hutang detail.</p>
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
            <h3>Filter Rekap Hutang per Vendor</h3>
        </div>
        <div class="card-body">
            @can('accounting.reports.payables-by-vendor.view')
            <form x-ref="filterForm" method="GET" action="{{ route('accounting.reports.payables-by-vendor') }}" @submit="submitView($event)" novalidate>
                <input type="hidden" name="view" value="1">

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px 18px; margin-bottom: 18px; align-items: center;">
                    {{-- Kiri: Status Saldo --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: auto !important; min-width: 96px; white-space: nowrap; margin-bottom: 0 !important; flex-shrink: 0;">Status Saldo <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="scope" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="">-- Pilih Status Saldo --</option>
                                <option value="outstanding" {{ $scope === 'outstanding' ? 'selected' : '' }}>Hanya yang Memiliki Sisa Hutang (&gt; 0)</option>
                                <option value="all" {{ $scope === 'all' ? 'selected' : '' }}>Semua Vendor (Termasuk Lunas / Rp 0)</option>
                            </select>
                        </div>
                    </div>

                    {{-- Tengah: Period --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: auto !important; min-width: 68px; white-space: nowrap; margin-bottom: 0 !important; flex-shrink: 0;">Period <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;">
                            <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control" style="height: 40px !important; width: 100% !important;" title="Tanggal Mulai">
                            <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control" style="height: 40px !important; width: 100% !important;" title="Tanggal Akhir">
                        </div>
                    </div>

                    {{-- Kanan: Supplier (Searchable, Opsional) --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: auto !important; min-width: 60px; white-space: nowrap; margin-bottom: 0 !important; flex-shrink: 0;">Vendor</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="supplier_id"
                                :options="$allSuppliers"
                                :value="$supplierId"
                                placeholder="-- Semua Vendor --"
                                search-placeholder="Cari kode atau nama vendor..."
                            />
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
                    <a href="{{ route('accounting.reports.payables-by-vendor') }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
                        <i class="fa-solid fa-rotate-left"></i> Clear
                    </a>
                </div>
            </form>
            @endcan
        </div>
    </div>

    @if($hasViewed)
    {{-- Executive Summary KPI Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="stat-card border-l-4 border-[#1e40af]">
            <div class="stat-icon" style="background:#dbeafe; color:#1e40af;">
                <i class="fa-solid fa-truck-field"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Vendor ({{ $scopeLabel }})</div>
                <div class="stat-value">{{ number_format($totalVendors) }} Vendor</div>
                <div style="font-size: 11.5px; color: var(--primary); font-weight: 600;">{{ number_format($totalOpenInvoices) }} Invoice Belum Lunas</div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-[#dc2626]">
            <div class="stat-icon" style="background:#fee2e2; color:#dc2626;">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Total Saldo Hutang Usaha</div>
                <div class="stat-value" style="color:#dc2626;">Rp {{ number_format($totalAllPayable, 0, ',', '.') }}</div>
                <div style="font-size: 11.5px; color: #dc2626;">Tagihan belum dibayar ke vendor</div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-[#f59e0b]">
            <div class="stat-icon" style="background:#fef3c7; color:#d97706;">
                <i class="fa-solid fa-clock"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Sudah Lewat Jatuh Tempo</div>
                <div class="stat-value" style="color:#d97706;">Rp {{ number_format($overduePayableAmount, 0, ',', '.') }}</div>
                <div style="font-size: 11.5px; color: var(--text-secondary);">{{ number_format($overdueInvoicesCount) }} invoice melewati jatuh tempo</div>
            </div>
        </div>
    </div>
    @endif

    {{-- Tabel Rekap Vendor --}}
    <div class="card mb-0">
        @if($hasViewed)
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <h3>Daftar Rekap Hutang per Vendor</h3>
            <span style="font-size:12px; color:var(--text-secondary);">
                Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
                &bull; {{ $selectedSupplier ? 'Vendor: ' . $selectedSupplier->name : 'Semua Vendor' }}
                &bull; {{ $suppliers->count() }} vendor
            </span>
        </div>
        @endif
        <div class="table-responsive mb-0">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th style="width: 250px;">Vendor / Supplier</th>
                        <th style="text-align: center; width: 120px;">Invoice Aktif</th>
                        <th style="text-align: right; width: 180px;">Total Hutang</th>
                        <th style="width: 170px;">Invoice Terlama</th>
                        <th style="width: 140px;">Jatuh Tempo</th>
                        <th style="text-align: center; width: 145px;">Keterlambatan</th>
                        <th style="text-align: center; width: 130px;">Kartu Hutang</th>
                    </tr>
                </thead>
                <tbody>
                    @if(!$hasViewed)
                    <tr>
                        <td colspan="7" class="text-center py-10 text-slate-400 font-sans">
                            No data found. Silakan pilih <strong>Status Saldo</strong> terlebih dahulu, lalu klik <strong>View Report</strong>.
                        </td>
                    </tr>
                    @else
                        @forelse($suppliers as $s)
                        <tr>
                            <td>
                                @can('accounting.reports.ledger-payable.view')
                                <a href="{{ route('accounting.reports.ledger-payable', $s) }}" style="font-weight: 700; color: var(--primary); text-decoration: none; font-size: 13.5px;" title="Klik untuk lihat Kartu Hutang">
                                    {{ $s->name }} &rarr;
                                </a>
                                @endcan
                                <div style="font-size: 11.5px; color: var(--text-secondary); font-family: monospace;">
                                    Kode: {{ $s->code }} &middot; Telp: {{ $s->phone ?? '-' }}
                                </div>
                            </td>
                            <td style="text-align: center;">
                                @if($s->open_invoices_count > 0)
                                    <span class="badge badge-warning" style="font-size: 11px; font-weight: 700;">
                                        {{ $s->open_invoices_count }} Inv
                                    </span>
                                @else
                                    <span class="badge badge-done" style="font-size: 10px;">Lunas</span>
                                @endif
                            </td>
                            <td style="text-align: right; font-weight: 700; color: {{ $s->total_payable > 0 ? '#dc2626' : '#059669' }}; font-size: 13.5px;">
                                Rp {{ number_format($s->total_payable, 0, ',', '.') }}
                            </td>
                            <td>
                                @if($s->oldest_invoice_number)
                                    <div style="font-family: monospace; font-weight: 600; font-size: 12px; color: var(--text-primary);">
                                        {{ $s->oldest_invoice_number }}
                                    </div>
                                    <div style="font-size: 11px; color: var(--text-secondary);">
                                        Tgl: {{ $s->oldest_invoice_date ? date('d/m/Y', strtotime($s->oldest_invoice_date)) : '-' }}
                                    </div>
                                @else
                                    <span style="color: var(--text-secondary); font-size: 12px;">-</span>
                                @endif
                            </td>
                            <td>
                                @if($s->oldest_due_date)
                                    <span style="font-size: 12px; font-weight: 500;">
                                        {{ date('d/m/Y', strtotime($s->oldest_due_date)) }}
                                    </span>
                                @else
                                    <span style="color: var(--text-secondary); font-size: 12px;">-</span>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                @if($s->max_overdue_days > 0)
                                    <span class="badge badge-danger" style="font-size: 11px; font-weight: 700;">
                                        <i class="fa-solid fa-triangle-exclamation"></i> Lewat {{ $s->max_overdue_days }} hari
                                    </span>
                                @elseif($s->total_payable > 0)
                                    <span class="badge badge-primary" style="font-size: 10px;">
                                        <i class="fa-solid fa-clock"></i> Belum Jatuh Tempo
                                    </span>
                                @else
                                    <span style="color: var(--text-secondary); font-size: 12px;">-</span>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                @can('accounting.reports.ledger-payable.view')
                                <a href="{{ route('accounting.reports.ledger-payable', $s) }}" class="btn btn-secondary btn-sm" style="font-size: 11px; padding: 4px 10px; color: var(--primary);" title="Buka Kartu Hutang Vendor">
                                    <i class="fa-solid fa-book"></i> Kartu Hutang
                                </a>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-400 font-sans">
                                Tidak ada vendor dengan saldo hutang sesuai filter.
                            </td>
                        </tr>
                        @endforelse
                    @endif
                </tbody>
                @if($hasViewed && $suppliers->isNotEmpty())
                <tfoot>
                    <tr style="background: #f1f5f9; font-weight: 800;">
                        <td>TOTAL KESELURUHAN ({{ $suppliers->count() }} VENDOR)</td>
                        <td style="text-align: center;">{{ number_format($totalOpenInvoices) }} Inv</td>
                        <td style="text-align: right; color: #dc2626; font-size: 14px;">Rp {{ number_format($totalAllPayable, 0, ',', '.') }}</td>
                        <td colspan="4"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
