@extends('layouts.app')
@section('title', 'Purchase Order')
@section('page-title', 'Purchase Order')

@section('content')
<div class="animate-in">
    <x-page-header 
        title="Purchase Order" 
        subtitle="Kelola semua purchase order ke supplier"
    >
        <x-slot:actions>
            @can('purchase.orders.create')
            <a href="{{ route('purchase.orders.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Buat PO Baru
            </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    {{-- Filters --}}
    <x-list-filter-bar :action="route('purchase.orders.index')" placeholder="Cari No. PO, Supplier, Catatan..." :showDateFilter="true">
        <select name="supplier_id" class="form-control filter-select">
            <option value="">Semua Supplier</option>
            @foreach($suppliers as $sup)
            <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
            @endforeach
        </select>

        <select name="status" class="form-control filter-select">
            <option value="">Semua Status</option>
            @php
                $statusLabels = [
                    'draft' => 'Draft',
                    'waiting_approval' => 'Menunggu Approval',
                    'confirmed' => 'Dikonfirmasi',
                    'partially_received' => 'Diterima Sebagian',
                    'done' => 'Selesai',
                    'cancelled' => 'Dibatalkan',
                ];
            @endphp
            @foreach($statusLabels as $s => $lbl)
            <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ $lbl }}</option>
            @endforeach
        </select>
    </x-list-filter-bar>

    <x-data-table :paginator="$orders">
        <x-slot:head>
            <tr>
                <x-sortable-header column="po_number" title="No. PO" />
                <th>Supplier</th>
                <x-sortable-header column="order_date" title="Tanggal" :isDefault="true" />
                <x-sortable-header column="expected_date" title="Estimasi Kirim" />
                <x-sortable-header column="total_amount" title="Total" align="right" />
                <x-sortable-header column="status" title="Status" align="center" />
                <th class="text-center col-actions">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($orders as $order)
        <tr>
            <td>
                @can('purchase.orders.view')
                <a href="{{ route('purchase.orders.show', $order) }}" style="color:var(--primary); font-weight:600; text-decoration:none;">
                    {{ $order->po_number }}
                </a>
                @endcan
            </td>
            <td>{{ $order->supplier->name ?? '-' }}</td>
            <td>{{ $order->order_date ? $order->order_date->format('d/m/Y') : '-' }}</td>
            <td>{{ $order->expected_date ? $order->expected_date->format('d/m/Y') : '-' }}</td>
            <td style="text-align:right;">
                <div style="font-weight:600;">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
            </td>
            <td style="text-align:center;">
                @php
                    $isRevised = ($order->isDraft() && $order->approvalRequests->sortByDesc('id')->first()?->status === 'revised');
                @endphp
                @if($isRevised)
                    <span class="badge badge-warning">Perlu Revisi</span>
                @else
                    <x-status-badge :status="$order->status" />
                @endif
            </td>
            <td class="col-actions text-center">
                <div style="display:flex; gap:6px; justify-content:center;">
                    @can('purchase.orders.view')
                    <a href="{{ route('purchase.orders.show', $order) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                    @endcan
                    @if($order->isDraft())
                    @can('purchase.orders.edit')
                    <a href="{{ route('purchase.orders.edit', $order) }}" class="btn btn-secondary btn-sm btn-icon" title="Edit">
                        <i class="fa-solid fa-pen"></i>
                    </a>
                    @endcan
                    @can('purchase.orders.delete')
                    <button data-confirm-delete="delete-po-{{ $order->id }}" class="btn btn-danger btn-sm btn-icon" title="Hapus">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                    @endcan
                    @can('purchase.orders.delete')
                    <form id="delete-po-{{ $order->id }}" method="POST" action="{{ route('purchase.orders.destroy', $order) }}" style="display:none;">
                        @csrf @method('DELETE')
                    </form>
                    @endcan
                    @endif
                    @if(in_array($order->status, [\App\Enums\PurchaseOrderStatus::Confirmed, \App\Enums\PurchaseOrderStatus::PartiallyReceived, \App\Enums\PurchaseOrderStatus::Done]))
                    @can('purchase.orders.print')
                    <a href="{{ route('pdf.purchase-order', $order) }}" class="btn btn-secondary btn-sm btn-icon" title="Export PDF" target="_blank">
                        <i class="fa-solid fa-file-pdf"></i>
                    </a>
                    @endcan
                    @endif
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" style="text-align:center; padding:48px; color:var(--text-secondary);">
                <i class="fa-solid fa-inbox" style="font-size:32px; margin-bottom:12px; display:block; opacity:0.4;"></i>
                Belum ada Purchase Order yang sesuai filter
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
