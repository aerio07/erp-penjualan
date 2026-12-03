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
<div class="animate-in flex flex-col gap-6" x-data="salesDocumentReport()">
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
                        <div style="flex: 1; min-width: 0; position: relative;">
                            <input type="text" name="q" x-model="docInputValue" readonly @click="openDocModal()" class="form-control" style="height: 40px !important; width: 100% !important; cursor: pointer; background: #ffffff; padding-right: 34px;" placeholder="Klik untuk pilih {{ $searchLabel ?? 'No. Dokumen' }}...">
                            <button type="button" x-show="docInputValue" x-cloak @click.stop="clearDocInput()" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #64748b; cursor: pointer; padding: 2px 4px;" title="Kosongkan">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                            <span x-show="!docInputValue" @click="openDocModal()" style="position: absolute; right: 11px; top: 50%; transform: translateY(-50%); color: #94a3b8; cursor: pointer; pointer-events: none;">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </span>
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

    {{-- Modal Pop-up Tabel Pilih Nomor Dokumen --}}
    <div x-show="showDocModal" x-cloak
         style="position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; background: rgba(15, 23, 42, 0.55); padding: 16px;"
         @keydown.escape.window="showDocModal = false">
        <div @click.away="showDocModal = false"
             style="background: #ffffff; border-radius: 12px; width: 100%; max-width: 780px; max-height: 82vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);">
            <div style="padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #0f172a;">Pilih {{ $searchLabel ?? 'No. Dokumen' }}</h3>
                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">Daftar dokumen otomatis mengikuti filter Periode, Customer/Gudang, dan Status yang dipilih.</div>
                </div>
                <button type="button" @click="showDocModal = false" style="background: none; border: none; font-size: 18px; color: #64748b; cursor: pointer;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div style="padding: 12px 20px; border-bottom: 1px solid #f1f5f9; background: #f8fafc; display: flex; gap: 10px; align-items: center;">
                <input type="text" x-model="docSearch" class="form-control" style="flex: 1;" placeholder="Cari nomor dokumen, tanggal, customer, atau status...">
                <button type="button" @click="toggleAllDocs()" class="btn btn-secondary btn-sm" style="white-space: nowrap; height: 38px;">
                    <i class="fa-solid fa-check-double"></i>
                    <span x-text="isAllDocsSelected ? 'Batal Pilih Semua' : 'Pilih Semua'"></span>
                </button>
            </div>
            <div style="overflow-y: auto; flex: 1;">
                <template x-if="docLoading">
                    <div style="padding: 36px; text-align: center; color: #64748b;">
                        <i class="fa-solid fa-spinner fa-spin" style="font-size: 20px; margin-bottom: 8px;"></i>
                        <div>Memuat daftar dokumen...</div>
                    </div>
                </template>
                <template x-if="!docLoading && docError">
                    <div style="padding: 28px; text-align: center; color: #b91c1c;" x-text="docError"></div>
                </template>
                <template x-if="!docLoading && !docError">
                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 11px; text-transform: uppercase;">
                                <th style="padding: 10px 14px; width: 44px; text-align: center;">
                                    <input type="checkbox" :checked="isAllDocsSelected" @change="toggleAllDocs()" style="cursor: pointer;">
                                </th>
                                <th style="padding: 10px 14px; text-align: left;">{{ $searchLabel ?? 'No. Dokumen' }}</th>
                                <th style="padding: 10px 14px; text-align: center; width: 110px;">Tanggal</th>
                                <th style="padding: 10px 14px; text-align: left;">Customer / Gudang</th>
                                <th style="padding: 10px 14px; text-align: center; width: 140px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="d in filteredDocs" :key="d.number">
                                <tr @click="toggleDoc(d.number)" style="border-bottom: 1px solid #f1f5f9; cursor: pointer;" :style="selectedDocs.includes(d.number) ? 'background:#eff6ff;' : ''">
                                    <td style="padding: 10px 14px; text-align: center;">
                                        <input type="checkbox" :checked="selectedDocs.includes(d.number)" @click.stop="toggleDoc(d.number)" style="cursor: pointer;">
                                    </td>
                                    <td style="padding: 10px 14px; font-weight: 700; color: #1d4ed8; font-family: monospace;" x-text="d.number"></td>
                                    <td style="padding: 10px 14px; text-align: center; color: #475569;" x-text="d.date"></td>
                                    <td style="padding: 10px 14px; color: #0f172a;" x-text="d.party"></td>
                                    <td style="padding: 10px 14px; text-align: center;">
                                        <span class="badge badge-pending" x-text="d.status"></span>
                                    </td>
                                </tr>
                            </template>
                            <template x-if="filteredDocs.length === 0">
                                <tr>
                                    <td colspan="5" style="padding: 32px; text-align: center; color: #64748b;">
                                        Tidak ada dokumen yang sesuai filter saat ini.
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </template>
            </div>
            <div style="padding: 14px 20px; border-top: 1px solid #e2e8f0; background: #f8fafc; display: flex; justify-content: space-between; align-items: center;">
                <span style="font-size: 12.5px; color: #64748b;">
                    <strong x-text="selectedDocs.length"></strong> dokumen dipilih
                </span>
                <div style="display: flex; gap: 8px;">
                    <button type="button" @click="showDocModal = false" class="btn btn-secondary">Batal</button>
                    <button type="button" @click="confirmDocSelection()" class="btn btn-primary">
                        <i class="fa-solid fa-check"></i> Terapkan Pilihan
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function salesDocumentReport() {
    return {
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
            window.open('{{ route($pdfRoute, [], false) }}?' + this.queryParams, '_blank');
        },
        exportExcel() {
            if (!this.validateInputs()) return;
            window.location.href = '{{ route($excelRoute, [], false) }}?' + this.queryParams;
        },
        showDocModal: false,
        docLoading: false,
        docError: '',
        docList: [],
        docSearch: '',
        selectedDocs: [],
        docInputValue: @json($search ?? ''),
        get filteredDocs() {
            const kw = (this.docSearch || '').trim().toLowerCase();
            if (!kw) return this.docList;
            return this.docList.filter(d =>
                (d.number || '').toLowerCase().includes(kw) ||
                (d.date || '').toLowerCase().includes(kw) ||
                (d.party || '').toLowerCase().includes(kw) ||
                (d.status || '').toLowerCase().includes(kw)
            );
        },
        get isAllDocsSelected() {
            return this.filteredDocs.length > 0 && this.filteredDocs.every(d => this.selectedDocs.includes(d.number));
        },
        toggleAllDocs() {
            if (this.isAllDocsSelected) {
                const rm = new Set(this.filteredDocs.map(d => d.number));
                this.selectedDocs = this.selectedDocs.filter(n => !rm.has(n));
            } else {
                this.filteredDocs.forEach(d => {
                    if (!this.selectedDocs.includes(d.number)) this.selectedDocs.push(d.number);
                });
            }
        },
        toggleDoc(num) {
            const idx = this.selectedDocs.indexOf(num);
            if (idx === -1) this.selectedDocs.push(num);
            else this.selectedDocs.splice(idx, 1);
        },
        async openDocModal() {
            const { dateFrom, dateTo, customerId, warehouseId, status, q } = this.getValues();
            this.selectedDocs = (q || '').split(',').map(s => s.trim()).filter(Boolean);
            this.docSearch = '';
            this.docError = '';
            this.docLoading = true;
            this.showDocModal = true;
            try {
                const qs = new URLSearchParams({
                    doc_key: '{{ $docKey }}',
                    date_from: dateFrom,
                    date_to: dateTo,
                    customer_id: customerId,
                    warehouse_id: warehouseId,
                    status: status,
                }).toString();
                const res = await fetch('{{ route('sales.reports.lookup-documents', [], false) }}?' + qs, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) throw new Error('Gagal memuat daftar dokumen.');
                const json = await res.json();
                this.docList = json.documents || [];
            } catch (err) {
                this.docError = err.message || 'Terjadi kesalahan saat mengambil data.';
                this.docList = [];
            } finally {
                this.docLoading = false;
            }
        },
        confirmDocSelection() {
            this.docInputValue = this.selectedDocs.join(', ');
            this.showDocModal = false;
        },
        clearDocInput() {
            this.docInputValue = '';
            this.selectedDocs = [];
        }
    };
}
</script>
@endsection
