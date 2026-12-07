@extends('layouts.app')
@section('title', 'Detail Retur - ' . $return->return_number)
@section('page-title', 'Detail Retur Pembelian')

@section('content')
<div class="animate-in" x-data="{ showJournalModal: false }">
    @if($return->status->isEditable() || $return->status === \App\Enums\PurchaseReturnStatus::Sent)
    @can('purchase.returns.complete')
    <form id="form-complete-return" method="POST" action="{{ route('purchase.returns.complete', $return) }}" style="display:none;">
        @csrf @method('PATCH')
    </form>
    @endcan
    @endif

    <x-page-header 
        :title="$return->return_number" 
        :subtitle="'Supplier: ' . ($return->supplier->name ?? '-') . ' · Ref LPB: ' . ($return->goodsReceipt->receipt_number ?? '-')"
        :back-url="route('purchase.returns.index')"
    >
        @if($return->status->isEditable() || $return->status === \App\Enums\PurchaseReturnStatus::Sent)
        <x-slot:actions>
            @can('purchase.returns.complete')
            <button type="button" class="btn btn-primary"
                data-confirm-swal="form-complete-return"
                data-swal-title="{{ $return->status->isEditable() ? 'Ajukan Approval Retur Pembelian' : 'Selesaikan Retur Pembelian' }}"
                data-swal-html="{{ $return->status->isEditable() ? 'Ajukan retur <strong>' . e($return->return_number) . '</strong> ke menu Approval?' : 'Selesaikan retur <strong>' . e($return->return_number) . '</strong> dan kurangi stok barang di gudang?' }}"
                data-swal-icon="question"
                data-swal-icon-color="#2563eb"
                data-swal-btn-text="{{ $return->status->isEditable() ? 'Ya, Ajukan Approval' : 'Ya, Selesaikan Retur' }}"
                data-swal-btn-icon="fa-solid fa-check"
                data-swal-btn-class="btn btn-primary"
            >
                <i class="fa-solid fa-check"></i> {{ $return->status->isEditable() ? 'Ajukan Approval' : 'Selesaikan Retur & Potong Stok' }}
            </button>
            @endcan
        </x-slot:actions>
        @elseif($return->status === \App\Enums\PurchaseReturnStatus::Completed && $journal)
        <x-slot:actions>
            <button type="button" @click="showJournalModal = true" class="btn btn-secondary">
                <i class="fa-solid fa-book"></i> Show Jurnal
            </button>
        </x-slot:actions>
        @endif
    </x-page-header>

    <div class="grid grid-3" style="margin-bottom:20px;">
        <div class="card" style="grid-column:span 2;">
            <div class="card-header">
                <h3>Informasi Retur</h3>
                <x-status-badge :status="$return->status" />
            </div>
            <div class="card-body">
                <div class="form-row form-row-2">
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Gudang Penyimpanan Barang</div>
                        <div style="font-weight:600;">{{ $return->goodsReceipt->warehouse_names }}</div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Tanggal Retur</div>
                        <div style="font-weight:600;">{{ $return->return_date ? $return->return_date->format('d/m/Y') : '-' }}</div>
                    </div>
                </div>

                @if($return->reason)
                <div style="margin-top:16px; padding:12px; background:#f8fafc; border-radius:10px; font-size:14px;">
                    <strong style="color:var(--text-secondary);">Alasan Retur:</strong> {{ $return->reason }}
                </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3>Ringkasan</h3></div>
            <div class="card-body">
                <div style="font-size:12px; color:var(--text-secondary);">Total Item Dikembalikan</div>
                <div style="font-size:24px; font-weight:700; color:var(--danger); margin-top:4px;">
                    {{ number_format($return->items->sum('qty')) }} pcs
                </div>
            </div>
        </div>
    </div>

    {{-- Items Table --}}
    <div class="card">
        <div class="card-header"><h3>Item Dikembalikan</h3></div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Produk</th>
                        <th style="text-align:center;">Qty Retur</th>
                        <th style="text-align:center;">Jenis</th>
                        <th style="text-align:right;">Nilai Satuan (HPP)</th>
                        <th style="text-align:right;">Subtotal Retur</th>
                        <th>Alasan Item</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($return->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <div style="font-weight:600;">{{ $item->product->name ?? '-' }}</div>
                            <div style="font-size:12px; color:var(--text-secondary);">{{ $item->product->sku ?? '-' }}</div>
                        </td>
                        <td style="text-align:center; font-weight:600; color:var(--danger);">
                            {{ $item->qty }} {{ $item->product->unit ?? 'pcs' }}
                        </td>
                        <td style="text-align:center;">
                            <span class="badge {{ $item->source_type === 'accepted' ? 'badge-done' : 'badge-cancelled' }}">
                                {{ $item->source_type === 'accepted' ? 'Diterima Stok' : 'Rusak / Reject' }}
                            </span>
                        </td>
                        <td style="text-align:right;">Rp {{ number_format($item->unit_cost, 0, ',', '.') }}</td>
                        <td style="text-align:right; font-weight:600;">Rp {{ number_format($item->qty * $item->unit_cost, 0, ',', '.') }}</td>
                        <td>{{ $item->reason ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($return->status === \App\Enums\PurchaseReturnStatus::Completed && $journal)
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
                            No. Transaksi: {{ $return->return_number }} | Date: {{ $return->return_date ? \Carbon\Carbon::parse($return->return_date)->format('Y-m-d') : '-' }}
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
