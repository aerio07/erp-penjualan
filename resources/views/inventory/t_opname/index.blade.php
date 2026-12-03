@extends('layouts.app')
@section('title', 'Stock Adjustment')
@section('page-title', 'Stock Adjustment')

@section('content')
<div class="animate-in">
    <x-page-header
        title="Stock Adjustment"
        subtitle="Penyesuaian selisih fisik persediaan gudang dan pembentukan jurnal ke Akun Stock Adjustment">
        <x-slot:actions>
            @can('inventory.opname.create')
            <a href="{{ route('inventory.opname.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Buat Stock Adjustment
            </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-list-filter-bar :action="route('inventory.opname.index')" placeholder="Cari No. Adjustment, Gudang, Catatan..." :showDateFilter="true">
        <select name="warehouse_id" class="form-control filter-select" onchange="this.form.submit()">
            <option value="">Semua Gudang</option>
            @foreach($warehouses as $wh)
            <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
            @endforeach
        </select>

        <select name="status" class="form-control filter-select" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed (Selesai)</option>
            <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
        </select>
    </x-list-filter-bar>

    <x-data-table :paginator="$opnames">
        <x-slot:head>
            <tr>
                <x-sortable-header column="opname_number" title="No. Adjustment" />
                <th>Gudang</th>
                <th>Akun Stock Adjustment</th>
                <x-sortable-header column="opname_date" title="Tgl Adjustment" :isDefault="true" />
                <th>Petugas</th>
                <th>Note</th>
                <x-sortable-header column="status" title="Status" align="center" />
                <th class="text-center col-actions">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($opnames as $op)
        <tr>
            <td>
                @can('inventory.opname.view')
                <a href="{{ route('inventory.opname.show', $op) }}" style="color:var(--primary); font-weight:600; text-decoration:none;">
                    {{ $op->opname_number }}
                </a>
                @endcan
            </td>
            <td>{{ $op->warehouse->name ?? '-' }}</td>
            <td>
                @if($op->adjustmentAccount)
                    <span style="font-size:12px; font-weight:600; color:var(--primary);">
                        [{{ $op->adjustmentAccount->code }}] {{ $op->adjustmentAccount->name }}
                    </span>
                @else
                    <span style="color:var(--text-secondary); font-size:12px;">Default (5-1600 / 4-1500)</span>
                @endif
            </td>
            <td>{{ $op->opname_date ? $op->opname_date->format('d/m/Y') : '-' }}</td>
            <td>{{ $op->user->name ?? '-' }}</td>
            <td style="font-size:12.5px; color:var(--text-secondary);">{{ $op->notes ?: '-' }}</td>
            <td style="text-align:center;">
                <span class="badge badge-{{ $op->status === 'completed' ? 'done' : 'pending' }}">
                    {{ ucfirst(str_replace('_', ' ', $op->status)) }}
                </span>
            </td>
            <td class="col-actions text-center">
                @can('inventory.opname.view')
                <a href="{{ route('inventory.opname.show', $op) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail">
                    <i class="fa-solid fa-eye"></i>
                </a>
                @endcan
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="8" style="text-align:center; padding:48px; color:var(--text-secondary);">
                <i class="fa-solid fa-sliders" style="font-size:32px; margin-bottom:12px; display:block; opacity:0.4;"></i>
                Belum ada dokumen Stock Adjustment yang sesuai filter
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
