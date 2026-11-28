@extends('layouts.app')
@section('title', 'Retur Penjualan')
@section('page-title', 'Retur Penjualan')

@section('content')
<div class="animate-in">
    <x-page-header
        title="Retur Penjualan"
        subtitle="Pengembalian barang dari customer ke gudang">
        <x-slot:actions>
            @can('sales.returns.create')
            <a href="{{ route('sales.returns.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Buat Retur Penjualan
            </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-list-filter-bar :action="route('sales.returns.index')" placeholder="Cari No. Retur, Ref. SJ, Customer, Alasan..." :showDateFilter="true">
        <select name="customer_id" class="form-control filter-select">
            <option value="">Semua Customer</option>
            @foreach($customers as $cust)
            <option value="{{ $cust->id }}" {{ request('customer_id') == $cust->id ? 'selected' : '' }}>{{ $cust->name }}</option>
            @endforeach
        </select>

        <select name="status" class="form-control filter-select">
            <option value="">Semua Status</option>
            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="received" {{ request('status') === 'received' ? 'selected' : '' }}>Diterima Gudang (Received)</option>
            <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai (Completed)</option>
        </select>
    </x-list-filter-bar>

    <x-data-table :paginator="$returns">
        <x-slot:head>
            <tr>
                <x-sortable-header column="return_number" title="No. Retur" />
                <th>Ref. Surat Jalan</th>
                <th>Customer</th>
                <x-sortable-header column="return_date" title="Tgl Retur" :isDefault="true" />
                <th>Alasan Utama</th>
                <x-sortable-header column="status" title="Status" align="center" />
                <th class="text-center col-actions">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($returns as $r)
        <tr>
            <td>
                @can('sales.returns.view')
                <a href="{{ route('sales.returns.show', $r) }}" style="color:var(--primary); font-weight:600; text-decoration:none;">
                    {{ $r->return_number }}
                </a>
                @endcan
            </td>
            <td>{{ $r->delivery->delivery_number ?? '-' }}</td>
            <td>{{ $r->customer->name ?? '-' }}</td>
            <td>{{ $r->return_date ? $r->return_date->format('d/m/Y') : '-' }}</td>
            <td class="col-notes" title="{{ $r->reason ?? '-' }}">{{ $r->reason ?? '-' }}</td>
            <td style="text-align:center;">
                <x-status-badge :status="$r->status" />
            </td>
            <td class="col-actions text-center">
                @can('sales.returns.view')
                <a href="{{ route('sales.returns.show', $r) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail">
                    <i class="fa-solid fa-eye"></i>
                </a>
                @endcan
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" style="text-align:center; padding:48px; color:var(--text-secondary);">
                <i class="fa-solid fa-rotate-left" style="font-size:32px; margin-bottom:12px; display:block; opacity:0.4;"></i>
                Belum ada catatan retur penjualan customer yang sesuai filter
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
