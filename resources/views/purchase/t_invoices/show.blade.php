@extends('layouts.app')
@section('title', 'Detail Faktur - ' . $invoice->invoice_number)
@section('page-title', 'Detail Faktur Pembelian')

@section('content')
@php
    // Subtotal per baris TIDAK boleh menyertakan potongan diskon header
    // (LIhat PurchaseInvoiceService: potongan diskon header saat ini tertanam di
    //  item.subtotal item terakhir agar jumlah pas 100%. Untuk tampilan, hitung
    //  ulang sebagai qty × harga × (1 − diskon item) dan tampilkan diskon header
    //  sebagai baris terpisah di ringkasan — konsisten dgn preview form create.)
    $invoiceItemsShown = $invoice->items->isNotEmpty() ? $invoice->items : $invoice->purchaseOrder->items;
    $itemsRawSubtotal = 0;
    foreach ($invoiceItemsShown as $item) {
        $qty = $item->qty_invoiced ?? $item->qty_received ?? 0;
        $price = (float) $item->unit_price;
        $discPercent = (float) ($item->discount_percent ?? 0);
        $lineBase = $qty * $price;
        $itemsRawSubtotal += $lineBase - ($lineBase * ($discPercent / 100));
    }
    $headerDiscountShown = max(0, round($itemsRawSubtotal - (float) $invoice->amount, 2));
    $hasPoHeaderDiscount = (float) ($invoice->purchaseOrder->discount_amount ?? 0) > 0;
@endphp
<div class="animate-in" x-data="{ showJournalModal: false }">
    @if($invoice->isDraft())
    @can('purchase.invoices.post')
    <form id="form-post-draft-invoice" action="{{ route('purchase.invoices.post', $invoice) }}" method="POST" style="display:none;">
        @csrf
    </form>
    @endcan
    @endif

    <x-page-header 
        :title="$invoice->invoice_number" 
        :subtitle="'Ref PO: ' . ($invoice->purchaseOrder->po_number ?? '-') . ($invoice->goodsReceipt ? ' · Ref LPB: ' . $invoice->goodsReceipt->receipt_number : '') . ' · ' . ($invoice->purchaseOrder->supplier->name ?? '-')"
        :back-url="route('purchase.invoices.index')"
    >
        @if($invoice->isDraft())
        <x-slot:actions>
            <x-unpost-button :document="$invoice" />
            @can('purchase.invoices.post')
            <button type="button" class="btn btn-primary"
                data-confirm-swal="form-post-draft-invoice"
                data-swal-title="Posting Jurnal Invoice"
                data-swal-html="Posting jurnal untuk invoice <strong>{{ $invoice->invoice_number }}</strong> sekarang?<br><span style='font-size:12.5px; color:#64748b;'>Status invoice akan berubah menjadi Unpaid dan Jurnal Akuntansi otomatis diterbitkan ke buku besar.</span>"
                data-swal-icon="question"
                data-swal-icon-color="#2563eb"
                data-swal-btn-text="Ya, Posting Jurnal"
                data-swal-btn-icon="fa-solid fa-check"
                data-swal-btn-class="btn btn-primary"
            >
                <i class="fa-solid fa-check"></i> Posting Jurnal Sekarang
            </button>
            @endcan
        </x-slot:actions>
        @else
        <x-slot:actions>
            <x-unpost-button :document="$invoice" />
            @if($invoice->isPosted() && $journal)
            <button type="button" @click="showJournalModal = true" class="btn btn-secondary">
                <i class="fa-solid fa-book"></i> Show Jurnal
            </button>
            @endif
        </x-slot:actions>
        @endif
    </x-page-header>

    <div class="grid grid-3" style="margin-bottom:20px;">
        <div class="card" style="grid-column:span 2;">
            <div class="card-header">
                <h3>Informasi Invoice</h3>
                <x-status-badge :status="$invoice->status" />
            </div>
            <div class="card-body">
                <div class="form-row form-row-2">
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">No. Invoice Supplier</div>
                        <div style="font-weight:600;">{{ $invoice->supplier_invoice_number ?? '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Supplier</div>
                        <div style="font-weight:600;">{{ $invoice->purchaseOrder->supplier->name ?? '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Tanggal Invoice</div>
                        <div style="font-weight:600;">{{ $invoice->invoice_date->format('d/m/Y') }}</div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Tanggal Jatuh Tempo</div>
                        <div style="font-weight:600; color:{{ $invoice->status !== 'paid' && $invoice->due_date < today() ? 'var(--danger)' : 'var(--text-primary)' }};">
                            {{ $invoice->due_date->format('d/m/Y') }}
                        </div>
                    </div>
                </div>

                @if($invoice->notes && !str_starts_with($invoice->notes, 'Auto-generated dari LPB'))
                <div style="margin-top:16px; padding:12px; background:#f8fafc; border-radius:10px; font-size:14px; color:var(--text-secondary);">
                    <i class="fa-solid fa-note-sticky" style="margin-right:6px;"></i> {{ $invoice->notes }}
                </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3>Ringkasan Pembayaran</h3></div>
            <div class="card-body">
                <div style="display:flex; flex-direction:column; gap:10px; font-size:14px;">
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:var(--text-secondary);">Subtotal</span>
                        <span>Rp {{ number_format($itemsRawSubtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($headerDiscountShown > 0 && $hasPoHeaderDiscount)
                    <div style="display:flex; justify-content:space-between; color:var(--danger);">
                        <span>Diskon Header</span>
                        <span>- Rp {{ number_format($headerDiscountShown, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:var(--text-secondary);">DPP</span>
                        <span>Rp {{ number_format($invoice->amount, 0, ',', '.') }}</span>
                    </div>
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:var(--text-secondary);">PPN ({{ fmt_pct($invoice->tax_rate) }}%)</span>
                        <span>Rp {{ number_format($invoice->tax_amount, 0, ',', '.') }}</span>
                    </div>
                    <hr style="border:none; border-top:1px solid var(--border);">
                    <div style="display:flex; justify-content:space-between; font-weight:700;">
                        <span>Total Tagihan Awal</span>
                        <span style="color:var(--primary);">Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</span>
                    </div>
                    @if($invoice->total_reversed_amount > 0)
                    <div style="display:flex; justify-content:space-between; color:var(--danger);">
                        <span>Pengurang Retur</span>
                        <span>- Rp {{ number_format($invoice->total_reversed_amount, 0, ',', '.') }}</span>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-weight:700;">
                        <span>Nominal Tagihan</span>
                        <span style="color:var(--primary);">Rp {{ number_format($invoice->effective_total_amount, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div style="display:flex; justify-content:space-between; color:var(--success);">
                        <span>Total Dibayar</span>
                        <span>Rp {{ number_format($invoice->total_paid, 0, ',', '.') }}</span>
                    </div>
                    @if($invoice->total_debit_note_amount > 0)
                    <div style="display:flex; justify-content:space-between; color:var(--danger);">
                        <span>Potongan Debit Note</span>
                        <span>- Rp {{ number_format($invoice->total_debit_note_amount, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    @if($invoice->total_credit_note_amount > 0)
                    <div style="display:flex; justify-content:space-between; color:var(--danger);">
                        <span>Potongan Credit Note</span>
                        <span>- Rp {{ number_format($invoice->total_credit_note_amount, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div style="display:flex; justify-content:space-between; font-size:16px; font-weight:700; color:{{ $invoice->outstanding_amount > 0 ? 'var(--danger)' : 'var(--success)' }};">
                        <span>Sisa Hutang</span>
                        <span>Rp {{ number_format($invoice->outstanding_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Detail Item Ditagih (3-Way Match) --}}
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <h3>Rincian Item yang Ditagihkan pada Invoice Ini</h3>
        </div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th style="text-align:center;">Qty Ditagih</th>
                        <th style="text-align:right;">Harga Satuan</th>
                        <th style="text-align:center;">Diskon</th>
                        <th style="text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoiceItemsShown as $item)
                    @php
                        $qty = $item->qty_invoiced ?? $item->qty_received ?? 0;
                        $price = $item->unit_price;
                        $discPercent = $item->discount_percent ?? 0;
                        $lineBase = $qty * $price;
                        $lineDisc = $lineBase * ($discPercent / 100);
                        $subtotal = $lineBase - $lineDisc; // hanya diskon item, TANPA potongan diskon header
                    @endphp
                    <tr>
                        <td>
                            <div style="font-weight:600;">{{ $item->product->name ?? $item->fixedAsset->name ?? '-' }}</div>
                            <div style="font-size:12px; color:var(--text-secondary);">
                                {{ $item->product->sku ?? $item->fixedAsset->asset_code ?? '-' }}
                                @if($item->goodsReceiptItem && $item->goodsReceiptItem->goodsReceipt)
                                    · <span class="badge badge-pending" style="font-size:10px; padding:2px 6px;">Ref: {{ $item->goodsReceiptItem->goodsReceipt->receipt_number }}</span>
                                @endif
                            </div>
                        </td>
                        <td style="text-align:center;">
                            <span class="badge badge-done" style="font-weight:700;">
                                {{ number_format($qty) }} {{ $item->product->unit ?? 'unit' }}
                            </span>
                        </td>
                        <td style="text-align:right;">
                            Rp {{ number_format($price, 0, ',', '.') }}
                        </td>
                        <td style="text-align:center;">
                            {{ $discPercent > 0 ? fmt_pct($discPercent) . '%' : '-' }}
                        </td>
                        <td style="text-align:right; font-weight:600; color:var(--primary);">
                            Rp {{ number_format($subtotal, 0, ',', '.') }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- History Pembayaran --}}
    <div class="card">
        <div class="card-header">
            <h3>Riwayat Pembayaran</h3>
        </div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>No. Pembayaran</th>
                        <th>Tanggal Bayar</th>
                        <th>Metode</th>
                        <th>Ref / No. Cek</th>
                        <th style="text-align:right;">Jumlah Dibayar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoice->payments as $payment)
                    <tr>
                        <td style="font-weight:600; color:var(--primary);">
                            @can('purchase.payments.view')
                            <a href="{{ route('purchase.payments.show', $payment) }}" style="color:var(--primary); text-decoration:none;" title="Lihat Detail Pembayaran">
                                {{ $payment->reference_number ?: ('PAY-' . str_pad($payment->id, 5, '0', STR_PAD_LEFT)) }}
                            </a>
                            @endcan
                        </td>
                        <td>{{ $payment->payment_date->format('d/m/Y') }}</td>
                        <td><span class="badge badge-confirmed">{{ strtoupper($payment->method) }}</span></td>
                        <td>{{ $payment->reference_number ?? '-' }}</td>
                        <td style="text-align:right; font-weight:600; color:var(--success);">
                            Rp {{ number_format($payment->amount, 0, ',', '.') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" style="text-align:center; padding:36px; color:var(--text-secondary);">
                            Belum ada riwayat pembayaran untuk invoice ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($invoice->isPosted() && $journal)
    @php
        $totalDebit = (float) $journal->lines->sum('debit');
        $totalCredit = (float) $journal->lines->sum('credit');
        $isBalanced = abs($totalDebit - $totalCredit) < 0.01;
    @endphp
    <template x-teleport="body">
        <div x-show="showJournalModal"
             x-cloak
             @keydown.escape.window="showJournalModal = false"
             style="position: fixed; inset: 0; width: 100vw; height: 100vh; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(3px); z-index: 99999; padding: 20px; box-sizing: border-box;">
            <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
            <div @click.outside="showJournalModal = false"
                 style="background: #ffffff; border-radius: 14px; max-width: 820px; width: 100%; max-height: 90vh; overflow-y: auto; margin: auto; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.3); border: 1px solid #e2e8f0; position: relative;">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 16px;">
                    <div>
                        <h3 style="margin: 0; font-size: 18px; font-weight: 800; color: #0f172a;">Journal Entries</h3>
                        <div style="font-size: 12.5px; color: #64748b; margin-top: 2px;">
                            No. Transaksi: {{ $invoice->invoice_number }} | Date: {{ $invoice->invoice_date ? $invoice->invoice_date->format('Y-m-d') : '-' }}
                        </div>
                    </div>
                    <button type="button" @click="showJournalModal = false"
                            style="width: 34px; height: 34px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: #334155; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 15px;">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div style="border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 11px; text-transform: uppercase;">
                                <th style="padding: 12px 16px; text-align: left; font-weight: 700;">COA CODE</th>
                                <th style="padding: 12px 16px; text-align: right; font-weight: 700; width: 170px;">DEBIT</th>
                                <th style="padding: 12px 16px; text-align: right; font-weight: 700; width: 170px;">CREDIT</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($journal->lines as $line)
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 12px 16px; font-family: monospace; color: #1e293b;">
                                    {{ $line->chartOfAccount?->code ?? '-' }} - {{ strtoupper($line->chartOfAccount?->name ?? '-') }}
                                </td>
                                <td style="padding: 12px 16px; text-align: right; font-weight: 600; color: #0f172a;">
                                    Rp {{ number_format((float) $line->debit, 2, ',', '.') }}
                                </td>
                                <td style="padding: 12px 16px; text-align: right; font-weight: 600; color: #0f172a;">
                                    Rp {{ number_format((float) $line->credit, 2, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                                <td style="padding: 12px 16px; text-align: right; font-weight: 700; color: #0f172a;">TOTAL</td>
                                <td style="padding: 12px 16px; text-align: right; font-weight: 700; color: #0f172a;">Rp {{ number_format($totalDebit, 2, ',', '.') }}</td>
                                <td style="padding: 12px 16px; text-align: right; font-weight: 700; color: #0f172a;">Rp {{ number_format($totalCredit, 2, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div style="margin-top: 16px; padding: 14px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; display: flex; align-items: center; justify-content: space-between; font-size: 13px;">
                    <span style="font-weight: 700; color: #0f172a;">Balance:</span>
                    <span style="font-weight: 600; color: {{ $isBalanced ? '#16a34a' : '#dc2626' }};">{{ $isBalanced ? 'Balanced' : 'Unbalanced' }}</span>
                </div>
            </div>
            </div>
        </div>
    </template>
    @endif

</div>
@endsection
