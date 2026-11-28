@extends('layouts.app')

@section('title', 'Laporan Monitoring Fulfillment Sales Order')
@section('page-title', 'Monitoring SO')

@php
    $customerFilterOptions = collect([['id' => '', 'name' => '-- Semua Customer --']])->concat(
        $customers->map(fn($c) => [
            'id'      => (string) $c->id,
            'name'    => $c->name . ($c->code ? ' (' . $c->code . ')' : ''),
            'subtext' => $c->code,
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
            customerId: form?.querySelector('[name=customer_id]')?.value || '',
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
        const { customerId, status, paymentStatus, billingStatus, dateFrom, dateTo } = this.getValues();
        return new URLSearchParams({
            date_from: dateFrom,
            date_to: dateTo,
            customer_id: customerId,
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
        window.open('{{ route('sales.reports.fulfillment.pdf') }}?' + this.queryParams, '_blank');
    },
    exportExcel() {
        if (!this.validateInputs()) return;
        window.location.href = '{{ route('sales.reports.fulfillment.excel') }}?' + this.queryParams;
    }
}">
    <div class="page-header flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1>Laporan Monitoring Fulfillment Sales Order</h1>
            <p>Pantau progres siklus lengkap: pesanan (SO) &rarr; pengiriman (Surat Jalan) &rarr; retur penjualan &rarr; penagihan (Invoice) &rarr; pembayaran piutang.</p>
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
            <h3>Filter Status Pemenuhan SO</h3>
        </div>
        <div class="card-body">
            @can('sales.reports.fulfillment.view')
            <form x-ref="filterForm" method="GET" action="{{ route('sales.reports.fulfillment') }}" @submit="submitView($event)">
                <input type="hidden" name="view" value="1">

                <div class="form-row form-row-3" style="margin-bottom: 14px; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 92px !important; margin-bottom: 0 !important; flex-shrink: 0;">Customer</label>
                        <div style="flex: 1; min-width: 0;">
                            <x-searchable-select
                                name="customer_id"
                                :options="$customerFilterOptions"
                                :value="$customerId"
                                placeholder="-- Semua Customer --"
                                search-placeholder="Cari nama atau kode customer..."
                            />
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <label class="form-label" style="width: 92px !important; margin-bottom: 0 !important; flex-shrink: 0;">Status SO</label>
                        <div style="flex: 1; min-width: 0;">
                            <select name="status" class="form-control" style="height: 40px !important; width: 100% !important;">
                                <option value="">-- Semua Status --</option>
                                <option value="confirmed" {{ $status === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                <option value="partially_delivered" {{ $status === 'partially_delivered' ? 'selected' : '' }}>Sebagian Dikirim</option>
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
                                <option value="unbilled" {{ $billingStatus === 'unbilled' ? 'selected' : '' }}>Ada SJ Belum Di-Invoice</option>
                                <option value="partial_billed" {{ $billingStatus === 'partial_billed' ? 'selected' : '' }}>Sebagian SJ Di-Invoice</option>
                                <option value="fully_billed" {{ $billingStatus === 'fully_billed' ? 'selected' : '' }}>Semua SJ Sudah Di-Invoice</option>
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
                    <a href="{{ route('sales.reports.fulfillment') }}" class="btn btn-secondary" style="height:40px; padding:0 18px; font-weight:600; display:inline-flex; align-items:center;">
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
            <div style="font-size: 11.5px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px;">Total Sales Order</div>
            <div style="font-size: 24px; font-weight: 700; color: var(--text-primary); margin-top: 4px;">
                {{ number_format($totalOrdersCount) }} <span style="font-size: 13px; font-weight: 400; color: var(--text-secondary);">Pesanan</span>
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
            <div style="font-size: 11.5px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px;">Piutang Terbayar</div>
            <div style="font-size: 24px; font-weight: 700; color: #059669; margin-top: 4px;">
                Rp {{ number_format($totalPaidAmount, 0, ',', '.') }}
            </div>
            <div style="font-size: 12px; color: #059669; margin-top: 4px; font-weight: 500;">
                Kas Masuk Diterima
            </div>
        </div>

        <div class="card" style="border-left: 4px solid #ef4444; padding: 16px 20px;">
            <div style="font-size: 11.5px; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px;">Sisa Piutang (Outstanding)</div>
            <div style="font-size: 24px; font-weight: 700; color: #dc2626; margin-top: 4px;">
                Rp {{ number_format($totalOutstandingAmount, 0, ',', '.') }}
            </div>
            <div style="font-size: 12px; color: #dc2626; margin-top: 4px; font-weight: 500;">
                Belum Tertagih / Belum Lunas
            </div>
        </div>
    </div>

    {{-- Tabel Monitoring Fulfillment --}}
    <div class="card" style="padding: 0; overflow: hidden;">
        <div class="table-responsive">
            <table class="erp-table" style="margin: 0; width: 100%; min-width: 1100px;">
                <thead>
                    <tr>
                        <th style="width: 32px; text-align: center;"></th>
                        <th>No. SO & Tanggal</th>
                        <th>Customer</th>
                        <th style="text-align: center;">Status SO</th>
                        <th style="text-align: right;">Nilai Pesanan</th>
                        <th style="text-align: center;">Pengiriman (SJ)</th>
                        <th style="text-align: center;">Penagihan (Invoice)</th>
                        <th style="text-align: right;">Total Tagihan</th>
                        <th style="text-align: right;">Sudah Dibayar</th>
                        <th style="text-align: right;">Sisa Piutang</th>
                        <th style="text-align: center;">Status Bayar</th>
                        <th style="text-align: center; width: 80px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                    @php
                        $qtyOrdered = (int) $order->qty_ordered_sum;
                        $netDelivered = (int) $order->net_qty_delivered;
                        $netInvoiced = (int) $order->net_qty_invoiced;
                        $qtyReturned = (int) $order->qty_returned_sum;
                        $qtyReversed = (int) $order->qty_reversed_sum;
                        $totalInvGross = (float) $order->total_invoice_sum;
                        $totalInvEffective = (float) $order->effective_total_invoice;
                        $totalReversed = (float) $order->total_reversed_amount_sum;
                        $totalPaid = (float) $order->total_paid_sum;
                        $remaining = (float) $order->remaining_balance;
                        $hasUnbilledSJ = $netDelivered > $netInvoiced;
                    @endphp
                    <tr style="cursor: pointer; transition: background-color 0.15s;" 
                        :style="activeRow === {{ $order->id }} ? 'background-color: #f8fafc;' : ''"
                        @click="activeRow = activeRow === {{ $order->id }} ? null : {{ $order->id }}">
                        {{-- Chevron expand indicator --}}
                        <td style="text-align: center; color: var(--text-secondary); font-size: 11px;">
                            <i class="fa-solid fa-chevron-right transition-transform" 
                               :class="activeRow === {{ $order->id }} ? 'rotate-90 text-primary' : ''"></i>
                        </td>

                        {{-- No SO & Tanggal --}}
                        <td>
                            <div style="font-family: monospace; font-weight: 700; color: var(--primary);">
                                {{ $order->so_number }}
                            </div>
                            <div style="font-size: 11.5px; color: var(--text-secondary);">
                                {{ $order->order_date ? $order->order_date->format('d/m/Y') : '-' }}
                            </div>
                        </td>

                        {{-- Customer --}}
                        <td>
                            <div style="font-weight: 600; color: var(--text-primary);">
                                {{ $order->customer->name ?? '-' }}
                            </div>
                            @if($order->customer?->isPkp())
                            <span style="display: inline-block; font-size: 10px; font-weight: 700; background: #e0f2fe; color: #0369a1; padding: 1px 6px; border-radius: 4px;">PKP</span>
                            @endif
                        </td>

                        {{-- Status SO --}}
                        <td style="text-align: center;">
                            <x-status-badge :status="$order->status" />
                        </td>

                        {{-- Nilai Pesanan --}}
                        <td style="text-align: right; font-weight: 600;">
                            Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                        </td>

                        {{-- Pengiriman (SJ) X/Y (Net setelah retur) --}}
                        <td style="text-align: center;">
                            <div style="display: inline-flex; align-items: center; gap: 6px;">
                                <span style="font-weight: 700; font-size: 13px; font-family: monospace;">
                                    {{ number_format($netDelivered) }} / {{ number_format($qtyOrdered) }}
                                </span>
                                @if($netDelivered >= $qtyOrdered && $qtyOrdered > 0)
                                    <i class="fa-solid fa-circle-check" style="color: #10b981; font-size: 13px;" title="Terkirim Penuh (100%)"></i>
                                @elseif($netDelivered > 0)
                                    <span style="font-size: 10px; font-weight: 700; background: #fef3c7; color: #b45309; padding: 2px 6px; border-radius: 9999px;" title="Terkirim Sebagian">
                                        {{ $order->delivery_progress_percent }}%
                                    </span>
                                @else
                                    <span style="font-size: 10px; font-weight: 600; background: #f1f5f9; color: #64748b; padding: 2px 6px; border-radius: 9999px;">
                                        Belum SJ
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
                            @if($netDelivered > 0)
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <span style="font-weight: 700; font-size: 13px; font-family: monospace;">
                                        {{ number_format($netInvoiced) }} / {{ number_format($netDelivered) }}
                                    </span>
                                    @if($netInvoiced >= $netDelivered)
                                        <i class="fa-solid fa-circle-check" style="color: #10b981; font-size: 13px;" title="Semua SJ Sudah Ditagih (100%)"></i>
                                    @else
                                        <span style="font-size: 10px; font-weight: 700; background: #fee2e2; color: #b91c1c; padding: 2px 6px; border-radius: 9999px;" title="Ada SJ Belum Dibuatkan Invoice">
                                            Kurang {{ $netDelivered - $netInvoiced }} unit
                                        </span>
                                    @endif
                                </div>
                                @if($qtyReversed > 0)
                                <div style="font-size: 10px; font-weight: 600; color: #b91c1c; margin-top: 2px;">
                                    <i class="fa-solid fa-rotate-left"></i> Batal Retur: {{ number_format($qtyReversed) }} item
                                </div>
                                @endif
                            @elseif($order->qty_delivered_sum > 0 && $netDelivered == 0)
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

                        {{-- Sisa Piutang --}}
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
                            @can('sales.orders.view')
                            <a href="{{ route('sales.orders.show', $order) }}" class="btn btn-secondary btn-sm" title="Lihat Detail Sales Order">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            </a>
                            @endcan
                        </td>
                    </tr>

                    {{-- EXPANDED ACCORDION ROW: Breakdown Dokumen Surat Jalan, Retur, & Invoice --}}
                    <tr x-show="activeRow === {{ $order->id }}" x-cloak style="background-color: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                        <td colspan="12" style="padding: 16px 24px;">
                            <div style="display: grid; grid-template-columns: 1.1fr 0.9fr 1.2fr; gap: 16px;">
                                {{-- Sub-tabel 1: Surat Jalan Terkait --}}
                                <div style="background: #ffffff; border: 1px solid var(--border); border-radius: 8px; padding: 14px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                        <div style="font-size: 12.5px; font-weight: 700; color: var(--text-primary);">
                                            <i class="fa-solid fa-truck" style="color: var(--primary); margin-right: 6px;"></i>
                                            Daftar Surat Jalan ({{ $order->deliveries->count() }})
                                        </div>
                                        @if(in_array($order->status, [\App\Enums\SalesOrderStatus::Confirmed, \App\Enums\SalesOrderStatus::PartiallyDelivered]) && $netDelivered < $qtyOrdered)
                                        @can('sales.deliveries.create')
                                        <a href="{{ route('sales.deliveries.create', ['so_id' => $order->id]) }}" class="btn btn-primary btn-sm" style="font-size: 11px; padding: 2px 8px;">
                                            + Buat SJ
                                        </a>
                                        @endcan
                                        @endif
                                    </div>
                                    @if($order->deliveries->isNotEmpty())
                                    <table class="erp-table" style="font-size: 12px; margin: 0;">
                                        <thead>
                                            <tr>
                                                <th>No. SJ</th>
                                                <th>Tanggal</th>
                                                <th style="text-align: center;">Item</th>
                                                <th style="text-align: center;">Status Invoice</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($order->deliveries as $del)
                                            <tr>
                                                <td>
                                                    @can('sales.deliveries.view')
                                                    <a href="{{ route('sales.deliveries.show', $del) }}" style="font-family: monospace; font-weight: 600; color: var(--primary); text-decoration: none;">
                                                        {{ $del->delivery_number }}
                                                    </a>
                                                    @endcan
                                                </td>
                                                <td>{{ $del->delivery_date->format('d/m/Y') }}</td>
                                                <td style="text-align: center;">{{ $del->items->count() }} item</td>
                                                <td style="text-align: center;">
                                                    @if($del->is_invoiced)
                                                        <span class="badge badge-done" style="font-size: 10px;">
                                                            <i class="fa-solid fa-check"></i> Sudah Di-Invoice
                                                        </span>
                                                    @else
                                                        @can('sales.invoices.create')
                                                        <a href="{{ route('sales.invoices.create', ['so_id' => $order->id, 'delivery_id' => $del->id]) }}" 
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
                                        Belum ada Surat Jalan.
                                    </div>
                                    @endif
                                </div>

                                {{-- Sub-tabel 2: Retur Penjualan Terkait --}}
                                <div style="background: #ffffff; border: 1px solid var(--border); border-radius: 8px; padding: 14px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                        <div style="font-size: 12.5px; font-weight: 700; color: var(--text-primary);">
                                            <i class="fa-solid fa-rotate-left" style="color: #dc2626; margin-right: 6px;"></i>
                                            Retur Penjualan ({{ $order->returns->count() }})
                                        </div>
                                    </div>
                                    @if($order->returns->isNotEmpty())
                                    <table class="erp-table" style="font-size: 12px; margin: 0;">
                                        <thead>
                                            <tr>
                                                <th>No. Retur</th>
                                                <th>Ref. SJ</th>
                                                <th style="text-align: center;">Qty</th>
                                                <th style="text-align: center;">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($order->returns as $ret)
                                            <tr>
                                                <td>
                                                    @can('sales.returns.view')
                                                    <a href="{{ route('sales.returns.show', $ret) }}" style="font-family: monospace; font-weight: 600; color: #dc2626; text-decoration: none;">
                                                        {{ $ret->return_number }}
                                                    </a>
                                                    @endcan
                                                </td>
                                                <td>
                                                    <span style="font-family: monospace; font-size: 11px; color: var(--text-secondary);">
                                                        {{ $ret->delivery->delivery_number ?? '-' }}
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
                                        Tidak ada retur untuk SO ini.
                                    </div>
                                    @endif
                                </div>

                                {{-- Sub-tabel 3: Invoice Penjualan Terkait --}}
                                <div style="background: #ffffff; border: 1px solid var(--border); border-radius: 8px; padding: 14px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                        <div style="font-size: 12.5px; font-weight: 700; color: var(--text-primary);">
                                            <i class="fa-solid fa-file-invoice-dollar" style="color: #0284c7; margin-right: 6px;"></i>
                                            Daftar Invoice ({{ $order->invoices->count() }})
                                        </div>
                                        @if($hasUnbilledSJ)
                                        @can('sales.invoices.create')
                                        <a href="{{ route('sales.invoices.create', ['so_id' => $order->id]) }}" class="btn btn-primary btn-sm" style="font-size: 11px; padding: 2px 8px;">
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
                                                <th>Ref. SJ</th>
                                                <th style="text-align: right;">Tagihan Bersih</th>
                                                <th style="text-align: right;">Sisa</th>
                                                <th style="text-align: center;">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($order->invoices as $inv)
                                            <tr>
                                                <td>
                                                    @can('sales.invoices.view')
                                                    <a href="{{ route('sales.invoices.show', $inv) }}" style="font-family: monospace; font-weight: 600; color: var(--primary); text-decoration: none;">
                                                        {{ $inv->invoice_number }}
                                                    </a>
                                                    @endcan
                                                </td>
                                                <td>
                                                    @if($inv->delivery)
                                                        <span style="font-family: monospace; font-size: 11px; color: var(--text-secondary);">
                                                            {{ $inv->delivery->delivery_number }}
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
                                        Belum ada Invoice Penjualan.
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
                            Tidak ada data Sales Order yang sesuai dengan filter.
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
                Menampilkan {{ $orders->firstItem() ?? 0 }} - {{ $orders->lastItem() ?? 0 }} dari {{ $orders->total() }} Sales Order
            </div>
            <div>
                {{ $orders->links() }}
            </div>
        </div>
        @endif
    </div>
    @endif
</div>
@endsection
