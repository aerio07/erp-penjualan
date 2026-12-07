@extends('layouts.app')
@section('title', 'Umur Piutang (AR Aging)')
@section('page-title', 'Umur Piutang (AR Aging)')

@section('content')
<div class="animate-in flex flex-col gap-6" x-data="{
    errorMsg: '',
    getValues() {
        const form = this.$refs.filterForm;
        return {
            reportType: form?.querySelector('[name=report_type]')?.value || '',
            customerId: form?.querySelector('[name=customer_id]')?.value || '',
            agingBucket: form?.querySelector('[name=aging_bucket]')?.value || 'ALL',
        };
    },
    validateInputs() {
        const { reportType } = this.getValues();
        if (!reportType) {
            this.errorMsg = 'Type laporan (SUMMARY / DETAIL) wajib dipilih terlebih dahulu.';
            return false;
        }
        this.errorMsg = '';
        return true;
    },
    get queryParams() {
        const { reportType, customerId, agingBucket } = this.getValues();
        const params = {
            report_type: reportType,
            aging_bucket: agingBucket || 'ALL',
        };
        if (customerId) {
            params.customer_id = customerId;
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
        window.open('{{ route('accounting.reports.receivables.pdf') }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route('accounting.reports.receivables.excel') }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>Umur Piutang (AR Aging)</h1>
            <p>Analisis umur piutang penjualan dalam mode Summary (per Customer) atau Detail (per Invoice)</p>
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
            <h3>Filter Laporan Umur Piutang</h3>
        </div>
        <div class="card-body">
            @can('accounting.reports.receivables.view')
            <form x-ref="filterForm" method="GET" action="{{ route('accounting.reports.receivables') }}" @submit="submitView($event)" novalidate>
                <input type="hidden" name="view" value="1">

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px 18px; margin-bottom: 18px; align-items: center;">
                    {{-- Kiri: Type (SUMMARY / DETAIL) --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: auto !important; min-width: 68px; white-space: nowrap; margin-bottom: 0 !important; flex-shrink: 0;">Type <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="report_type" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="">-- Pilih Tipe --</option>
                                <option value="SUMMARY" {{ $reportType === 'SUMMARY' ? 'selected' : '' }}>SUMMARY (Per Customer)</option>
                                <option value="DETAIL" {{ $reportType === 'DETAIL' ? 'selected' : '' }}>DETAIL (Per Invoice)</option>
                            </select>
                        </div>
                    </div>

                    {{-- Tengah: Customer (Searchable, Opsional) --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: auto !important; min-width: 78px; white-space: nowrap; margin-bottom: 0 !important; flex-shrink: 0;">Customer</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="customer_id"
                                :options="$customers"
                                :value="$customerId"
                                placeholder="-- Semua Customer --"
                                search-placeholder="Cari kode atau nama customer..."
                            />
                        </div>
                    </div>

                    {{-- Kanan: Umur (Aging, Opsional) --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: auto !important; min-width: 54px; white-space: nowrap; margin-bottom: 0 !important; flex-shrink: 0;">Umur</label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="aging_bucket" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="ALL" {{ $agingBucket === 'ALL' ? 'selected' : '' }}>Semua Umur</option>
                                <option value="current" {{ $agingBucket === 'current' ? 'selected' : '' }}>Belum Jatuh Tempo</option>
                                <option value="1_30" {{ $agingBucket === '1_30' ? 'selected' : '' }}>1 - 30 Hari</option>
                                <option value="31_60" {{ $agingBucket === '31_60' ? 'selected' : '' }}>31 - 60 Hari</option>
                                <option value="61_90" {{ $agingBucket === '61_90' ? 'selected' : '' }}>61 - 90 Hari</option>
                                <option value="over_90" {{ $agingBucket === 'over_90' ? 'selected' : '' }}>&gt; 90 Hari</option>
                            </select>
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
                    <a href="{{ route('accounting.reports.receivables') }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
                        <i class="fa-solid fa-rotate-left"></i> Clear
                    </a>
                </div>
            </form>
            @endcan
        </div>
    </div>

    @if($hasViewed)
    {{-- Stats Cards Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3">
        <div class="stat-card border-l-4 border-[#03193c]" style="padding: 12px 14px !important; gap: 10px !important;">
            <div class="stat-icon" style="background:#e2e8f0; color:#03193c; width: 38px !important; height: 38px !important; min-width: 38px !important; font-size: 16px !important;">
                <i class="fa-solid fa-sack-dollar"></i>
            </div>
            <div class="stat-info" style="min-width: 0;">
                <div class="stat-label" style="font-size: 10.5px !important; margin-bottom: 2px !important;">Total Piutang</div>
                <div class="stat-value text-slate-900" style="font-size: 13px !important; font-weight: 700 !important; white-space: nowrap !important;">
                    Rp {{ number_format($totalOutstanding, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-[#0284c7]" style="padding: 12px 14px !important; gap: 10px !important;">
            <div class="stat-icon" style="background:#e0f2fe; color:#0284c7; width: 38px !important; height: 38px !important; min-width: 38px !important; font-size: 16px !important;">
                <i class="fa-solid fa-clock"></i>
            </div>
            <div class="stat-info" style="min-width: 0;">
                <div class="stat-label" style="font-size: 10.5px !important; margin-bottom: 2px !important;">Belum Jatuh Tempo</div>
                <div class="stat-value text-slate-900" style="font-size: 13px !important; font-weight: 700 !important; white-space: nowrap !important;">
                    Rp {{ number_format($bucketCurrent, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-[#d97706]" style="padding: 12px 14px !important; gap: 10px !important;">
            <div class="stat-icon" style="background:#fef3c7; color:#d97706; width: 38px !important; height: 38px !important; min-width: 38px !important; font-size: 16px !important;">
                <i class="fa-solid fa-calendar-day"></i>
            </div>
            <div class="stat-info" style="min-width: 0;">
                <div class="stat-label" style="font-size: 10.5px !important; margin-bottom: 2px !important;">1 - 30 Hari</div>
                <div class="stat-value text-[#d97706]" style="font-size: 13px !important; font-weight: 700 !important; white-space: nowrap !important;">
                    Rp {{ number_format($bucket1to30, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-[#ea580c]" style="padding: 12px 14px !important; gap: 10px !important;">
            <div class="stat-icon" style="background:#ffedd5; color:#ea580c; width: 38px !important; height: 38px !important; min-width: 38px !important; font-size: 16px !important;">
                <i class="fa-solid fa-calendar-days"></i>
            </div>
            <div class="stat-info" style="min-width: 0;">
                <div class="stat-label" style="font-size: 10.5px !important; margin-bottom: 2px !important;">31 - 60 Hari</div>
                <div class="stat-value text-[#ea580c]" style="font-size: 13px !important; font-weight: 700 !important; white-space: nowrap !important;">
                    Rp {{ number_format($bucket31to60, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-[#dc2626]" style="padding: 12px 14px !important; gap: 10px !important;">
            <div class="stat-icon" style="background:#fee2e2; color:#dc2626; width: 38px !important; height: 38px !important; min-width: 38px !important; font-size: 16px !important;">
                <i class="fa-solid fa-calendar-minus"></i>
            </div>
            <div class="stat-info" style="min-width: 0;">
                <div class="stat-label" style="font-size: 10.5px !important; margin-bottom: 2px !important;">61 - 90 Hari</div>
                <div class="stat-value text-[#dc2626]" style="font-size: 13px !important; font-weight: 700 !important; white-space: nowrap !important;">
                    Rp {{ number_format($bucket61to90, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="stat-card border-l-4 border-[#991b1b]" style="padding: 12px 14px !important; gap: 10px !important;">
            <div class="stat-icon" style="background:#fee2e2; color:#991b1b; width: 38px !important; height: 38px !important; min-width: 38px !important; font-size: 16px !important;">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div class="stat-info" style="min-width: 0;">
                <div class="stat-label" style="font-size: 10.5px !important; margin-bottom: 2px !important;">&gt; 90 Hari</div>
                <div class="stat-value text-[#991b1b]" style="font-size: 13px !important; font-weight: 700 !important; white-space: nowrap !important;">
                    Rp {{ number_format($bucketOver90, 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Tabel Umur Piutang --}}
    <div class="card mb-0">
        @if($hasViewed)
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <h3>
                {{ $reportType === 'SUMMARY' ? 'Summary Umur Piutang per Customer' : 'Detail Umur Piutang per Invoice' }}
                ({{ $selectedCustomerName }})
            </h3>
            <span style="font-size:12px; color:var(--text-secondary);">
                Umur: {{ $selectedBucketLabel }} &bull;
                {{ $reportType === 'SUMMARY' ? $summaryRows->count() . ' customer' : $openInvoices->count() . ' invoice' }}
            </span>
        </div>
        @endif

        <div class="table-responsive mb-0">
            @if(!$hasViewed)
                <table class="erp-table">
                    <tbody>
                        <tr>
                            <td class="text-center py-10 text-slate-400 font-sans">
                                No data found. Silakan pilih <strong>Type (SUMMARY / DETAIL)</strong> terlebih dahulu, lalu klik <strong>View Report</strong>.
                            </td>
                        </tr>
                    </tbody>
                </table>
            @elseif($reportType === 'SUMMARY')
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th style="width:45px; text-align:center;">No</th>
                            <th>Customer</th>
                            <th style="text-align:right; white-space:nowrap;">Total Tagihan</th>
                            <th style="text-align:right; white-space:nowrap;">Total Diterima</th>
                            <th style="text-align:right; white-space:nowrap;">Sisa Piutang</th>
                            <th style="text-align:right; white-space:nowrap;">Belum Jatuh Tempo</th>
                            <th style="text-align:right; white-space:nowrap;">1 - 30 Hari</th>
                            <th style="text-align:right; white-space:nowrap;">31 - 60 Hari</th>
                            <th style="text-align:right; white-space:nowrap;">61 - 90 Hari</th>
                            <th style="text-align:right; white-space:nowrap;">&gt; 90 Hari</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($summaryRows as $i => $row)
                        <tr>
                            <td style="text-align:center;">{{ $i + 1 }}</td>
                            <td>
                                <div class="font-semibold text-slate-900">
                                    {{ $row->customer_code !== '-' ? $row->customer_code . ' - ' : '' }}{{ $row->customer_name }}
                                </div>
                                <div style="font-size: 11px; color: var(--text-secondary);">
                                    {{ $row->invoice_count }} invoice belum lunas
                                </div>
                            </td>
                            <td style="text-align:right; font-weight:600; color:#334155;">
                                Rp {{ number_format($row->total_billed, 0, ',', '.') }}
                            </td>
                            <td style="text-align:right; font-weight:600; color:#059669;">
                                Rp {{ number_format($row->total_received, 0, ',', '.') }}
                            </td>
                            <td style="text-align:right; font-weight:700; color:#0f172a;">
                                Rp {{ number_format($row->total_receivable, 0, ',', '.') }}
                            </td>
                            <td style="text-align:right;">Rp {{ number_format($row->bucket_current, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:{{ $row->bucket_1_30 > 0 ? '#d97706' : 'inherit' }};">Rp {{ number_format($row->bucket_1_30, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:{{ $row->bucket_31_60 > 0 ? '#ea580c' : 'inherit' }};">Rp {{ number_format($row->bucket_31_60, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:{{ $row->bucket_61_90 > 0 ? '#dc2626' : 'inherit' }};">Rp {{ number_format($row->bucket_61_90, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:{{ $row->bucket_over_90 > 0 ? '#991b1b' : 'inherit' }};">Rp {{ number_format($row->bucket_over_90, 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-8 text-slate-400 font-sans">
                                Tidak ada piutang beredar pada filter yang dipilih.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($summaryRows->isNotEmpty())
                    <tfoot>
                        <tr style="background:#f1f5f9; font-weight:800;">
                            <td colspan="2" style="text-align:right;">TOTAL KESELURUHAN:</td>
                            <td style="text-align:right; color:#334155;">Rp {{ number_format($totalBilled, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#059669;">Rp {{ number_format($totalReceived, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#0f172a;">Rp {{ number_format($totalOutstanding, 0, ',', '.') }}</td>
                            <td style="text-align:right;">Rp {{ number_format($bucketCurrent, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#d97706;">Rp {{ number_format($bucket1to30, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#ea580c;">Rp {{ number_format($bucket31to60, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#dc2626;">Rp {{ number_format($bucket61to90, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#991b1b;">Rp {{ number_format($bucketOver90, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            @else
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th style="width:45px; text-align:center;">No</th>
                            <th>Customer</th>
                            <th style="white-space:nowrap;">No. Invoice</th>
                            <th style="white-space:nowrap;">Tgl Invoice</th>
                            <th style="white-space:nowrap;">Jatuh Tempo</th>
                            <th style="text-align:right; white-space:nowrap;">Total Tagihan</th>
                            <th style="text-align:right; white-space:nowrap;">Total Diterima</th>
                            <th style="text-align:right; white-space:nowrap;">Sisa Piutang</th>
                            <th style="text-align:right; white-space:nowrap;">Belum Jatuh Tempo</th>
                            <th style="text-align:right; white-space:nowrap;">1 - 30 Hari</th>
                            <th style="text-align:right; white-space:nowrap;">31 - 60 Hari</th>
                            <th style="text-align:right; white-space:nowrap;">61 - 90 Hari</th>
                            <th style="text-align:right; white-space:nowrap;">&gt; 90 Hari</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($summaryRows as $cIdx => $row)
                            @foreach($row->invoices as $invIdx => $inv)
                            <tr>
                                <td style="text-align:center;">{{ $invIdx === 0 ? $cIdx + 1 : '' }}</td>
                                <td class="font-semibold text-slate-900">
                                    @if($invIdx === 0)
                                        {{ $row->customer_code !== '-' ? $row->customer_code . ' - ' : '' }}{{ $row->customer_name }}
                                    @endif
                                </td>
                                <td style="font-family:monospace; font-weight:600; white-space:nowrap;">
                                    @can('sales.invoices.view')
                                    <a href="{{ route('sales.invoices.show', $inv) }}" class="text-[#03193c] hover:underline">
                                        {{ $inv->invoice_number }}
                                    </a>
                                    @endcan
                                </td>
                                <td style="white-space:nowrap;">{{ $inv->invoice_date ? $inv->invoice_date->format('d/m/Y') : '-' }}</td>
                                <td style="white-space:nowrap;">{{ $inv->due_date ? $inv->due_date->format('d/m/Y') : '-' }}</td>
                                <td style="text-align:right; font-weight:600; color:#334155; white-space:nowrap;">
                                    Rp {{ number_format($inv->total_paid + $inv->outstanding_amount, 0, ',', '.') }}
                                </td>
                                <td style="text-align:right; font-weight:600; color:#059669; white-space:nowrap;">
                                    Rp {{ number_format($inv->total_paid, 0, ',', '.') }}
                                </td>
                                <td style="text-align:right; font-weight:700; color:#0f172a; white-space:nowrap;">
                                    Rp {{ number_format($inv->outstanding_amount, 0, ',', '.') }}
                                </td>
                                <td style="text-align:right; white-space:nowrap;">
                                    Rp {{ number_format($inv->aging_bucket === 'current' ? $inv->outstanding_amount : 0, 0, ',', '.') }}
                                </td>
                                <td style="text-align:right; white-space:nowrap; color:{{ $inv->aging_bucket === '1_30' ? '#d97706' : 'inherit' }};">
                                    Rp {{ number_format($inv->aging_bucket === '1_30' ? $inv->outstanding_amount : 0, 0, ',', '.') }}
                                </td>
                                <td style="text-align:right; white-space:nowrap; color:{{ $inv->aging_bucket === '31_60' ? '#ea580c' : 'inherit' }};">
                                    Rp {{ number_format($inv->aging_bucket === '31_60' ? $inv->outstanding_amount : 0, 0, ',', '.') }}
                                </td>
                                <td style="text-align:right; white-space:nowrap; color:{{ $inv->aging_bucket === '61_90' ? '#dc2626' : 'inherit' }};">
                                    Rp {{ number_format($inv->aging_bucket === '61_90' ? $inv->outstanding_amount : 0, 0, ',', '.') }}
                                </td>
                                <td style="text-align:right; white-space:nowrap; color:{{ $inv->aging_bucket === 'over_90' ? '#991b1b' : 'inherit' }};">
                                    Rp {{ number_format($inv->aging_bucket === 'over_90' ? $inv->outstanding_amount : 0, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach
                        @empty
                        <tr>
                            <td colspan="13" class="text-center py-8 text-slate-400 font-sans">
                                Tidak ada piutang beredar pada filter yang dipilih.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($openInvoices->isNotEmpty())
                    <tfoot>
                        <tr style="background:#f1f5f9; font-weight:800;">
                            <td colspan="5" style="text-align:right;">TOTAL KESELURUHAN:</td>
                            <td style="text-align:right; color:#334155; white-space:nowrap;">Rp {{ number_format($totalBilled, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#059669; white-space:nowrap;">Rp {{ number_format($totalReceived, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#0f172a; white-space:nowrap;">Rp {{ number_format($totalOutstanding, 0, ',', '.') }}</td>
                            <td style="text-align:right; white-space:nowrap;">Rp {{ number_format($bucketCurrent, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#d97706; white-space:nowrap;">Rp {{ number_format($bucket1to30, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#ea580c; white-space:nowrap;">Rp {{ number_format($bucket31to60, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#dc2626; white-space:nowrap;">Rp {{ number_format($bucket61to90, 0, ',', '.') }}</td>
                            <td style="text-align:right; color:#991b1b; white-space:nowrap;">Rp {{ number_format($bucketOver90, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            @endif
        </div>
    </div>
</div>
@endsection
