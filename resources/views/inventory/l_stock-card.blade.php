@extends('layouts.app')
@section('title', 'Kartu Stok')
@section('page-title', 'Kartu Stok')

@php
    $warehouseOptions = collect([['id' => '', 'name' => '-- Semua Gudang --']])->concat(
        $warehouses->map(fn($w) => [
            'id'   => (string) $w->id,
            'name' => $w->name . ($w->code ? " ({$w->code})" : ''),
        ])
    );
    $productOptions = collect([['id' => '', 'name' => '-- Semua Barang --']])->concat(
        $products->map(fn($p) => [
            'id'      => (string) $p->id,
            'name'    => $p->name . ' (' . $p->sku . ')',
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
            warehouseId: form?.querySelector('[name=warehouse_id]')?.value || '',
            productId: form?.querySelector('[name=product_id]')?.value || '',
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
        const { warehouseId, productId, dateFrom, dateTo } = this.getValues();
        return new URLSearchParams({
            date_from: dateFrom,
            date_to: dateTo,
            warehouse_id: warehouseId,
            product_id: productId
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
        window.open('{{ route('inventory.stock-card.pdf') }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route('inventory.stock-card.excel') }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>Kartu Stok</h1>
            <p>Rincian mutasi masuk/keluar dan saldo berjalan per gudang dan barang</p>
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
            <h3>Filter Kartu Stok</h3>
        </div>
        <div class="card-body">
            @can('inventory.stock-card.view')
            <form x-ref="filterForm" method="GET" action="{{ route('inventory.stock-card') }}" @submit="submitView($event)">
                <input type="hidden" name="view" value="1">

                <div class="form-row form-row-3" style="margin-bottom: 18px; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Period <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;">
                            <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control" style="height: 40px !important; width: 100% !important;" title="Tanggal Mulai">
                            <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control" style="height: 40px !important; width: 100% !important;" title="Tanggal Akhir">
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Gudang</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="warehouse_id"
                                :options="$warehouseOptions"
                                :value="(string) ($warehouseId ?? '')"
                                placeholder="-- Semua Gudang --"
                                search-placeholder="Cari nama atau kode gudang..."
                            />
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Barang</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="product_id"
                                :options="$productOptions"
                                :value="(string) ($productId ?? '')"
                                placeholder="-- Semua Barang --"
                                search-placeholder="Cari nama atau SKU barang..."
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
                    <a href="{{ route('inventory.stock-card') }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
                        <i class="fa-solid fa-rotate-left"></i> Clear
                    </a>
                </div>
            </form>
            @endcan
        </div>
    </div>

    @if($hasViewed)
        @forelse($cards as $card)
        <div class="card mb-0">
            <div style="padding: 16px 20px; border-bottom: 1px solid var(--border); display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap;">
                <div style="font-size: 13px; line-height: 1.65;">
                    <div><strong>Gudang: {{ $card->warehouse_code }}</strong></div>
                    <div style="color: var(--text-secondary);">Item Code: <span class="mono" style="color:var(--text-primary);">{{ $card->item_code }}</span></div>
                    <div style="color: var(--text-secondary);">Item Name: <span style="color:var(--text-primary);">{{ $card->item_name }}</span></div>
                </div>
                <div style="font-size: 12.5px; line-height: 1.65; text-align:right; color: var(--text-secondary);">
                    <div>Company: <strong style="color:var(--text-primary);">{{ $card->company }}</strong></div>
                    <div>Periode: <strong style="color:var(--text-primary);">{{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</strong></div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="erp-table" style="font-size: 12.5px;">
                    <thead>
                        <tr>
                            <th style="width:60px; text-align:center;">NO</th>
                            <th style="width:120px; text-align:center;">DATE</th>
                            <th>TRANSACTION TYPE</th>
                            <th>TRANSACTION CODE</th>
                            <th style="width:130px; text-align:right;">QTY IN</th>
                            <th style="width:130px; text-align:right;">QTY OUT</th>
                            <th style="width:130px; text-align:right;">BALANCE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($card->rows as $row)
                        <tr>
                            <td style="text-align:center;">{{ $row->no }}</td>
                            <td style="text-align:center;">{{ $row->date ? $row->date->format('d/m/Y') : '-' }}</td>
                            <td>{{ $row->transaction_type }}</td>
                            <td class="mono">
                                @if($row->source_url)
                                    <a href="{{ $row->source_url }}" class="link-primary">{{ $row->transaction_code }}</a>
                                @else
                                    {{ $row->transaction_code }}
                                @endif
                            </td>
                            <td style="text-align:right;">{{ number_format($row->qty_in, 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($row->qty_out, 2, ',', '.') }}</td>
                            <td style="text-align:right; font-weight:600;">{{ number_format($row->balance, 2, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="font-weight:700; background:#f8fafc;">
                            <td colspan="4" style="text-align:right;">TOTAL</td>
                            <td style="text-align:right;">{{ number_format($card->total_in, 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($card->total_out, 2, ',', '.') }}</td>
                            <td style="text-align:right;">{{ number_format($card->ending_balance, 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @empty
        <div class="card mb-0">
            <div class="card-body" style="text-align:center; padding:40px; color:var(--text-muted);">
                <i class="fa-solid fa-box-open" style="font-size:32px; opacity:0.35; margin-bottom:10px;"></i>
                <div>Tidak ada data mutasi maupun saldo awal pada periode &amp; filter yang dipilih.</div>
            </div>
        </div>
        @endforelse
    @endif
</div>
@endsection
