@extends('layouts.app')

@section('title', 'Rekap Piutang per Customer')
@section('page-title', 'Rekap Piutang per Customer')

@section('content')
<div class="animate-in flex flex-col gap-6" x-data="{
    errorMsg: '',
    getValues() {
        const form = this.$refs.filterForm;
        return {
            scope: form?.querySelector('[name=scope]')?.value || '',
            customerId: form?.querySelector('[name=customer_id]')?.value || '',
        };
    },
    validateInputs() {
        const { scope } = this.getValues();
        if (!scope) {
            this.errorMsg = 'Status Saldo wajib dipilih terlebih dahulu.';
            return false;
        }
        this.errorMsg = '';
        return true;
    },
    get queryParams() {
        const { scope, customerId } = this.getValues();
        const params = { scope };
        if (customerId) params.customer_id = customerId;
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
        window.open('{{ route('accounting.reports.receivables-by-customer.pdf') }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route('accounting.reports.receivables-by-customer.excel') }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>Rekap Piutang per Customer</h1>
            <p>Ringkasan total tagihan piutang usaha per customer beserta umur jatuh tempo. Klik nama customer untuk membuka Kartu Piutang detail.</p>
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
            <h3>Filter Rekap Piutang per Customer</h3>
        </div>
        <div class="card-body">
            @can('accounting.reports.receivables-by-customer.view')
            <form x-ref="filterForm" method="GET" action="{{ route('accounting.reports.receivables-by-customer') }}" @submit="submitView($event)" novalidate>
                <input type="hidden" name="view" value="1">

                <div class="form-row" style="margin-bottom: 18px; align-items: center;">
                    {{-- Kiri: Status Saldo --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 96px !important; margin-bottom: 0 !important; flex-shrink: 0;">Status Saldo <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="scope" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="">-- Pilih Status Saldo --</option>
                                <option value="outstanding" {{ $scope === 'outstanding' ? 'selected' : '' }}>Hanya yang Memiliki Sisa Piutang (&gt; 0)</option>
                                <option value="all" {{ $scope === 'all' ? 'selected' : '' }}>Semua Customer (Termasuk Lunas / Rp 0)</option>
                            </select>
                        </div>
                    </div>

                    {{-- Kanan: Customer (Searchable, Opsional) --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Customer</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="customer_id"
                                :options="$allCustomers"
                                :value="$customerId"
                                placeholder="-- Semua Customer --"
                                search-placeholder="Cari kode atau nama customer..."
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
                    <a href="{{ route('accounting.reports.receivables-by-customer') }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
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
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Customer ({{ $scopeLabel }})</div>
                <div class="stat-value">{{ number_format($totalCustomers) }} Pelanggan</div>
                <div style="font-size: 11.5px; color: var(--primary); font-weight: 600;">{{ number_format($totalOpenInvoices) }} Invoice Belum Lunas</div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-[#0284c7]">
            <div class="stat-icon" style="background:#e0f2fe; color:#0284c7;">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Total Saldo Piutang Usaha</div>
                <div class="stat-value" style="color:#0284c7;">Rp {{ number_format($totalAllReceivable, 0, ',', '.') }}</div>
                <div style="font-size: 11.5px; color: #0284c7;">Tagihan belum tertagih dari customer</div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-[#10b981]">
            <div class="stat-icon" style="background:#d1fae5; color:#059669;">
                <i class="fa-solid fa-chart-pie"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Rata-rata Piutang per Customer</div>
                <div class="stat-value" style="color:#059669;">Rp {{ number_format($totalCustomers > 0 ? ($totalAllReceivable / $totalCustomers) : 0, 0, ',', '.') }}</div>
                <div style="font-size: 11.5px; color: var(--text-secondary);">Eksposur piutang per pelanggan</div>
            </div>
        </div>
    </div>
    @endif

    {{-- Tabel Rekap Customer --}}
    <div class="card mb-0">
        @if($hasViewed)
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <h3>Daftar Rekap Piutang per Customer</h3>
            <span style="font-size:12px; color:var(--text-secondary);">
                {{ $selectedCustomer ? 'Customer: ' . $selectedCustomer->name : 'Semua Customer' }}
                &bull; {{ $customers->count() }} customer
            </span>
        </div>
        @endif
        <div class="table-responsive mb-0">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th style="width: 250px;">Customer / Pelanggan</th>
                        <th style="text-align: center; width: 120px;">Invoice Aktif</th>
                        <th style="text-align: right; width: 180px;">Total Piutang</th>
                        <th style="width: 170px;">Invoice Tertua</th>
                        <th style="width: 140px;">Jatuh Tempo</th>
                        <th style="text-align: center; width: 145px;">Keterlambatan</th>
                        <th style="text-align: center; width: 130px;">Kartu Piutang</th>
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
                        @forelse($customers as $c)
                        <tr>
                            <td>
                                @can('accounting.reports.ledger-receivable.view')
                                <a href="{{ route('accounting.reports.ledger-receivable', $c) }}" style="font-weight: 700; color: var(--primary); text-decoration: none; font-size: 13.5px;" title="Klik untuk lihat Kartu Piutang">
                                    {{ $c->name }} &rarr;
                                </a>
                                @endcan
                                <div style="font-size: 11.5px; color: var(--text-secondary); font-family: monospace;">
                                    Kode: {{ $c->code }} &middot; Telp: {{ $c->phone ?? '-' }}
                                </div>
                            </td>
                            <td style="text-align: center;">
                                @if($c->open_invoices_count > 0)
                                    <span class="badge badge-warning" style="font-size: 11px; font-weight: 700;">
                                        {{ $c->open_invoices_count }} Inv
                                    </span>
                                @else
                                    <span class="badge badge-done" style="font-size: 10px;">Lunas</span>
                                @endif
                            </td>
                            <td style="text-align: right; font-weight: 700; color: {{ $c->total_receivable > 0 ? '#0284c7' : '#059669' }}; font-size: 13.5px;">
                                Rp {{ number_format($c->total_receivable, 0, ',', '.') }}
                            </td>
                            <td>
                                @if($c->oldest_invoice_number)
                                    <div style="font-family: monospace; font-weight: 600; font-size: 12px; color: var(--text-primary);">
                                        {{ $c->oldest_invoice_number }}
                                    </div>
                                    <div style="font-size: 11px; color: var(--text-secondary);">
                                        Tgl: {{ $c->oldest_invoice_date ? date('d/m/Y', strtotime($c->oldest_invoice_date)) : '-' }}
                                    </div>
                                @else
                                    <span style="color: var(--text-secondary); font-size: 12px;">-</span>
                                @endif
                            </td>
                            <td>
                                @if($c->oldest_due_date)
                                    <span style="font-size: 12px; font-weight: 500;">
                                        {{ date('d/m/Y', strtotime($c->oldest_due_date)) }}
                                    </span>
                                @else
                                    <span style="color: var(--text-secondary); font-size: 12px;">-</span>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                @if($c->max_overdue_days > 0)
                                    <span class="badge badge-danger" style="font-size: 11px; font-weight: 700;">
                                        <i class="fa-solid fa-triangle-exclamation"></i> Lewat {{ $c->max_overdue_days }} hari
                                    </span>
                                @elseif($c->total_receivable > 0)
                                    <span class="badge badge-primary" style="font-size: 10px;">
                                        <i class="fa-solid fa-clock"></i> Belum Jatuh Tempo
                                    </span>
                                @else
                                    <span style="color: var(--text-secondary); font-size: 12px;">-</span>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                @can('accounting.reports.ledger-receivable.view')
                                <a href="{{ route('accounting.reports.ledger-receivable', $c) }}" class="btn btn-secondary btn-sm" style="font-size: 11px; padding: 4px 10px; color: var(--primary);" title="Buka Kartu Piutang Customer">
                                    <i class="fa-solid fa-book"></i> Kartu Piutang
                                </a>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-400 font-sans">
                                Tidak ada customer dengan saldo piutang sesuai filter.
                            </td>
                        </tr>
                        @endforelse
                    @endif
                </tbody>
                @if($hasViewed && $customers->isNotEmpty())
                <tfoot>
                    <tr style="background: #f1f5f9; font-weight: 800;">
                        <td>TOTAL KESELURUHAN ({{ $customers->count() }} CUSTOMER)</td>
                        <td style="text-align: center;">{{ number_format($totalOpenInvoices) }} Inv</td>
                        <td style="text-align: right; color: #0284c7; font-size: 14px;">Rp {{ number_format($totalAllReceivable, 0, ',', '.') }}</td>
                        <td colspan="4"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
