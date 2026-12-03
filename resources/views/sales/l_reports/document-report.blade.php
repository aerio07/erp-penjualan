@extends('layouts.app')
@section('title', $reportTitle)
@section('page-title', $reportTitle)

@php
    $customerOptions = collect([['id' => '', 'name' => '-- Semua Customer --']])->concat(
        $customers->map(fn($c) => [
            'id'      => (string) $c->id,
            'name'    => $c->name . ($c->code ? " ({$c->code})" : ''),
            'subtext' => $c->code,
        ])
    );
    $warehouseOptions = collect([['id' => '', 'name' => '-- Semua Gudang --']])->concat(
        $warehouses->map(fn($w) => [
            'id'   => (string) $w->id,
            'name' => $w->name . ($w->code ? " ({$w->code})" : ''),
        ])
    );
    $productOptions = collect([['id' => '', 'name' => '-- Semua Barang --']])->concat(
        $products->map(fn($p) => [
            'id'      => (string) $p->id,
            'name'    => $p->name . ($p->sku ? " ({$p->sku})" : ''),
            'subtext' => $p->sku,
        ])
    );
@endphp

@section('content')
<div class="animate-in flex flex-col gap-6" x-data="{
    errorMsg: '',
    getValues() {
        const form = this.$refs.filterForm;
        return {
            reportType: form?.querySelector('[name=report_type]')?.value || 'summary',
            groupBy: form?.querySelector('[name=group_by]')?.value || 'by_customer',
            dateFrom: form?.querySelector('[name=date_from]')?.value || '',
            dateTo: form?.querySelector('[name=date_to]')?.value || '',
            customerId: form?.querySelector('[name=customer_id]')?.value || '',
            warehouseId: form?.querySelector('[name=warehouse_id]')?.value || '',
            productId: form?.querySelector('[name=product_id]')?.value || '',
            status: form?.querySelector('[name=status]')?.value || '',
            q: form?.querySelector('[name=q]')?.value || '',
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
        const { reportType, groupBy, dateFrom, dateTo, customerId, warehouseId, productId, status, q } = this.getValues();
        return new URLSearchParams({
            report_type: reportType,
            group_by: groupBy,
            date_from: dateFrom,
            date_to: dateTo,
            customer_id: customerId,
            warehouse_id: warehouseId,
            product_id: productId,
            status: status,
            q: q,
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
        window.open('{{ route($pdfRoute) }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route($excelRoute) }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>{{ $reportTitle }}</h1>
            <p>{{ $reportSubtitle }}</p>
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
            <h3>Filter {{ $reportTitle }}</h3>
        </div>
        <div class="card-body">
            @can($permission)
            <form x-ref="filterForm" method="GET" action="{{ route($reportRoute) }}" @submit="submitView($event)">
                <input type="hidden" name="view" value="1">

                <div class="form-row {{ $showGroupByFilter ? 'form-row-3' : 'form-row-2' }}" style="margin-bottom: 16px; align-items: center;">
                    @if($showGroupByFilter)
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Group By <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="group_by" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="by_customer" {{ $groupBy === 'by_customer' ? 'selected' : '' }}>By Customer</option>
                                <option value="by_item" {{ $groupBy === 'by_item' ? 'selected' : '' }}>By Item</option>
                            </select>
                        </div>
                    </div>
                    @endif

                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Tipe <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="report_type" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="summary" {{ $reportType === 'summary' ? 'selected' : '' }}>Summary</option>
                                <option value="detail" {{ $reportType === 'detail' ? 'selected' : '' }}>Detail</option>
                            </select>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Period <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;">
                            <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control" style="height: 40px !important; width: 100% !important;" title="Tanggal Mulai">
                            <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control" style="height: 40px !important; width: 100% !important;" title="Tanggal Akhir">
                        </div>
                    </div>
                </div>

                @if($showCustomerFilter || $showWarehouseFilter || $showProductFilter || !empty($showStatusFilter) || !empty($showSearchDocFilter))
                <div class="form-row form-row-2" style="margin-bottom: 18px; align-items: center;">
                    @if($showCustomerFilter)
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Customer</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="customer_id"
                                :options="$customerOptions"
                                :value="$customerId"
                                placeholder="-- Semua Customer --"
                                search-placeholder="Cari nama atau kode customer..."
                            />
                        </div>
                    </div>
                    @endif

                    @if($showWarehouseFilter)
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Gudang</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="warehouse_id"
                                :options="$warehouseOptions"
                                :value="$warehouseId"
                                placeholder="-- Semua Gudang --"
                                search-placeholder="Cari nama atau kode gudang..."
                            />
                        </div>
                    </div>
                    @endif

                    @if($showProductFilter)
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Barang</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="product_id"
                                :options="$productOptions"
                                :value="$productId"
                                placeholder="-- Semua Barang --"
                                search-placeholder="Cari nama atau SKU barang..."
                            />
                        </div>
                    </div>
                    @endif

                    @if(!empty($showStatusFilter))
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Status</label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="status" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="">-- Semua Status --</option>
                                @foreach($statusOptions ?? [] as $opt)
                                    <option value="{{ $opt['value'] }}" {{ ($status ?? '') === $opt['value'] ? 'selected' : '' }}>{{ $opt['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @endif

                    @if(!empty($showSearchDocFilter))
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">{{ $searchLabel ?? 'No. Dok' }}</label>
                        <div style="flex: 1; min-width: 0;">
                            <input type="text" name="q" value="{{ $search ?? '' }}" class="form-control" style="height: 40px !important; width: 100% !important;" placeholder="Cari {{ $searchLabel ?? 'No. Dokumen' }}...">
                        </div>
                    </div>
                    @endif
                </div>
                @endif

                <template x-if="errorMsg">
                    <div style="margin-bottom: 14px; padding: 10px 14px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; color: #b91c1c; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span x-text="errorMsg"></span>
                    </div>
                </template>

                <hr style="border:none; border-top:1px solid var(--border); margin: 0 0 18px 0;">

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
                    <a href="{{ route($reportRoute) }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
                        <i class="fa-solid fa-rotate-left"></i> Clear
                    </a>
                </div>
            </form>
            @endcan
        </div>
    </div>

    @if($hasViewed)
    <div class="card mb-0">
        <div class="card-header">
            <div>
                <h3>
                    {{ $reportTitle }} — {{ strtoupper($reportType) }}
                    @if($showGroupByFilter)
                        ({{ $groupBy === 'by_customer' ? 'BY CUSTOMER' : 'BY ITEM' }})
                    @endif
                </h3>
                <div style="font-size:13px; color:var(--text-secondary); margin-top:2px;">
                    Periode: <strong>{{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }}</strong> s/d <strong>{{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</strong>
                    · Total Baris: <strong>{{ number_format($rows->count(), 0, ',', '.') }}</strong>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="erp-table" style="font-size:12.5px; white-space:nowrap;">
                <thead>
                    <tr>
                        @foreach($columns as $col)
                        <th style="text-align:{{ $col['align'] }};">{{ $col['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                    <tr>
                        @foreach($columns as $col)
                        @php $val = $row[$col['key']] ?? '-'; @endphp
                        <td style="text-align:{{ $col['align'] }}; {{ $col['key'] === 'item_name' ? 'white-space:normal; min-width:200px;' : '' }}">
                            @if($col['format'] === 'number')
                                {{ number_format((float) $val, 0, ',', '.') }}
                            @elseif($col['format'] === 'int')
                                {{ (int) $val }}
                            @else
                                {{ $val }}
                            @endif
                        </td>
                        @endforeach
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ count($columns) }}" style="text-align:center; padding:32px; color:var(--text-muted);">
                            Tidak ada data pada periode &amp; filter yang dipilih.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty() && !empty($totals))
                <tfoot>
                    <tr style="font-weight:700; background:#f8fafc;">
                        @foreach($columns as $idx => $col)
                            @if($idx === 0)
                                <td style="text-align:right;">TOTAL</td>
                            @elseif(array_key_exists($col['key'], $totals))
                                <td style="text-align:right;">{{ number_format((float) $totals[$col['key']], 0, ',', '.') }}</td>
                            @else
                                <td></td>
                            @endif
                        @endforeach
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
