@extends('layouts.app')
@section('title', 'Gudang')
@section('page-title', 'Gudang')

@section('content')
<div class="animate-in">
    <x-page-header title="Gudang" subtitle="Kelola semua lokasi penyimpanan barang">
        <x-slot:actions>
            @can('master.warehouses.create')
            <a href="{{ route('master.warehouses.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Tambah Gudang
            </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-list-filter-bar :action="route('master.warehouses.index')" placeholder="Cari Kode, Nama Gudang, Alamat...">
        <select name="is_active" class="form-control filter-select">
            <option value="">Semua Status</option>
            <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Aktif</option>
            <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Nonaktif</option>
        </select>
    </x-list-filter-bar>

    <x-data-table :paginator="$warehouses">
        <x-slot:head>
            <tr>
                <x-sortable-header column="code" title="Kode Gudang" />
                <x-sortable-header column="name" title="Nama Gudang" />
                <th style="text-align:center; width:130px;">Status</th>
                <th style="text-align:center; width:130px;">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($warehouses as $wh)
        <tr>
            <td style="font-weight:600; white-space:nowrap;">
                @can('master.warehouses.view')
                <a href="{{ route('master.warehouses.show', $wh) }}" style="color:var(--primary); text-decoration:none;" title="Lihat Detail Gudang">
                    {{ $wh->code }}
                </a>
                @endcan
            </td>
            <td style="font-weight:600;">
                @can('master.warehouses.view')
                <a href="{{ route('master.warehouses.show', $wh) }}" style="color:inherit; text-decoration:none;" title="Lihat Detail Gudang">
                    {{ $wh->name }}
                </a>
                @endcan
            </td>
            <td style="text-align:center;">
                @can('master.warehouses.edit')
                <form method="POST" action="{{ route('master.warehouses.toggle-status', $wh) }}" style="display:inline;">
                    @csrf
                    @method('PATCH')
                    <button type="submit" style="background:none; border:none; padding:0; cursor:pointer;" title="Klik untuk {{ $wh->is_active ? 'menonaktifkan' : 'mengaktifkan' }} gudang ini">
                        <span class="badge {{ $wh->is_active ? 'badge-done' : 'badge-cancelled' }}" style="cursor:pointer; transition:opacity 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                            <i class="fa-solid {{ $wh->is_active ? 'fa-check' : 'fa-xmark' }}" style="font-size:10px; margin-right:3px;"></i>
                            {{ $wh->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </button>
                </form>
                @endcan
            </td>
            <td class="col-actions" style="text-align:center;">
                <div style="display:flex; gap:6px; justify-content:center;">
                    @can('master.warehouses.view')
                    <a href="{{ route('master.warehouses.show', $wh) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                    @endcan
                    @can('master.warehouses.edit')
                    <a href="{{ route('master.warehouses.edit', $wh) }}" class="btn btn-secondary btn-sm btn-icon" title="Edit">
                        <i class="fa-solid fa-pen"></i>
                    </a>
                    @endcan
                    @can('master.warehouses.delete')
                    <button type="button" data-confirm-delete="del-wh-{{ $wh->id }}" data-name="{{ $wh->name }} ({{ $wh->code }})" class="btn btn-danger btn-sm btn-icon" title="Hapus Gudang">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                    @endcan
                    @can('master.warehouses.delete')
                    <form id="del-wh-{{ $wh->id }}" method="POST" action="{{ route('master.warehouses.destroy', $wh) }}" style="display:none;">
                        @csrf @method('DELETE')
                    </form>
                    @endcan
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="4" style="text-align:center; padding:48px; color:var(--text-secondary);">
                <i class="fa-solid fa-warehouse" style="font-size:32px; margin-bottom:12px; display:block; opacity:0.4;"></i>
                Belum ada data gudang yang sesuai filter
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
