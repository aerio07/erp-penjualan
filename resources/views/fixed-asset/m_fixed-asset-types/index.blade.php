@extends('layouts.app')
@section('title', 'Master Tipe Asset')
@section('page-title', 'Master Tipe Asset')

@section('content')
<div class="animate-in">
    <x-page-header title="Master Tipe Asset" subtitle="Pengaturan tipe/kelompok aset tetap beserta mapping akun CoA">
        <x-slot:actions>
            @can('accounting.fixed-asset-types.create')
            <a href="{{ route('accounting.fixed-asset-types.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Tambah Tipe Asset
            </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if(session('success'))
    <div class="alert alert-success" style="margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
        <i class="fa-solid fa-circle-check" style="font-size: 18px;"></i>
        <div>{{ session('success') }}</div>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger" style="margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
        <i class="fa-solid fa-triangle-exclamation" style="font-size: 18px;"></i>
        <div>{{ session('error') }}</div>
    </div>
    @endif

    <x-list-filter-bar :action="route('accounting.fixed-asset-types.index')" placeholder="Cari Kode, Nama Tipe, Catatan...">
        <select name="is_active" class="form-control filter-select">
            <option value="">Semua Status</option>
            <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Aktif</option>
            <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Nonaktif</option>
        </select>
    </x-list-filter-bar>

    <x-data-table :paginator="$types">
        <x-slot:head>
            <tr>
                <th style="width: 50px;">No</th>
                <x-sortable-header column="code" title="Kode Tipe" :isDefault="true" />
                <x-sortable-header column="name" title="Nama Tipe Asset" />
                <th>Akun Asset</th>
                <th style="text-align: center;">Jumlah Asset</th>
                <th>Catatan</th>
                <x-sortable-header column="is_active" title="Status" align="center" />
                <th class="text-center col-actions">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($types as $i => $type)
        <tr>
            <td style="color: var(--text-secondary); font-size: 12px;">{{ $types->firstItem() + $i }}</td>
            <td style="font-family: monospace; font-weight: 700;">
                @can('accounting.fixed-asset-types.view')
                <a href="{{ route('accounting.fixed-asset-types.show', $type) }}" style="color: var(--primary); text-decoration: none;">
                    {{ $type->code }}
                </a>
                @endcan
            </td>
            <td style="font-weight: 600; color: var(--text-primary);">{{ $type->name }}</td>
            <td style="font-size: 12.5px;">
                @if($type->account)
                    <span style="font-family: monospace; color: var(--text-secondary);">[{{ $type->account->code }}]</span>
                    <span style="font-weight: 600;">{{ $type->account->name }}</span>
                @else
                    -
                @endif
            </td>
            <td style="text-align: center;">
                <span class="badge badge-secondary">{{ $type->fixed_assets_count }} Unit</span>
            </td>
            <td>
                <div class="col-notes" title="{{ $type->description ?? '-' }}">{{ $type->description ?: '-' }}</div>
            </td>
            <td style="text-align: center;">
                <span class="badge {{ $type->is_active ? 'badge-confirmed' : 'badge-cancelled' }}">
                    {{ $type->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </td>
            <td class="col-actions text-center">
                <div style="display: flex; gap: 6px; justify-content: center;">
                    @can('accounting.fixed-asset-types.view')
                    <a href="{{ route('accounting.fixed-asset-types.show', $type) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail Tipe Asset">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                    @endcan
                    @can('accounting.fixed-asset-types.edit')
                    <a href="{{ route('accounting.fixed-asset-types.edit', $type) }}" class="btn btn-secondary btn-sm btn-icon" title="Edit Tipe Asset">
                        <i class="fa-solid fa-pen"></i>
                    </a>
                    @endcan
                    @if($type->fixed_assets_count == 0)
                    @can('accounting.fixed-asset-types.delete')
                    <form method="POST" action="{{ route('accounting.fixed-asset-types.destroy', $type) }}" style="display:inline;" onsubmit="return confirm('Hapus tipe asset {{ $type->name }}?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus Tipe Asset">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </form>
                    @endcan
                    @endif
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="8" style="text-align: center; padding: 48px; color: var(--text-secondary);">
                <i class="fa-solid fa-layer-group" style="font-size: 32px; margin-bottom: 12px; display: block; opacity: 0.4;"></i>
                Belum ada data Tipe Asset yang sesuai filter.
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
