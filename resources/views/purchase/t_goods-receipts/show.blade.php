@extends('layouts.app')
@section('title', 'Detail Penerimaan Barang - ' . $goodsReceipt->receipt_number)
@section('page-title', 'Detail Penerimaan Barang')

@section('content')
<div class="animate-in" x-data="{ showJournalModal: false }">
    @if($goodsReceipt->canSubmitApproval())
    @can('purchase.goods-receipts.submit')
    <form id="form-submit-grn" method="POST" action="{{ route('purchase.goods-receipts.submit', $goodsReceipt) }}" style="display:none;">
        @csrf
    </form>
    @endcan
    @endif

    <x-page-header 
        :title="$goodsReceipt->receipt_number" 
        :subtitle="'Penerimaan untuk PO: ' . ($goodsReceipt->purchaseOrder->po_number ?? '-')"
        :back-url="route('purchase.goods-receipts.index')"
    >
        @if($goodsReceipt->canSubmitApproval())
        <x-slot:actions>
            @can('purchase.goods-receipts.submit')
            <button type="button" class="btn btn-primary"
                data-confirm-swal="form-submit-grn"
                data-swal-title="Ajukan Approval"
                data-swal-html="Ajukan Penerimaan Barang <strong>{{ $goodsReceipt->receipt_number }}</strong> untuk persetujuan (approval)?<br><span style='font-size:12.5px; color:#64748b;'>Dokumen akan dikirim ke Menu Approval. Stok akan dicatat setelah disetujui.</span>"
                data-swal-icon="question"
                data-swal-icon-color="#2563eb"
                data-swal-btn-text="Ya, Ajukan Approval"
                data-swal-btn-icon="fa-solid fa-paper-plane"
                data-swal-btn-class="btn btn-primary"
            >
                <i class="fa-solid fa-paper-plane"></i> Ajukan Approval
            </button>
            @endcan
        </x-slot:actions>
        @elseif($goodsReceipt->status === \App\Enums\GoodsReceiptStatus::Confirmed && $journal)
        <x-slot:actions>
            <button type="button" @click="showJournalModal = true" class="btn btn-secondary">
                <i class="fa-solid fa-book"></i> Show Jurnal
            </button>
        </x-slot:actions>
        @endif
    </x-page-header>

    {{-- Banner Status: Perlu Revisi --}}
    @if($goodsReceipt->isRevised())
    <div class="card" style="margin-bottom:20px; border-left: 4px solid #f59e0b; background: #fffdf7; box-shadow: 0 2px 6px rgba(245, 158, 11, 0.08);">
        <div class="card-body" style="padding:16px 20px; display:flex; gap:14px; align-items:flex-start;">
            <div style="width:40px; height:40px; border-radius:10px; background:#fef3c7; color:#b45309; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0;">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div style="flex:1;">
                <div style="font-weight:700; color:#92400e; font-size:15px;">
                    Permintaan Revisi dari Approver
                </div>
                <div style="color:#78350f; font-size:13.5px; margin-top:6px; padding:10px 14px; background:#fffbeb; border:1px dashed #fcd34d; border-radius:8px;">
                    <i class="fa-solid fa-comment-dots" style="margin-right:6px; color:#d97706;"></i>
                    <strong>Catatan Revisi:</strong> {{ $goodsReceipt->rejection_reason ?: 'Harap periksa kembali detail penerimaan barang ini.' }}
                </div>
                <div style="color:#b45309; font-size:12.5px; margin-top:8px;">
                    <i class="fa-solid fa-circle-info" style="margin-right:4px;"></i>
                    Silakan perbaiki data di halaman daftar Penerimaan Barang, lalu klik <strong>"Ajukan Approval"</strong> untuk mengajukan ulang.
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Banner Status: Ditolak (Rejected) --}}
    @if($goodsReceipt->isRejected())
    <div class="card" style="margin-bottom:20px; border-left: 4px solid #ef4444; background: #fef2f2; box-shadow: 0 2px 6px rgba(239, 68, 68, 0.08);">
        <div class="card-body" style="padding:16px 20px; display:flex; gap:14px; align-items:flex-start;">
            <div style="width:40px; height:40px; border-radius:10px; background:#fee2e2; color:#b91c1c; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0;">
                <i class="fa-solid fa-circle-xmark"></i>
            </div>
            <div style="flex:1;">
                <div style="font-weight:700; color:#991b1b; font-size:15px;">
                    Dokumen Penerimaan Ditolak oleh Approver
                </div>
                <div style="color:#7f1d1d; font-size:13.5px; margin-top:6px; padding:10px 14px; background:#fef2f2; border:1px dashed #fca5a5; border-radius:8px;">
                    <i class="fa-solid fa-comment-dots" style="margin-right:6px; color:#dc2626;"></i>
                    <strong>Alasan Penolakan:</strong> {{ $goodsReceipt->rejection_reason ?: 'Penerimaan barang ini ditolak.' }}
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Banner Status: Waiting Approval --}}
    @if($goodsReceipt->isWaitingApproval())
    <div class="card" style="margin-bottom:20px; border-left: 4px solid #3b82f6; background: #eff6ff;">
        <div class="card-body" style="padding:16px 20px; display:flex; gap:14px; align-items:center;">
            <div style="width:40px; height:40px; border-radius:10px; background:#dbeafe; color:#1d4ed8; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0;">
                <i class="fa-solid fa-clock"></i>
            </div>
            <div style="flex:1;">
                <div style="font-weight:700; color:#1e40af; font-size:15px;">
                    Menunggu Persetujuan (Approval)
                </div>
                <div style="color:#1e3a8a; font-size:13px; margin-top:2px;">
                    Dokumen telah diajukan dan sedang menunggu persetujuan dari Approver. Stok gudang akan otomatis bertambah setelah disetujui.
                </div>
            </div>
            @can('approvals.view')
            <a href="{{ route('approvals.index') }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-stamp"></i> Proses di Menu Approval
            </a>
            @endcan
        </div>
    </div>
    @endif

    <div class="grid grid-3" style="margin-bottom:20px;">
        <div class="card" style="grid-column:span 2;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                <h3>Informasi Penerimaan</h3>
                <span class="badge {{ $goodsReceipt->status_badge }}">{{ $goodsReceipt->status_label }}</span>
            </div>
            <div class="card-body">
                <div class="form-row form-row-2">
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Supplier</div>
                        <div style="font-weight:600;">{{ $goodsReceipt->purchaseOrder->supplier->name ?? '-' }}</div>
                        <div style="font-size:13px; color:var(--text-secondary);">{{ $goodsReceipt->purchaseOrder->supplier->phone ?? '' }}</div>
                    </div>
                    @if(!($goodsReceipt->purchaseOrder?->isAsset()))
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Gudang Penerimaan</div>
                        <div style="font-weight:600; color:var(--primary);">
                            <i class="fa-solid fa-warehouse"></i> {{ $goodsReceipt->warehouse->name ?? $goodsReceipt->warehouse_names }}
                        </div>
                    </div>
                    @endif
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Tanggal Diterima</div>
                        <div style="font-weight:600;">{{ $goodsReceipt->received_date ? $goodsReceipt->received_date->format('d/m/Y') : '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Diterima Oleh</div>
                        <div style="font-weight:600;">{{ $goodsReceipt->user->name ?? '-' }}</div>
                    </div>
                </div>

                @if($goodsReceipt->approvedBy)
                <div style="margin-top:16px; padding:10px 14px; background:#ecfdf5; border-radius:8px; font-size:13px; color:#065f46; display:flex; align-items:center; gap:8px;">
                    <i class="fa-solid fa-circle-check" style="color:#059669;"></i>
                    <span>Disetujui oleh <strong>{{ $goodsReceipt->approvedBy->name }}</strong> pada {{ $goodsReceipt->approved_at?->format('d/m/Y H:i') }}</span>
                </div>
                @endif

                @if($goodsReceipt->notes)
                <div style="margin-top:16px; padding:12px; background:#f8fafc; border-radius:10px; font-size:14px; color:var(--text-secondary);">
                    <i class="fa-solid fa-note-sticky" style="margin-right:6px;"></i> {{ $goodsReceipt->notes }}
                </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3>Ringkasan Fisik</h3></div>
            <div class="card-body">
                <div style="display:flex; flex-direction:column; gap:16px;">
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary);">Total Fisik Datang</div>
                        <div style="font-size:24px; font-weight:700;">
                            {{ number_format($goodsReceipt->items->sum('qty_received') + $goodsReceipt->items->sum('qty_rejected')) }} pcs
                        </div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary);">Kondisi Baik (Masuk Stok)</div>
                        <div style="font-size:20px; font-weight:700; color:var(--success);">
                            <i class="fa-solid fa-circle-check"></i> {{ number_format($goodsReceipt->items->sum('qty_received')) }} pcs
                        </div>
                    </div>
                    @if($goodsReceipt->items->sum('qty_rejected') > 0)
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary);">Kondisi Rusak / Ditolak (Reject)</div>
                        <div style="font-size:20px; font-weight:700; color:var(--danger);">
                            <i class="fa-solid fa-triangle-exclamation"></i> {{ number_format($goodsReceipt->items->sum('qty_rejected')) }} pcs
                        </div>
                    </div>
                    @endif

                    @if($goodsReceipt->purchaseReturns->count() > 0)
                    <hr style="border:none; border-top:1px solid var(--border); margin:0;">
                    <div style="padding:10px; background:#fff1f2; border-radius:8px; border:1px solid #fecdd3;">
                        <div style="font-size:12px; font-weight:600; color:#e11d48; margin-bottom:6px;">
                            <i class="fa-solid fa-rotate-left"></i> Dokumen Retur Terkait:
                        </div>
                        @foreach($goodsReceipt->purchaseReturns as $ret)
                        @can('purchase.returns.view')
                        <a href="{{ route('purchase.returns.show', $ret) }}" style="display:flex; justify-content:space-between; align-items:center; font-size:13px; color:#be123c; font-weight:600; text-decoration:none; margin-bottom:4px;">
                            <span>{{ $ret->return_number }}</span>
                            <span class="badge {{ $ret->status_badge }}">{{ $ret->status_label }}</span>
                        </a>
                        @endcan
                        @endforeach
                    </div>
                    @endif

                    @if($goodsReceipt->is_invoiced && $goodsReceipt->purchaseInvoice)
                    <hr style="border:none; border-top:1px solid var(--border); margin:0;">
                    <div style="padding:12px; background:#eff6ff; border-radius:8px; border:1px solid #bfdbfe;">
                        <div style="font-size:12px; font-weight:600; color:#1e40af; margin-bottom:4px;">
                            <i class="fa-solid fa-file-invoice-dollar"></i> Faktur Pembelian Terkait:
                        </div>
                        @can('purchase.invoices.view')
                        <a href="{{ route('purchase.invoices.show', $goodsReceipt->purchaseInvoice) }}" style="font-size:14.5px; font-weight:700; color:var(--primary); text-decoration:none; display:block;">
                            #{{ $goodsReceipt->purchaseInvoice->invoice_number }}
                        </a>
                        @endcan
                        <div style="font-size:12.5px; color:var(--text-secondary); margin-top:2px;">
                            Total Tagihan: <strong>Rp {{ number_format($goodsReceipt->purchaseInvoice->total_amount, 0, ',', '.') }}</strong>
                        </div>
                        <div style="margin-top:6px;">
                            <span class="badge {{ $goodsReceipt->purchaseInvoice->isPaid() ? 'badge-success' : 'badge-warning' }}">
                                {{ $goodsReceipt->purchaseInvoice->status_label }}
                            </span>
                        </div>
                    </div>
                    @elseif(!$goodsReceipt->is_invoiced && $goodsReceipt->isConfirmed())
                    <hr style="border:none; border-top:1px solid var(--border); margin:0;">
                    <div style="padding:12px; background:#f0fdf4; border-radius:8px; border:1px solid #bbf7d0;">
                        <div style="font-size:12px; font-weight:600; color:#166534; margin-bottom:4px;">
                            <i class="fa-solid fa-circle-check"></i> Siap Diterbitkan Invoice
                        </div>
                        <p style="font-size:12px; color:var(--text-secondary); margin:0 0 10px 0;">
                            Barang telah disetujui dan masuk gudang. Anda dapat menerbitkan faktur tagihan supplier sekarang.
                        </p>
                        @can('purchase.invoices.create')
                        <a href="{{ route('purchase.invoices.create', ['po_id' => $goodsReceipt->purchase_order_id, 'grn_id' => $goodsReceipt->id]) }}" class="btn btn-primary btn-sm" style="width:100%; justify-content:center;">
                            <i class="fa-solid fa-file-invoice-dollar"></i> Terbitkan Invoice Pembelian
                        </a>
                        @endcan
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Item Table --}}
    <div class="card">
        <div class="card-header"><h3>Detail Item Diterima</h3></div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th style="width:40px; text-align:center;">#</th>
                        <th>Produk</th>
                        <th style="text-align:center;">Qty Baik (Stok Masuk)</th>
                        <th style="text-align:center;">Qty Rusak (Reject)</th>
                        <th style="text-align:right;">Harga Acuan HPP</th>
                        <th style="text-align:center;">Kondisi</th>
                        <th style="text-align:center;">Alasan Sisa / Rusak</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($goodsReceipt->items as $idx => $item)
                    <tr>
                        <td style="text-align:center;">{{ $idx + 1 }}</td>
                        <td>
                            <div style="font-weight:600;">{{ $item->purchaseOrderItem->product->name ?? $item->purchaseOrderItem->fixedAsset->name ?? '-' }}</div>
                            <div style="font-size:12px; color:var(--text-secondary);">{{ $item->purchaseOrderItem->product->sku ?? $item->purchaseOrderItem->fixedAsset->asset_code ?? '-' }}</div>
                        </td>
                        <td style="text-align:center; font-weight:600; color:var(--success);">
                            {{ $item->qty_received }} {{ $item->purchaseOrderItem->product->unit ?? 'unit' }}
                        </td>
                        <td style="text-align:center; {{ $item->qty_rejected > 0 ? 'color:var(--danger); font-weight:600;' : 'color:var(--text-secondary);' }}">
                            {{ $item->qty_rejected }}
                        </td>
                        <td style="text-align:right;">
                            Rp {{ number_format($item->unit_cost, 0, ',', '.') }}
                        </td>
                        <td style="text-align:center;">
                            <span class="badge {{ $item->condition === 'Good' ? 'badge-done' : 'badge-cancelled' }}">
                                {{ $item->condition }}
                            </span>
                        </td>
                        <td style="text-align:center; font-size:12px;">
                            @if($item->shortage_reason === 'damaged_in_transit')
                                <span style="color:var(--danger); font-weight:600;"><i class="fa-solid fa-truck-burst"></i> Rusak Saat Kirim</span>
                            @elseif($item->shortage_reason === 'not_shipped')
                                <span style="color:var(--warning); font-weight:600;"><i class="fa-solid fa-box-open"></i> Belum Dikirim (Parsial)</span>
                            @else
                                <span style="color:var(--text-secondary);">-</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($goodsReceipt->status === \App\Enums\GoodsReceiptStatus::Confirmed && $journal)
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
                            No. Transaksi: {{ $goodsReceipt->receipt_number }} | Date: {{ $goodsReceipt->received_date ? \Carbon\Carbon::parse($goodsReceipt->received_date)->format('Y-m-d') : '-' }}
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
