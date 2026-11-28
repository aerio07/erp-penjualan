@extends('layouts.app')
@section('title', 'Rekap Beli per Barang')
@section('page-title', 'Rekap Beli per Barang')

@php
    $productFilterOptions = collect([['id' => '', 'name' => '-- Semua Produk --']])->concat(
        $productOptions->map(fn($p) => [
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
            categoryId: form?.querySelector('[name=category_id]')?.value || '',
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
        const { categoryId, productId, dateFrom, dateTo } = this.getValues();
        return new URLSearchParams({
            date_from: dateFrom,
            date_to: dateTo,
            category_id: categoryId,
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
        window.open('{{ route('purchase.reports.recap-by-product.pdf') }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route('purchase.reports.recap-by-product.excel') }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>Rekap Pembelian per Barang</h1>
            <p>Analisis riwayat pengadaan produk dari tagihan Invoice Pembelian berdasarkan periode dan kategori</p>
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
            <h3>Filter Rekap Pembelian per Barang</h3>
        </div>
        <div class="card-body">
            @can('purchase.reports.recap-by-product.view')
            <form x-ref="filterForm" method="GET" action="{{ route('purchase.reports.recap-by-product') }}" @submit="submitView($event)">
                <input type="hidden" name="view" value="1">

                <div class="form-row form-row-3" style="margin-bottom: 18px; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Kategori</label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="category_id" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="">-- Semua Kategori --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ (string) $categoryId === (string) $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 72px !important; margin-bottom: 0 !important; flex-shrink: 0;">Produk</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="product_id"
                                :options="$productFilterOptions"
                                :value="$productId"
                                placeholder="-- Semua Produk --"
                                search-placeholder="Cari nama atau SKU produk..."
                            />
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
                    <a href="{{ route('purchase.reports.recap-by-product') }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
                        <i class="fa-solid fa-rotate-left"></i> Clear
                    </a>
                </div>
            </form>
            @endcan
        </div>
    </div>

    @if($hasViewed)
    {{-- Executive Summary KPI Cards --}}
    <div class="grid grid-3" style="gap: 16px;">
        <div class="card" style="border-left: 4px solid var(--primary); padding: 16px 20px;">
            <div style="font-size: 11.5px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px;">
                Total Kuantitas Dibeli
            </div>
            <div style="font-size: 24px; font-weight: 700; color: var(--text-primary); margin-top: 4px;">
                {{ number_format($totalItemsPurchased) }} <span style="font-size: 13px; font-weight: 400; color: var(--text-secondary);">Unit / Pcs</span>
            </div>
            <div style="font-size: 12px; color: var(--primary); margin-top: 4px; font-weight: 600;">
                Volume fisik barang masuk
            </div>
        </div>

        <div class="card" style="border-left: 4px solid #ef4444; padding: 16px 20px;">
            <div style="font-size: 11.5px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px;">
                Total Pengeluaran Belanja (DPP)
            </div>
            <div style="font-size: 24px; font-weight: 700; color: #dc2626; margin-top: 4px;">
                Rp {{ number_format($totalSpend, 0, ',', '.') }}
            </div>
            <div style="font-size: 12px; color: #dc2626; margin-top: 4px; font-weight: 500;">
                Akumulasi Nilai Pembelian
            </div>
        </div>

        <div class="card" style="border-left: 4px solid #10b981; padding: 16px 20px;">
            <div style="font-size: 11.5px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px;">
                Rata-rata Belanja per Item
            </div>
            <div style="font-size: 24px; font-weight: 700; color: #059669; margin-top: 4px;">
                Rp {{ number_format($totalItemsPurchased > 0 ? ($totalSpend / $totalItemsPurchased) : 0, 0, ',', '.') }}
            </div>
            <div style="font-size: 12px; color: var(--text-secondary); margin-top: 4px;">
                Efisiensi biaya pengadaan rata-rata
            </div>
        </div>
    </div>

    {{-- Tabel Rekap Pembelian Produk --}}
    <div class="card" style="padding: 0; overflow: hidden;">
        <div class="table-responsive">
            <table class="erp-table" style="margin: 0; width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 280px;">Produk</th>
                        <th style="width: 140px;">Kategori</th>
                        <th style="text-align: center; width: 120px;">Qty Dibeli</th>
                        <th style="text-align: right; width: 180px;">Total Nilai Pembelian</th>
                        <th style="text-align: right; width: 150px;">Rata-rata Harga Beli</th>
                        <th style="text-align: right; width: 150px;">Harga Master</th>
                        <th style="text-align: center; width: 110px;">Transaksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $p)
                    <tr>
                        <td>
                            <div style="font-weight: 700; color: var(--text-primary); font-size: 13.5px;">
                                {{ $p->name }}
                            </div>
                            <div style="font-size: 11.5px; color: var(--text-secondary); font-family: monospace;">
                                SKU: {{ $p->sku }} · Satuan: {{ $p->unit ?? 'pcs' }}
                            </div>
                        </td>
                        <td>
                            <span class="badge" style="background: #f1f5f9; color: #475569; font-size: 11px;">
                                {{ $p->category_name }}
                            </span>
                        </td>
                        <td style="text-align: center; font-weight: 700; font-size: 13.5px; font-family: monospace;">
                            @if($p->total_qty > 0)
                                <span style="color: var(--primary);">{{ number_format($p->total_qty) }}</span> {{ $p->unit }}
                            @else
                                <span style="color: var(--text-secondary); font-weight: normal;">0</span>
                            @endif
                        </td>
                        <td style="text-align: right; font-weight: 700; color: {{ $p->total_amount > 0 ? '#dc2626' : 'var(--text-secondary)' }}; font-size: 13.5px;">
                            Rp {{ number_format($p->total_amount ?: 0, 0, ',', '.') }}
                        </td>
                        <td style="text-align: right; font-weight: 600; color: var(--text-primary);">
                            @if($p->total_qty > 0)
                                Rp {{ number_format($p->avg_price, 0, ',', '.') }}
                            @else
                                <span style="color: var(--text-secondary);">-</span>
                            @endif
                        </td>
                        <td style="text-align: right; color: var(--text-secondary); font-size: 12px;">
                            Rp {{ number_format($p->purchase_price, 0, ',', '.') }}
                        </td>
                        <td style="text-align: center;">
                            @if($p->transaction_count > 0)
                                <span class="badge badge-primary" style="font-size: 10.5px;">
                                    {{ $p->transaction_count }} Invoice
                                </span>
                            @else
                                <span style="color: var(--text-secondary); font-size: 11px;">Belum Ada</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 36px; color: var(--text-secondary);">
                            <i class="fa-solid fa-box-open" style="font-size: 28px; margin-bottom: 8px; display: block; opacity: 0.4;"></i>
                            Tidak ada data pembelian produk yang sesuai filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($products->hasPages())
        <div style="padding: 16px 20px; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
            <div style="font-size: 13px; color: var(--text-secondary);">
                Menampilkan {{ $products->firstItem() ?? 0 }} - {{ $products->lastItem() ?? 0 }} dari {{ $products->total() }} Produk
            </div>
            <div>
                {{ $products->links() }}
            </div>
        </div>
        @endif
    </div>
    @endif
</div>
@endsection
