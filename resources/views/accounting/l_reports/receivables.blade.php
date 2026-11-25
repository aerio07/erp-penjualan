@extends('layouts.app')
@section('title', 'Umur Piutang (AR Aging)')
@section('page-title', 'Umur Piutang (AR Aging)')

@section('content')
<div class="animate-in flex flex-col gap-6" x-data="{
    errorMsg: '',
    getValues() {
        const form = this.$refs.filterForm;
        return {
            customerId: form?.querySelector('[name=customer_id]')?.value || '',
            agingBucket: form?.querySelector('[name=aging_bucket]')?.value || '',
        };
    },
    validateInputs() {
        const { customerId, agingBucket } = this.getValues();
        if (!customerId) {
            this.errorMsg = 'Customer wajib dipilih terlebih dahulu.';
            return false;
        }
        if (!agingBucket) {
            this.errorMsg = 'Kategori Umur (Aging) wajib dipilih terlebih dahulu.';
            return false;
        }
        this.errorMsg = '';
        return true;
    },
    get queryParams() {
        const { customerId, agingBucket } = this.getValues();
        return new URLSearchParams({
            customer_id: customerId,
            aging_bucket: agingBucket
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
            <p>Rincian piutang penjualan per customer dikelompokkan berdasarkan umur jatuh tempo</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('accounting.reports.receivables-by-customer') }}" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-users"></i> Rekap per Customer
            </a>
            <a href="{{ route('accounting.reports.receivables-upcoming') }}" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-calendar-week"></i> Jatuh Tempo
            </a>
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
            <form x-ref="filterForm" method="GET" action="{{ route('accounting.reports.receivables') }}" @submit="submitView($event)">
                <input type="hidden" name="view" value="1">

                <div class="form-row" style="margin-bottom: 18px; align-items: center;">
                    {{-- Kiri: Customer (Searchable Select) --}}
                    @php
                        $customerOptions = collect([
                            ['value' => 'ALL', 'label' => 'Semua Customer'],
                        ])->merge(
                            $customers->map(fn($c) => [
                                'value' => (string) $c->id,
                                'label' => ($c->code ? "[{$c->code}] " : '') . $c->name,
                            ])
                        )->values()->all();
                    @endphp
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 90px !important; margin-bottom: 0 !important; flex-shrink: 0;">Customer <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="customer_id"
                                :options="$customerOptions"
                                :value="$customerId"
                                placeholder="-- Cari / Pilih Customer --"
                                searchPlaceholder="Cari kode atau nama customer..."
                                :required="true"
                            />
                        </div>
                    </div>

                    {{-- Kanan: Umur (Aging) --}}
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 90px !important; margin-bottom: 0 !important; flex-shrink: 0;">Umur <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="aging_bucket" class="form-control" required style="height: 40px !important; width: 100% !important;">
                                <option value="" {{ $agingBucket === '' ? 'selected' : '' }}>-- Pilih Kategori Umur --</option>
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
            <h3>Rincian Umur Piutang ({{ $selectedCustomerName }})</h3>
            <span style="font-size:12px; color:var(--text-secondary);">
                Filter: {{ $selectedBucketLabel }} • {{ $openInvoices->count() }} invoice
            </span>
        </div>
        @endif
        <div class="table-responsive mb-0">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th style="width:40px; text-align:center;">No</th>
                        <th>No. Invoice</th>
                        <th>Customer</th>
                        <th>Tgl Invoice</th>
                        <th>Jatuh Tempo</th>
                        <th style="text-align:center;">Umur (Aging)</th>
                        <th style="text-align:right;">Tagihan Efektif</th>
                        <th style="text-align:right;">Sisa Piutang</th>
                        <th style="text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if(!$hasViewed)
                    <tr>
                        <td colspan="9" class="text-center py-10 text-slate-400 font-sans">
                            No data found. Silakan pilih <strong>Customer</strong> dan <strong>Umur</strong> terlebih dahulu, lalu klik <strong>View Report</strong>.
                        </td>
                    </tr>
                    @else
                        @forelse($openInvoices as $i => $inv)
                        <tr>
                            <td style="text-align:center;">{{ $i + 1 }}</td>
                            <td style="font-family:monospace; font-weight:600;">
                                <a href="{{ route('sales.invoices.show', $inv) }}" class="text-[#03193c] hover:underline">
                                    {{ $inv->invoice_number }}
                                </a>
                            </td>
                            <td class="font-medium">{{ $inv->salesOrder?->customer?->name ?? '-' }}</td>
                            <td>{{ $inv->invoice_date ? $inv->invoice_date->format('d/m/Y') : '-' }}</td>
                            <td>{{ $inv->due_date ? $inv->due_date->format('d/m/Y') : '-' }}</td>
                            <td style="text-align:center;">
                                @if($inv->aging_bucket === 'current')
                                    <span class="badge badge-done" style="background:#e0f2fe; color:#0369a1; border-color:#bae6fd;">Belum Jatuh Tempo</span>
                                @elseif($inv->aging_bucket === '1_30')
                                    <span class="badge" style="background:#fef3c7; color:#b45309; border-color:#fde68a;">1 - 30 Hari</span>
                                @elseif($inv->aging_bucket === '31_60')
                                    <span class="badge" style="background:#ffedd5; color:#c2410c; border-color:#fed7aa;">31 - 60 Hari</span>
                                @elseif($inv->aging_bucket === '61_90')
                                    <span class="badge badge-cancelled" style="background:#fee2e2; color:#b91c1c; border-color:#fecaca;">61 - 90 Hari</span>
                                @else
                                    <span class="badge badge-cancelled" style="background:#7f1d1d; color:#ffffff; border-color:#991b1b;">&gt; 90 Hari</span>
                                @endif
                            </td>
                            <td style="text-align:right;">
                                Rp {{ number_format($inv->effective_total_amount, 0, ',', '.') }}
                                @if($inv->total_reversed_amount > 0)
                                    <div class="text-[11px] text-slate-400">
                                        Retur: -Rp {{ number_format($inv->total_reversed_amount, 0, ',', '.') }}
                                    </div>
                                @endif
                                @if($inv->total_credit_note_amount > 0)
                                    <div class="text-[11px] text-emerald-600">
                                        Credit Note: -Rp {{ number_format($inv->total_credit_note_amount, 0, ',', '.') }}
                                    </div>
                                @endif
                                @if($inv->total_debit_note_amount > 0)
                                    <div class="text-[11px] text-amber-600">
                                        Debit Note: +Rp {{ number_format($inv->total_debit_note_amount, 0, ',', '.') }}
                                    </div>
                                @endif
                            </td>
                            <td style="text-align:right;" class="font-bold text-rose-600">
                                Rp {{ number_format($inv->outstanding_amount, 0, ',', '.') }}
                            </td>
                            <td style="text-align:center;">
                                <a href="{{ route('sales.payments.create') }}?invoice_id={{ $inv->id }}" class="btn btn-success btn-sm">
                                    <i class="fa-solid fa-hand-holding-dollar"></i> Terima Bayar
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-8 text-slate-400 font-sans">
                                Tidak ada piutang beredar pada filter yang dipilih.
                            </td>
                        </tr>
                        @endforelse
                    @endif
                </tbody>
                @if($hasViewed)
                <tfoot>
                    <tr style="background:#f1f5f9; font-weight:700;">
                        <td colspan="7" style="text-align:right;">TOTAL SISA PIUTANG:</td>
                        <td style="text-align:right; color:#dc2626; font-size:14px;">Rp {{ number_format($totalOutstanding, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
