@extends('layouts.app')

@section('title', 'Hutang Jatuh Tempo')
@section('page-title', 'Hutang Jatuh Tempo')

@section('content')
<div class="animate-in flex flex-col gap-6" x-data="{
    errorMsg: '',
    getValues() {
        const form = this.$refs.filterForm;
        return {
            days: form?.querySelector('[name=days]')?.value || '',
            supplierId: form?.querySelector('[name=supplier_id]')?.value || '',
            search: form?.querySelector('[name=q]')?.value || '',
        };
    },
    validateInputs() {
        const { days } = this.getValues();
        if (!days) {
            this.errorMsg = 'Rentang Jatuh Tempo wajib dipilih terlebih dahulu.';
            return false;
        }
        this.errorMsg = '';
        return true;
    },
    get queryParams() {
        const { days, supplierId, search } = this.getValues();
        const params = { days };
        if (supplierId) params.supplier_id = supplierId;
        if (search) params.q = search;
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
        window.open('{{ route('accounting.reports.payables-upcoming.pdf') }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route('accounting.reports.payables-upcoming.excel') }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>Hutang Jatuh Tempo</h1>
            <p>Daftar tagihan pembelian yang mendekati jatuh tempo (belum telat) untuk perencanaan pembayaran ke supplier</p>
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
            <h3>Filter Hutang Jatuh Tempo</h3>
        </div>
        <div class="card-body">
            @can('accounting.reports.payables-upcoming.view')
            <form x-ref="filterForm" method="GET" action="{{ route('accounting.reports.payables-upcoming') }}" @submit="submitView($event)" novalidate>
                <input type="hidden" name="view" value="1">

                <div class="form-row form-row-3" style="margin-bottom: 18px; align-items: center;">
                    {{-- Kiri: Rentang Jatuh Tempo --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 90px !important; margin-bottom: 0 !important; flex-shrink: 0;">Jatuh Tempo <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="days" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="">-- Pilih Rentang --</option>
                                <option value="all" {{ (string) $days === 'all' ? 'selected' : '' }}>Semua (Seluruh Hutang Akan Jatuh Tempo)</option>
                                <option value="7" {{ (string) $days === '7' ? 'selected' : '' }}>7 Hari ke Depan (1 Minggu)</option>
                                <option value="14" {{ (string) $days === '14' ? 'selected' : '' }}>14 Hari ke Depan (2 Minggu)</option>
                                <option value="30" {{ (string) $days === '30' ? 'selected' : '' }}>30 Hari ke Depan (1 Bulan)</option>
                                <option value="60" {{ (string) $days === '60' ? 'selected' : '' }}>60 Hari ke Depan (2 Bulan)</option>
                                <option value="90" {{ (string) $days === '90' ? 'selected' : '' }}>90 Hari ke Depan (3 Bulan)</option>
                            </select>
                        </div>
                    </div>

                    {{-- Tengah: Supplier (Searchable, Opsional) --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Supplier</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="supplier_id"
                                :options="$suppliers"
                                :value="$supplierId"
                                placeholder="-- Semua Supplier --"
                                search-placeholder="Cari kode atau nama supplier..."
                            />
                        </div>
                    </div>

                    {{-- Kanan: Pencarian No. Invoice / PO --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Cari</label>
                        <div style="flex: 1; min-width: 0;">
                            <input type="text" name="q" value="{{ $search }}" class="form-control" style="height: 40px !important; width: 100% !important;" placeholder="No. Invoice atau No. PO...">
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
                    <a href="{{ route('accounting.reports.payables-upcoming') }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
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
        <div class="stat-card border-l-4 border-[#dc2626]">
            <div class="stat-icon" style="background:#fee2e2; color:#dc2626;">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Total Hutang Mendekati Jatuh Tempo</div>
                <div class="stat-value" style="color:#dc2626;">Rp {{ number_format($totalUpcomingAmount, 0, ',', '.') }}</div>
                <div style="font-size: 11.5px; color: var(--text-secondary);">Sisa tagihan bersih ({{ $daysLabel }})</div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-[#f59e0b]">
            <div class="stat-icon" style="background:#fef3c7; color:#d97706;">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Jumlah Invoice</div>
                <div class="stat-value" style="color:#d97706;">{{ $totalUpcomingCount }} Dokumen</div>
                <div style="font-size: 11.5px; color: var(--text-secondary);">Menunggu pelunasan ke supplier</div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-[#10b981]">
            <div class="stat-icon" style="background:#d1fae5; color:#059669;">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div class="stat-info">
                <div class="stat-label">Status Monitoring</div>
                <div class="stat-value" style="color:#059669; font-size: 18px;">Terjadwal &amp; Siap Bayar</div>
                <div style="font-size: 11.5px; color: var(--text-secondary);">Potongan retur otomatis diperhitungkan</div>
            </div>
        </div>
    </div>
    @endif

    {{-- Tabel Invoice --}}
    <div class="card mb-0">
        @if($hasViewed)
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <h3>Daftar Hutang Akan Jatuh Tempo ({{ $daysLabel }})</h3>
            <span style="font-size:12px; color:var(--text-secondary);">
                {{ $selectedSupplier ? 'Supplier: ' . $selectedSupplier->name : 'Semua Supplier' }}
                &bull; {{ $totalUpcomingCount }} invoice
            </span>
        </div>
        @endif
        <div class="table-responsive mb-0">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th style="width: 145px;">No. Invoice</th>
                        <th style="width: 220px;">Supplier</th>
                        <th style="width: 110px;">Tgl Invoice</th>
                        <th style="width: 110px;">Jatuh Tempo</th>
                        <th style="width: 120px; text-align: center;">Sisa Hari</th>
                        <th style="text-align: right; width: 135px;">Total Tagihan</th>
                        <th style="text-align: right; width: 120px;">Retur (-)</th>
                        <th style="text-align: right; width: 125px;">Dibayar (-)</th>
                        <th style="text-align: right; width: 145px;">Sisa Hutang</th>
                        <th style="text-align: center; width: 80px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if(!$hasViewed)
                    <tr>
                        <td colspan="10" class="text-center py-10 text-slate-400 font-sans">
                            No data found. Silakan pilih <strong>Jatuh Tempo</strong> terlebih dahulu, lalu klik <strong>View Report</strong>.
                        </td>
                    </tr>
                    @else
                        @forelse($invoices as $inv)
                        @php
                            $badgeColor = '#10b981';
                            $badgeBg = '#d1fae5';
                            if ($inv->days_remaining <= 3) {
                                $badgeColor = '#dc2626';
                                $badgeBg = '#fee2e2';
                            } elseif ($inv->days_remaining <= 7) {
                                $badgeColor = '#d97706';
                                $badgeBg = '#fef3c7';
                            }
                        @endphp
                        <tr>
                            <td>
                                <strong style="color: var(--primary); font-family: monospace;">{{ $inv->invoice_number }}</strong>
                                <div style="font-size: 11px; color: var(--text-secondary);">
                                    PO: {{ $inv->purchaseOrder?->po_number ?? '-' }}
                                </div>
                            </td>
                            <td>
                                <strong style="color: var(--text-primary);">
                                    {{ $inv->purchaseOrder?->supplier?->name ?? 'Supplier Umum' }}
                                </strong>
                                <div style="font-size: 11px; color: var(--text-secondary);">
                                    {{ $inv->purchaseOrder?->supplier?->code ?? '' }}
                                </div>
                            </td>
                            <td style="font-size: 12.5px; color: var(--text-secondary);">
                                {{ \Carbon\Carbon::parse($inv->invoice_date)->format('d/m/Y') }}
                            </td>
                            <td style="font-weight: 600; font-size: 12.5px;">
                                {{ \Carbon\Carbon::parse($inv->due_date)->format('d/m/Y') }}
                            </td>
                            <td style="text-align: center;">
                                <span style="display: inline-block; padding: 3px 8px; border-radius: 9999px; font-size: 11.5px; font-weight: 700; background: {{ $badgeBg }}; color: {{ $badgeColor }};">
                                    @if($inv->days_remaining == 0)
                                        Hari Ini
                                    @else
                                        {{ $inv->days_remaining }} hari lagi
                                    @endif
                                </span>
                            </td>
                            <td style="text-align: right; color: var(--text-secondary);">
                                Rp {{ number_format($inv->total_amount, 0, ',', '.') }}
                            </td>
                            <td style="text-align: right; color: #059669;">
                                {{ $inv->total_reversed_amount > 0 ? '- Rp ' . number_format($inv->total_reversed_amount, 0, ',', '.') : '-' }}
                            </td>
                            <td style="text-align: right; color: #0284c7;">
                                {{ $inv->total_paid > 0 ? '- Rp ' . number_format($inv->total_paid, 0, ',', '.') : '-' }}
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #dc2626; font-size: 13.5px;">
                                Rp {{ number_format($inv->outstanding_amount, 0, ',', '.') }}
                            </td>
                            <td style="text-align: center;">
                                @can('purchase.invoices.view')
                                <a href="{{ route('purchase.invoices.show', $inv) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail Invoice">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-8 text-slate-400 font-sans">
                                Tidak ada tagihan hutang yang akan jatuh tempo pada rentang {{ $daysLabel }}.
                            </td>
                        </tr>
                        @endforelse
                    @endif
                </tbody>
                @if($hasViewed && $invoices->isNotEmpty())
                <tfoot>
                    <tr style="background: #f1f5f9; font-weight: 800;">
                        <td colspan="5" style="text-align: right;">TOTAL KESELURUHAN:</td>
                        <td style="text-align: right;">Rp {{ number_format($totalInvoiceAmount, 0, ',', '.') }}</td>
                        <td style="text-align: right; color: #059669;">- Rp {{ number_format($totalReversedAmount, 0, ',', '.') }}</td>
                        <td style="text-align: right; color: #0284c7;">- Rp {{ number_format($totalPaidAmount, 0, ',', '.') }}</td>
                        <td style="text-align: right; color: #dc2626; font-size: 14px;">Rp {{ number_format($totalUpcomingAmount, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
