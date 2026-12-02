@extends('layouts.app')

@section('title', 'Laporan Monitoring Fulfillment Purchase Order')
@section('page-title', 'Monitoring PO')

@php
    $supplierFilterOptions = collect([['id' => '', 'name' => '-- Semua Supplier --']])->concat(
        $suppliers->map(fn($s) => [
            'id'      => (string) $s->id,
            'name'    => $s->name . ($s->code ? ' (' . $s->code . ')' : ''),
            'subtext' => $s->code,
        ])
    );
@endphp

@section('content')
<div class="animate-in flex flex-col gap-6" x-data="{
    activeRow: null,
    errorMsg: '',
    getValues() {
        const form = this.$refs.filterForm;
        return {
            reportType: form?.querySelector('[name=report_type]')?.value || 'summary',
            supplierId: form?.querySelector('[name=supplier_id]')?.value || '',
            status: form?.querySelector('[name=status]')?.value || '',
            paymentStatus: form?.querySelector('[name=payment_status]')?.value || '',
            billingStatus: form?.querySelector('[name=billing_status]')?.value || '',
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
        const { reportType, supplierId, status, paymentStatus, billingStatus, dateFrom, dateTo } = this.getValues();
        return new URLSearchParams({
            report_type: reportType,
            date_from: dateFrom,
            date_to: dateTo,
            supplier_id: supplierId,
            status: status,
            payment_status: paymentStatus,
            billing_status: billingStatus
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
        window.open('{{ route('purchase.reports.fulfillment.pdf') }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route('purchase.reports.fulfillment.excel') }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>Laporan Monitoring Fulfillment Purchase Order</h1>
            <p>Pantau progres siklus lengkap pengadaan: pesanan (PO) &rarr; penerimaan gudang (LPB) &rarr; retur pembelian &rarr; penagihan (Invoice) &rarr; pelunasan hutang.</p>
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
            <h3>Filter Status Pemenuhan PO</h3>
        </div>
        <div class="card-body">
            @can('purchase.reports.fulfillment.view')
            <form x-ref="filterForm" method="GET" action="{{ route('purchase.reports.fulfillment') }}" @submit="submitView($event)">
                <input type="hidden" name="view" value="1">

                <div class="form-row form-row-3" style="margin-bottom: 14px; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 92px !important; margin-bottom: 0 !important; flex-shrink: 0;">Tipe <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="report_type" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="summary" {{ ($reportType ?? 'summary') === 'summary' ? 'selected' : '' }}>Summary</option>
                                <option value="detail" {{ ($reportType ?? 'summary') === 'detail' ? 'selected' : '' }}>Detail</option>
                            </select>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 92px !important; margin-bottom: 0 !important; flex-shrink: 0;">Supplier</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="supplier_id"
                                :options="$supplierFilterOptions"
                                :value="$supplierId"
                                placeholder="-- Semua Supplier --"
                                search-placeholder="Cari nama atau kode supplier..."
                            />
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 92px !important; margin-bottom: 0 !important; flex-shrink: 0;">Status PO</label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="status" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="">-- Semua Status --</option>
                                <option value="draft" {{ $status === 'draft' ? 'selected' : '' }}>Draft</option>
                                <option value="confirmed" {{ $status === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                <option value="partially_received" {{ $status === 'partially_received' ? 'selected' : '' }}>Sebagian Diterima</option>
                                <option value="done" {{ $status === 'done' ? 'selected' : '' }}>Done / Selesai</option>
                                <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            </select>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 92px !important; margin-bottom: 0 !important; flex-shrink: 0;">Period <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <div style="flex: 1; min-width: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;">
                            <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control" style="height: 40px !important; width: 100% !important;" title="Tanggal Mulai">
                            <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control" style="height: 40px !important; width: 100% !important;" title="Tanggal Akhir">
                        </div>
                    </div>
                </div>

                <div class="form-row form-row-2" style="margin-bottom: 18px; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 92px !important; margin-bottom: 0 !important; flex-shrink: 0;">Status Bayar</label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="payment_status" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="">-- Semua Status Bayar --</option>
                                <option value="no_invoice" {{ $paymentStatus === 'no_invoice' ? 'selected' : '' }}>Belum Ada Invoice</option>
                                <option value="unpaid" {{ $paymentStatus === 'unpaid' ? 'selected' : '' }}>Belum Dibayar</option>
                                <option value="partial" {{ $paymentStatus === 'partial' ? 'selected' : '' }}>Sebagian</option>
                                <option value="paid" {{ $paymentStatus === 'paid' ? 'selected' : '' }}>Lunas</option>
                            </select>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 92px !important; margin-bottom: 0 !important; flex-shrink: 0;">Penagihan</label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="billing_status" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="">-- Semua Status Penagihan --</option>
                                <option value="unbilled" {{ $billingStatus === 'unbilled' ? 'selected' : '' }}>Ada LPB Belum Di-Invoice</option>
                                <option value="partial_billed" {{ $billingStatus === 'partial_billed' ? 'selected' : '' }}>Sebagian LPB Di-Invoice</option>
                                <option value="fully_billed" {{ $billingStatus === 'fully_billed' ? 'selected' : '' }}>Semua LPB Sudah Di-Invoice</option>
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
                    <a href="{{ route('purchase.reports.fulfillment') }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
                        <i class="fa-solid fa-rotate-left"></i> Clear
                    </a>
                </div>
            </form>
            @endcan
        </div>
    </div>

    @if($hasViewed)
    {{-- Executive Summary KPI Cards --}}
    <div class="grid grid-4" style="gap: 16px;">
        <div class="card" style="border-left: 4px solid var(--primary); padding: 16px 20px;">
            <div style="font-size: 11.5px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px;">Total Purchase Order</div>
            <div style="font-size: 24px; font-weight: 700; color: var(--text-primary); margin-top: 4px;">
                {{ number_format($totalOrdersCount) }} <span style="font-size: 13px; font-weight: 400; color: var(--text-secondary);">PO</span>
            </div>
            <div style="font-size: 12px; color: var(--primary); margin-top: 4px; font-weight: 600;">
                Rp {{ number_format($totalOrdersAmount, 0, ',', '.') }}
            </div>
        </div>

        <div class="card" style="border-left: 4px solid #0284c7; padding: 16px 20px;">
            <div style="font-size: 11.5px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px;">Total Ter-Invoice (Bersih)</div>
            <div style="font-size: 24px; font-weight: 700; color: #0369a1; margin-top: 4px;">
                Rp {{ number_format($totalInvoicedAmount, 0, ',', '.') }}
            </div>
            <div style="font-size: 12px; color: var(--text-secondary); margin-top: 4px;">
                {{ $totalOrdersAmount > 0 ? round(($totalInvoicedAmount / $totalOrdersAmount) * 100, 1) : 0 }}% setelah penyesuaian retur
            </div>
        </div>

        <div class="card" style="border-left: 4px solid #10b981; padding: 16px 20px;">
            <div style="font-size: 11.5px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px;">Hutang Terbayar</div>
            <div style="font-size: 24px; font-weight: 700; color: #059669; margin-top: 4px;">
                Rp {{ number_format($totalPaidAmount, 0, ',', '.') }}
            </div>
            <div style="font-size: 12px; color: #059669; margin-top: 4px; font-weight: 500;">
                Kas Keluar Dibayarkan
            </div>
        </div>

        <div class="card" style="border-left: 4px solid #ef4444; padding: 16px 20px;">
            <div style="font-size: 11.5px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px;">Sisa Hutang (Outstanding)</div>
            <div style="font-size: 24px; font-weight: 700; color: #dc2626; margin-top: 4px;">
                Rp {{ number_format($totalOutstandingAmount, 0, ',', '.') }}
            </div>
            <div style="font-size: 12px; color: #dc2626; margin-top: 4px; font-weight: 500;">
                Belum Dibayarkan ke Supplier
            </div>
        </div>
    </div>

    {{-- Tabel Monitoring Fulfillment --}}
    @if(($reportType ?? 'summary') === 'summary')
    <div class="card" style="padding: 0; overflow: hidden;">
        <div class="table-responsive">
            <table class="erp-table" style="margin: 0; width: 100%; min-width: 1100px;">
                <thead>
                    <tr>
                        <th style="width: 32px; text-align: center;"></th>
                        <th>No. PO & Tanggal</th>
                        <th>Supplier</th>
                        <th style="text-align: center;">Status PO</th>
                        <th style="text-align: right;">Nilai Pesanan</th>
                        <th style="text-align: center;">Penerimaan (LPB)</th>
                        <th style="text-align: center;">Penagihan (Invoice)</th>
                        <th style="text-align: right;">Total Tagihan</th>
                        <th style="text-align: right;">Sudah Dibayar</th>
                        <th style="text-align: right;">Sisa Hutang</th>
                        <th style="text-align: center;">Status Bayar</th>
                        <th style="text-align: center; width: 80px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                    @php
                        $qtyOrdered = (int) $order->qty_ordered_sum;
                        $netReceived = (int) $order->net_qty_received;
                        $netInvoiced = (int) $order->net_qty_invoiced;
                        $qtyReturned = (int) $order->qty_returned_sum;
                        $qtyReversed = (int) $order->qty_reversed_sum;
                        $totalInvGross = (float) $order->total_invoice_sum;
                        $totalInvEffective = (float) $order->effective_total_invoice;
                        $totalReversed = (float) $order->total_reversed_amount_sum;
                        $totalPaid = (float) $order->total_paid_sum;
                        $remaining = (float) $order->remaining_balance;
                        $hasUnbilledLPB = $netReceived > $netInvoiced;
                    @endphp
                    <tr style="cursor: pointer; transition: background-color 0.15s;" 
                        :style="activeRow === {{ $order->id }} ? 'background-color: #f8fafc;' : ''"
                        @click="activeRow = activeRow === {{ $order->id }} ? null : {{ $order->id }}">
                        {{-- Chevron expand indicator --}}
                        <td style="text-align: center; color: var(--text-secondary); font-size: 11px;">
                            <i class="fa-solid fa-chevron-right transition-transform" 
                               :class="activeRow === {{ $order->id }} ? 'rotate-90 text-primary' : ''"></i>
                        </td>

                        {{-- No PO & Tanggal --}}
                        <td>
                            <div style="font-family: monospace; font-weight: 700; color: var(--primary);">
                                {{ $order->po_number }}
                            </div>
                            <div style="font-size: 11.5px; color: var(--text-secondary);">
                                {{ $order->order_date ? $order->order_date->format('d/m/Y') : '-' }}
                            </div>
                        </td>

                        {{-- Supplier --}}
                        <td>
                            <div style="font-weight: 600; color: var(--text-primary);">
                                {{ $order->supplier->name ?? '-' }}
                            </div>
                        </td>

                        {{-- Status PO --}}
                        <td style="text-align: center;">
                            <x-status-badge :status="$order->status" />
                        </td>

                        {{-- Nilai Pesanan --}}
                        <td style="text-align: right; font-weight: 600;">
                            Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                        </td>

                        {{-- Penerimaan (LPB) X/Y (Net setelah retur) --}}
                        <td style="text-align: center;">
                            <div style="display: inline-flex; align-items: center; gap: 6px;">
                                <span style="font-weight: 700; font-size: 13px; font-family: monospace;">
                                    {{ number_format($netReceived) }} / {{ number_format($qtyOrdered) }}
                                </span>
                                @if($netReceived >= $qtyOrdered && $qtyOrdered > 0)
                                    <i class="fa-solid fa-circle-check" style="color: #10b981; font-size: 13px;" title="Diterima Penuh (100%)"></i>
                                @elseif($netReceived > 0)
                                    <span style="font-size: 10px; font-weight: 700; background: #fef3c7; color: #b45309; padding: 2px 6px; border-radius: 9999px;" title="Diterima Sebagian">
                                        {{ $order->receipt_progress_percent }}%
                                    </span>
                                @else
                                    <span style="font-size: 10px; font-weight: 600; background: #f1f5f9; color: #64748b; padding: 2px 6px; border-radius: 9999px;">
                                        Belum LPB
                                    </span>
                                @endif
                            </div>
                            @if($qtyReturned > 0)
                            <div style="font-size: 10px; font-weight: 600; color: #b91c1c; margin-top: 2px;">
                                <i class="fa-solid fa-rotate-left"></i> Retur: {{ number_format($qtyReturned) }} item
                            </div>
                            @endif
                        </td>

                        {{-- Penagihan (Invoice) X/Y (Net setelah reversed retur) --}}
                        <td style="text-align: center;">
                            @if($netReceived > 0)
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <span style="font-weight: 700; font-size: 13px; font-family: monospace;">
                                        {{ number_format($netInvoiced) }} / {{ number_format($netReceived) }}
                                    </span>
                                    @if($netInvoiced >= $netReceived)
                                        <i class="fa-solid fa-circle-check" style="color: #10b981; font-size: 13px;" title="Semua LPB Sudah Ditagih (100%)"></i>
                                    @else
                                        <span style="font-size: 10px; font-weight: 700; background: #fee2e2; color: #b91c1c; padding: 2px 6px; border-radius: 9999px;" title="Ada LPB Belum Dibuatkan Invoice">
                                            Kurang {{ $netReceived - $netInvoiced }} unit
                                        </span>
                                    @endif
                                </div>
                                @if($qtyReversed > 0)
                                <div style="font-size: 10px; font-weight: 600; color: #b91c1c; margin-top: 2px;">
                                    <i class="fa-solid fa-rotate-left"></i> Batal Retur: {{ number_format($qtyReversed) }} item
                                </div>
                                @endif
                            @elseif($order->qty_received_sum > 0 && $netReceived == 0)
                                <span style="font-size: 10px; font-weight: 600; background: #fee2e2; color: #b91c1c; padding: 2px 6px; border-radius: 9999px;">
                                    Diretur Penuh
                                </span>
                            @else
                                <span style="color: var(--text-secondary); font-size: 12px;">-</span>
                            @endif
                        </td>

                        {{-- Total Tagihan (Net setelah penyesuaian retur) --}}
                        <td style="text-align: right; font-weight: 600;">
                            @if($totalInvGross > 0)
                                Rp {{ number_format($totalInvEffective, 0, ',', '.') }}
                                @if($totalReversed > 0)
                                <div style="font-size: 10px; color: #b91c1c; font-weight: 500; margin-top: 2px;">
                                    (Retur: -Rp {{ number_format($totalReversed, 0, ',', '.') }})
                                </div>
                                @endif
                            @else
                                <span style="color: var(--text-secondary);">-</span>
                            @endif
                        </td>

                        {{-- Sudah Dibayar --}}
                        <td style="text-align: right; font-weight: 600; color: {{ $totalPaid > 0 ? '#059669' : 'var(--text-secondary)' }};">
                            @if($totalPaid > 0)
                                Rp {{ number_format($totalPaid, 0, ',', '.') }}
                            @else
                                <span style="color: var(--text-secondary);">-</span>
                            @endif
                        </td>

                        {{-- Sisa Hutang --}}
                        <td style="text-align: right; font-weight: 700; color: {{ $remaining > 0 ? '#dc2626' : 'var(--text-secondary)' }};">
                            @if($totalInvGross > 0)
                                Rp {{ number_format($remaining, 0, ',', '.') }}
                            @else
                                <span style="color: var(--text-secondary);">-</span>
                            @endif
                        </td>

                        {{-- Status Bayar --}}
                        <td style="text-align: center;">
                            <span class="badge badge-{{ $order->payment_status_badge }}">
                                {{ $order->payment_status_label }}
                            </span>
                        </td>

                        {{-- Aksi --}}
                        <td style="text-align: center;" @click.stop>
                            @can('purchase.orders.view')
                            <a href="{{ route('purchase.orders.show', $order) }}" class="btn btn-secondary btn-sm" title="Lihat Detail Purchase Order">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            </a>
                            @endcan
                        </td>
                    </tr>

                    {{-- EXPANDED ACCORDION ROW: Breakdown Dokumen LPB, Retur, & Invoice --}}
                    <tr x-show="activeRow === {{ $order->id }}" x-cloak style="background-color: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                        <td colspan="12" style="padding: 16px 24px;">
                            <div style="display: grid; grid-template-columns: 1.1fr 0.9fr 1.2fr; gap: 16px;">
                                {{-- Sub-tabel 1: LPB Terkait --}}
                                <div style="background: #ffffff; border: 1px solid var(--border); border-radius: 8px; padding: 14px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                        <div style="font-size: 12.5px; font-weight: 700; color: var(--text-primary);">
                                            <i class="fa-solid fa-boxes-stacked" style="color: var(--primary); margin-right: 6px;"></i>
                                            Daftar LPB ({{ $order->goodsReceipts->count() }})
                                        </div>
                                        @if(in_array($order->status, [\App\Enums\PurchaseOrderStatus::Confirmed, \App\Enums\PurchaseOrderStatus::PartiallyReceived]) && $netReceived < $qtyOrdered)
                                        @can('purchase.goods-receipts.create')
                                        <a href="{{ route('purchase.goods-receipts.create', ['po_id' => $order->id]) }}" class="btn btn-primary btn-sm" style="font-size: 11px; padding: 2px 8px;">
                                            + Buat LPB
                                        </a>
                                        @endcan
                                        @endif
                                    </div>
                                    @if($order->goodsReceipts->isNotEmpty())
                                    <table class="erp-table" style="font-size: 12px; margin: 0;">
                                        <thead>
                                            <tr>
                                                <th>No. LPB</th>
                                                <th>Tanggal</th>
                                                <th style="text-align: center;">Item</th>
                                                <th style="text-align: center;">Status Invoice</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($order->goodsReceipts as $grn)
                                            <tr>
                                                <td>
                                                    @can('purchase.goods-receipts.view')
                                                    <a href="{{ route('purchase.goods-receipts.show', $grn) }}" style="font-family: monospace; font-weight: 600; color: var(--primary); text-decoration: none;">
                                                        {{ $grn->receipt_number }}
                                                    </a>
                                                    @endcan
                                                </td>
                                                <td>{{ $grn->received_date ? $grn->received_date->format('d/m/Y') : '-' }}</td>
                                                <td style="text-align: center;">{{ $grn->items->count() }} item</td>
                                                <td style="text-align: center;">
                                                    @if($grn->is_invoiced)
                                                        <span class="badge badge-done" style="font-size: 10px;">
                                                            <i class="fa-solid fa-check"></i> Sudah Di-Invoice
                                                        </span>
                                                    @else
                                                        @can('purchase.invoices.create')
                                                        <a href="{{ route('purchase.invoices.create', ['po_id' => $order->id, 'goods_receipt_id' => $grn->id]) }}" 
                                                           class="badge badge-warning" style="font-size: 10px; text-decoration: none;" title="Klik untuk terbitkan invoice">
                                                            <i class="fa-solid fa-clock"></i> Belum Di-Invoice &rarr;
                                                        </a>
                                                        @endcan
                                                    @endif
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    @else
                                    <div style="text-align: center; padding: 16px; color: var(--text-secondary); font-size: 12px;">
                                        Belum ada LPB.
                                    </div>
                                    @endif
                                </div>

                                {{-- Sub-tabel 2: Retur Pembelian Terkait --}}
                                <div style="background: #ffffff; border: 1px solid var(--border); border-radius: 8px; padding: 14px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                        <div style="font-size: 12.5px; font-weight: 700; color: var(--text-primary);">
                                            <i class="fa-solid fa-rotate-left" style="color: #dc2626; margin-right: 6px;"></i>
                                            Retur Pembelian ({{ $order->returns->count() }})
                                        </div>
                                    </div>
                                    @if($order->returns->isNotEmpty())
                                    <table class="erp-table" style="font-size: 12px; margin: 0;">
                                        <thead>
                                            <tr>
                                                <th>No. Retur</th>
                                                <th>Ref. LPB</th>
                                                <th style="text-align: center;">Qty</th>
                                                <th style="text-align: center;">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($order->returns as $ret)
                                            <tr>
                                                <td>
                                                    @can('purchase.returns.view')
                                                    <a href="{{ route('purchase.returns.show', $ret) }}" style="font-family: monospace; font-weight: 600; color: #dc2626; text-decoration: none;">
                                                        {{ $ret->return_number }}
                                                    </a>
                                                    @endcan
                                                </td>
                                                <td>
                                                    <span style="font-family: monospace; font-size: 11px; color: var(--text-secondary);">
                                                        {{ $ret->goodsReceipt->receipt_number ?? '-' }}
                                                    </span>
                                                </td>
                                                <td style="text-align: center; font-weight: 600;">
                                                    {{ $ret->items->sum('qty') }} item
                                                </td>
                                                <td style="text-align: center;">
                                                    <span class="badge {{ $ret->status_badge }}" style="font-size: 10px;">
                                                        {{ $ret->status_label }}
                                                    </span>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    @else
                                    <div style="text-align: center; padding: 16px; color: var(--text-secondary); font-size: 12px;">
                                        Tidak ada retur untuk PO ini.
                                    </div>
                                    @endif
                                </div>

                                {{-- Sub-tabel 3: Invoice Pembelian Terkait --}}
                                <div style="background: #ffffff; border: 1px solid var(--border); border-radius: 8px; padding: 14px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                        <div style="font-size: 12.5px; font-weight: 700; color: var(--text-primary);">
                                            <i class="fa-solid fa-file-invoice-dollar" style="color: #0284c7; margin-right: 6px;"></i>
                                            Daftar Invoice ({{ $order->invoices->count() }})
                                        </div>
                                        @if($hasUnbilledLPB)
                                        @can('purchase.invoices.create')
                                        <a href="{{ route('purchase.invoices.create', ['po_id' => $order->id]) }}" class="btn btn-primary btn-sm" style="font-size: 11px; padding: 2px 8px;">
                                            + Terbitkan Invoice
                                        </a>
                                        @endcan
                                        @endif
                                    </div>
                                    @if($order->invoices->isNotEmpty())
                                    <table class="erp-table" style="font-size: 12px; margin: 0;">
                                        <thead>
                                            <tr>
                                                <th>No. Invoice</th>
                                                <th>Ref. LPB</th>
                                                <th style="text-align: right;">Tagihan Bersih</th>
                                                <th style="text-align: right;">Sisa</th>
                                                <th style="text-align: center;">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($order->invoices as $inv)
                                            <tr>
                                                <td>
                                                    @can('purchase.invoices.view')
                                                    <a href="{{ route('purchase.invoices.show', $inv) }}" style="font-family: monospace; font-weight: 600; color: var(--primary); text-decoration: none;">
                                                        {{ $inv->invoice_number }}
                                                    </a>
                                                    @endcan
                                                </td>
                                                <td>
                                                    @if($inv->goodsReceipt)
                                                        <span style="font-family: monospace; font-size: 11px; color: var(--text-secondary);">
                                                            {{ $inv->goodsReceipt->receipt_number }}
                                                        </span>
                                                    @else
                                                        <span style="color: var(--text-secondary);">-</span>
                                                    @endif
                                                </td>
                                                <td style="text-align: right; font-weight: 600;">
                                                    Rp {{ number_format($inv->effective_total_amount, 0, ',', '.') }}
                                                    @if($inv->total_reversed_amount > 0)
                                                    <div style="font-size: 9.5px; color: #b91c1c; font-weight: normal;">
                                                        (Retur: -{{ number_format($inv->total_reversed_amount, 0, ',', '.') }})
                                                    </div>
                                                    @endif
                                                </td>
                                                <td style="text-align: right; font-weight: 600; color: {{ $inv->outstanding_amount > 0 ? '#dc2626' : 'var(--text-secondary)' }};">
                                                    Rp {{ number_format($inv->outstanding_amount, 0, ',', '.') }}
                                                </td>
                                                <td style="text-align: center;">
                                                    <span class="badge {{ $inv->status_badge }}" style="font-size: 10px;">
                                                        {{ $inv->status_label }}
                                                    </span>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    @else
                                    <div style="text-align: center; padding: 16px; color: var(--text-secondary); font-size: 12px;">
                                        Belum ada Invoice Pembelian.
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="12" style="text-align: center; padding: 36px; color: var(--text-secondary);">
                            <i class="fa-solid fa-folder-open" style="font-size: 28px; margin-bottom: 8px; display: block; opacity: 0.4;"></i>
                            Tidak ada data Purchase Order yang sesuai dengan filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($orders->hasPages())
        <div style="padding: 16px 20px; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
            <div style="font-size: 13px; color: var(--text-secondary);">
                Menampilkan {{ $orders->firstItem() ?? 0 }} - {{ $orders->lastItem() ?? 0 }} dari {{ $orders->total() }} Purchase Order
            </div>
            <div>
                {{ $orders->links() }}
            </div>
        </div>
        @endif
    </div>
    @else
    <div class="card" style="padding: 0; overflow: hidden;">
        <div class="card-header">
            <h3>Report PO Status — DETAIL</h3>
        </div>
        <div class="table-responsive">
            <table class="erp-table" style="margin: 0; width: 100%; font-size: 12.5px; white-space: nowrap;">
                <thead>
                    <tr>
                        <th style="text-align:center;">No</th>
                        <th>No. PO</th>
                        <th style="text-align:center;">Tgl PO</th>
                        <th>Supplier</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th style="text-align:right;">Qty Order</th>
                        <th style="text-align:right;">Qty Terima (PB)</th>
                        <th style="text-align:right;">Sisa Terima</th>
                        <th style="text-align:right;">Qty Retur</th>
                        <th style="text-align:right;">Qty Invoice</th>
                        <th style="text-align:right;">Harga Satuan</th>
                        <th style="text-align:right;">Subtotal</th>
                        <th style="text-align:center;">Status PO</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($detailRows as $idx => $d)
                    <tr>
                        <td style="text-align:center;">{{ $idx + 1 }}</td>
                        <td class="mono">{{ $d->po_number }}</td>
                        <td style="text-align:center;">{{ $d->order_date?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $d->supplier_name }}</td>
                        <td class="mono">{{ $d->item_code }}</td>
                        <td style="white-space:normal; min-width:180px;">{{ $d->item_name }}</td>
                        <td style="text-align:right;">{{ number_format($d->qty_ordered, 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($d->qty_received, 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($d->qty_remaining, 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($d->qty_returned, 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($d->qty_invoiced, 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($d->unit_price, 0, ',', '.') }}</td>
                        <td style="text-align:right; font-weight:600;">{{ number_format($d->subtotal, 0, ',', '.') }}</td>
                        <td style="text-align:center;"><span class="badge badge-info">{{ $d->status_label }}</span></td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="14" style="text-align:center; padding:32px; color:var(--text-muted);">
                            Tidak ada data item Purchase Order yang sesuai dengan filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($detailRows->isNotEmpty())
                <tfoot>
                    <tr style="font-weight:700; background:#f8fafc;">
                        <td colspan="6" style="text-align:right;">TOTAL</td>
                        <td style="text-align:right;">{{ number_format($detailRows->sum('qty_ordered'), 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($detailRows->sum('qty_received'), 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($detailRows->sum('qty_remaining'), 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($detailRows->sum('qty_returned'), 0, ',', '.') }}</td>
                        <td style="text-align:right;">{{ number_format($detailRows->sum('qty_invoiced'), 0, ',', '.') }}</td>
                        <td></td>
                        <td style="text-align:right;">{{ number_format($detailRows->sum('subtotal'), 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
    @endif
    @endif
</div>
@endsection
