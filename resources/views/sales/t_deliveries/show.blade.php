@extends('layouts.app')
@section('title', 'Detail Surat Jalan - ' . $delivery->delivery_number)
@section('page-title', 'Detail Surat Jalan (Pengiriman)')

@section('content')
<div class="animate-in" x-data="{ showJournalModal: false }">
    <x-page-header
        :title="$delivery->delivery_number"
        :subtitle="'Pengiriman untuk SO: ' . ($delivery->salesOrder->so_number ?? '-')"
        :back-url="route('sales.deliveries.index')"
    >
        <x-slot:actions>
            @if($delivery->isDelivered() && $journal && $journal->status === 'posted')
            <button type="button" @click="showJournalModal = true" class="btn btn-secondary">
                <i class="fa-solid fa-book"></i> Show Jurnal
            </button>
            @endif

            @if(!$delivery->isCancelled())
            @can('sales.deliveries.print')
            <a href="{{ route('pdf.delivery', $delivery) }}" class="btn btn-secondary" target="_blank">
                <i class="fa-solid fa-file-pdf"></i> Cetak Surat Jalan PDF
            </a>
            @endcan
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Card Informasi Pengiriman (Full Width seperti PB) --}}
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
            <h3>Informasi Pengiriman & Penerimaan</h3>
            <div style="display:flex; gap:8px; align-items:center;">
                @if($delivery->isDelivered())
                    <span class="badge badge-success"><i class="fa-solid fa-circle-check"></i> Diterima (Delivered)</span>
                @elseif($delivery->isInTransit())
                    <span class="badge badge-warning"><i class="fa-solid fa-truck-fast"></i> Dalam Pengiriman (In Transit)</span>
                @else
                    <span class="badge">{{ $delivery->status_label }}</span>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="form-row form-row-2">
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Customer & Lokasi Pengiriman</div>
                    <div style="font-weight:600;">{{ $delivery->recipient_name ?? $delivery->salesOrder->customer->name }}</div>
                    <div style="font-size:13px; color:var(--text-secondary); margin-top:2px;">{{ $delivery->shipping_address ?? '-' }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Gudang Asal Barang</div>
                    <div style="font-weight:600; color:var(--primary);">
                        <i class="fa-solid fa-warehouse"></i> {{ $delivery->warehouse->name ?? '-' }}
                    </div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Tanggal Pengiriman (Kirim)</div>
                    <div style="font-weight:600;">{{ $delivery->delivery_date ? $delivery->delivery_date->format('d/m/Y') : '-' }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Tanggal Diterima Customer</div>
                    <div style="font-weight:600; {{ $delivery->received_date ? 'color:#059669;' : 'color:var(--text-secondary);' }}">
                        {{ $delivery->received_date ? $delivery->received_date->format('d/m/Y') : 'Belum Diterima' }}
                    </div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Disiapkan / Dikirim Oleh</div>
                    <div style="font-weight:600;">{{ $delivery->user->name ?? '-' }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Kondisi Barang</div>
                    <span class="badge badge-done">{{ ucfirst($delivery->condition_status) }}</span>
                </div>
            </div>

            @if($delivery->receipt_notes)
            <div style="margin-top:14px; padding:12px 14px; background:#ecfdf5; border:1px solid #a7f3d0; border-radius:8px; font-size:13px; color:#065f46;">
                <strong><i class="fa-solid fa-clipboard-check"></i> Catatan Tanda Terima Customer:</strong>
                <div style="margin-top:4px;">{{ $delivery->receipt_notes }}</div>
            </div>
            @endif

            @if($delivery->notes)
            <div style="margin-top:12px; padding:12px 14px; background:#f8fafc; border:1px solid var(--border); border-radius:8px; font-size:13px; color:var(--text-secondary);">
                <i class="fa-solid fa-note-sticky" style="margin-right:6px;"></i> <strong>Catatan Pengiriman:</strong> {{ $delivery->notes }}
            </div>
            @endif
        </div>
    </div>

    {{-- Items Table --}}
    <div class="card">
        <div class="card-header"><h3>Detail Barang Dalam Surat Jalan</h3></div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th style="width:50px;">#</th>
                        <th>Produk</th>
                        <th style="text-align:center; width:150px;">Qty Dikirim</th>
                        <th style="text-align:center; width:150px;">Status Invoice</th>
                        <th style="text-align:center; width:150px;">Kondisi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($delivery->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <div style="font-weight:600;">{{ $item->salesOrderItem->product->name ?? '-' }}</div>
                            <div style="font-size:12px; color:var(--text-secondary);">SKU: {{ $item->salesOrderItem->product->sku ?? '-' }}</div>
                        </td>
                        <td style="text-align:center; font-weight:600; font-size:14.5px;">
                            {{ $item->qty_delivered }} {{ $item->salesOrderItem->product->unit ?? 'pcs' }}
                        </td>
                        <td style="text-align:center;">
                            @if($delivery->is_invoiced)
                                <span class="badge badge-info"><i class="fa-solid fa-check"></i> Invoiced ({{ $item->invoiced_qty ?? $item->qty_delivered }})</span>
                            @else
                                <span class="badge" style="background:#f1f5f9; color:#64748b;">Pending</span>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            <span class="badge badge-done">{{ $item->condition }}</span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($delivery->isDelivered() && $journal && $journal->status === 'posted')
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
                            No. Transaksi: {{ $delivery->delivery_number }} | Date: {{ $delivery->delivery_date ? \Carbon\Carbon::parse($delivery->delivery_date)->format('Y-m-d') : '-' }}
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
