@extends('layouts.app')
@section('title', 'Master Asset')
@section('page-title', 'Master Asset')

@section('content')
<div class="animate-in">
    <x-page-header title="Master Asset" subtitle="Daftar unit aset tetap beserta tipe asset, foto, dan statusnya">
        <x-slot:actions>
            @can('accounting.fixed-assets.create')
            <a href="{{ route('accounting.fixed-assets.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Tambah Asset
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

    <x-list-filter-bar :action="route('accounting.fixed-assets.index')" placeholder="Cari Kode Asset, Nama Asset, Catatan...">
        <select name="category_id" class="form-control filter-select">
            <option value="">Semua Tipe Asset</option>
            @foreach($types as $t)
                <option value="{{ $t->id }}" {{ request('category_id') == $t->id ? 'selected' : '' }}>
                    {{ $t->name }}
                </option>
            @endforeach
        </select>
        <select name="status" class="form-control filter-select">
            <option value="">Semua Status</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
        </select>
    </x-list-filter-bar>

    <x-data-table :paginator="$assets">
        <x-slot:head>
            <tr>
                <th style="width: 50px;">No</th>
                <th style="width: 70px; text-align: center;">Foto</th>
                <x-sortable-header column="asset_code" title="Kode Asset" />
                <th>Tipe Asset</th>
                <x-sortable-header column="name" title="Nama Asset" />
                <th>Catatan</th>
                <x-sortable-header column="status" title="Status" align="center" />
                <th class="text-center col-actions">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($assets as $i => $asset)
        <tr>
            <td style="color: var(--text-secondary); font-size: 12px;">{{ $assets->firstItem() + $i }}</td>
            <td style="text-align: center;">
                @if($asset->photo_path)
                    <a href="{{ Storage::url($asset->photo_path) }}" target="_blank" title="Lihat Foto Asset">
                        <img src="{{ Storage::url($asset->photo_path) }}" alt="{{ $asset->name }}" style="width: 42px; height: 42px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border); display: inline-block;">
                    </a>
                @else
                    <div style="width: 42px; height: 42px; border-radius: 6px; background: #f1f5f9; color: #94a3b8; display: inline-flex; align-items: center; justify-content: center; font-size: 14px;">
                        <i class="fa-regular fa-image"></i>
                    </div>
                @endif
            </td>
            <td style="font-family: monospace; font-weight: 700;">
                @can('accounting.fixed-assets.view')
                <a href="{{ route('accounting.fixed-assets.show', $asset) }}" style="color: var(--primary); text-decoration: none;">
                    {{ $asset->asset_code }}
                </a>
                @endcan
            </td>
            <td>
                @if($asset->category)
                    <span class="badge badge-secondary">{{ $asset->category->name }}</span>
                @else
                    -
                @endif
            </td>
            <td style="font-weight: 600; color: var(--text-primary);">{{ $asset->name }}</td>
            <td>
                <div class="col-notes" title="{{ $asset->notes ?? '-' }}">{{ $asset->notes ?: '-' }}</div>
            </td>
            <td style="text-align: center;">
                <span class="badge {{ $asset->status_badge_class }}">{{ $asset->status_label }}</span>
            </td>
            <td class="col-actions text-center">
                <div style="display: flex; gap: 6px; justify-content: center;">
                    @can('accounting.fixed-assets.view')
                    <a href="{{ route('accounting.fixed-assets.show', $asset) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail Asset">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                    @endcan
                    @can('accounting.fixed-assets.edit')
                    <a href="{{ route('accounting.fixed-assets.edit', $asset) }}" class="btn btn-secondary btn-sm btn-icon" title="Edit Asset">
                        <i class="fa-solid fa-pen"></i>
                    </a>
                    @endcan
                    @can('accounting.fixed-assets.delete')
                    <form method="POST" action="{{ route('accounting.fixed-assets.destroy', $asset) }}" style="display:inline;" onsubmit="return confirm('Hapus master asset {{ $asset->asset_code }}?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus Asset">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </form>
                    @endcan
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="8" style="text-align: center; padding: 48px; color: var(--text-secondary);">
                <i class="fa-solid fa-boxes-stacked" style="font-size: 32px; margin-bottom: 12px; display: block; opacity: 0.4;"></i>
                Belum ada data Master Asset yang sesuai filter.
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
