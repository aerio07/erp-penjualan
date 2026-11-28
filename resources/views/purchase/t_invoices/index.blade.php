@extends('layouts.app')
@section('title', 'Faktur Pembelian')
@section('page-title', 'Faktur Pembelian')

@section('content')
<div class="animate-in">
    <x-page-header 
        title="Faktur Pembelian" 
        subtitle="Kelola tagihan dari supplier dan status pelunasan hutang"
    >
        <x-slot:actions>
            @can('purchase.invoices.create')
            <a href="{{ route('purchase.invoices.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Terbitkan Faktur
            </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-list-filter-bar :action="route('purchase.invoices.index')" placeholder="Cari No. Faktur, Ref. PO, Supplier..." :showDateFilter="true">
        <select name="supplier_id" class="form-control filter-select">
            <option value="">Semua Supplier</option>
            @foreach($suppliers as $sup)
            <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
            @endforeach
        </select>

        <select name="status" class="form-control filter-select">
            <option value="">Semua Status</option>
            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft (Belum Diposting)</option>
            <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Belum Dibayar (Unpaid)</option>
            <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Dibayar Sebagian (Partial)</option>
            <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Lunas (Paid)</option>
        </select>
    </x-list-filter-bar>

    <x-data-table :paginator="$invoices">
        <x-slot:head>
            <tr>
                <x-sortable-header column="invoice_number" title="No. Invoice" />
                <th>Supplier</th>
                <th>Ref. PO</th>
                <th>Ref. LPB</th>
                <x-sortable-header column="invoice_date" title="Tgl Invoice" :isDefault="true" />
                <x-sortable-header column="due_date" title="Jatuh Tempo" />
                <x-sortable-header column="total_amount" title="Nominal Tagihan" align="right" />
                <th style="text-align:right;">Sisa Hutang</th>
                <x-sortable-header column="status" title="Status" align="center" />
                <th class="text-center col-actions">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($invoices as $inv)
        <tr>
            <td>
                @can('purchase.invoices.view')
                <a href="{{ route('purchase.invoices.show', $inv) }}" style="color:var(--primary); font-weight:600; text-decoration:none;">
                    {{ $inv->invoice_number }}
                </a>
                @endcan
            </td>
            <td>{{ $inv->purchaseOrder->supplier->name ?? '-' }}</td>
            <td>
                @if($inv->purchaseOrder)
                @can('purchase.orders.view')
                <a href="{{ route('purchase.orders.show', $inv->purchaseOrder) }}" style="color:var(--text-primary); text-decoration:none;">
                    {{ $inv->purchaseOrder->po_number }}
                </a>
                @endcan
                @else
                -
                @endif
            </td>
            <td>
                @if($inv->goodsReceipt)
                @can('purchase.goods-receipts.view')
                <a href="{{ route('purchase.goods-receipts.show', $inv->goodsReceipt) }}" style="color:var(--primary); text-decoration:none; font-weight:500;">
                    {{ $inv->goodsReceipt->receipt_number }}
                </a>
                @endcan
                @else
                <span style="color:var(--text-secondary);">-</span>
                @endif
            </td>
            <td>{{ $inv->invoice_date ? $inv->invoice_date->format('d/m/Y') : '-' }}</td>
            <td>
                <span style="{{ !$inv->isPaid() && !$inv->isDraft() && $inv->due_date < today() ? 'color:var(--danger); font-weight:600;' : '' }}">
                    {{ $inv->due_date ? $inv->due_date->format('d/m/Y') : '-' }}
                </span>
            </td>
            <td style="text-align:right; font-weight:600;">
                Rp {{ number_format($inv->effective_total_amount, 0, ',', '.') }}
                @if($inv->total_reversed_amount > 0)
                    <div style="font-size:11px; color:var(--text-secondary); font-weight:400;">
                        Retur: Rp {{ number_format($inv->total_reversed_amount, 0, ',', '.') }}
                    </div>
                @endif
            </td>
            <td style="text-align:right; font-weight:600; color:{{ $inv->outstanding_amount > 0 ? 'var(--danger)' : 'var(--success)' }};">
                Rp {{ number_format($inv->outstanding_amount, 0, ',', '.') }}
            </td>
            <td style="text-align:center;">
                <x-status-badge :status="$inv->status" />
            </td>
            <td class="col-actions text-center">
                <x-table-actions 
                    :show-url="route('purchase.invoices.show', $inv)"
                    :edit-url="$inv->isDraft() ? route('purchase.invoices.edit', $inv) : null"
                    :pdf-url="$inv->isPosted() ? route('pdf.purchase-invoice', $inv) : null"
                    :delete-url="$inv->isDraft() ? route('purchase.invoices.destroy', $inv) : null"
                    delete-confirm="Yakin ingin menghapus draft invoice ini? LPB terkait akan otomatis dilepaskan."
                />
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="10" style="text-align:center; padding:48px; color:var(--text-secondary);">
                <i class="fa-solid fa-file-invoice-dollar" style="font-size:32px; margin-bottom:12px; display:block; opacity:0.4;"></i>
                Belum ada invoice pembelian yang sesuai filter
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
