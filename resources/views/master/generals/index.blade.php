@extends('layouts.app')
@section('title', 'Master General')
@section('page-title', 'Master General')

@section('content')
<div class="animate-in">
    <x-page-header title="Master General" subtitle="Kelola parameter umum, grup barang, dan referensi universal sistem">
        <x-slot:actions>
            @can('master.generals.create')
            <a href="{{ route('master.generals.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus mr-1"></i> Tambah General Item
            </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <!-- Filter Bar -->
    <x-list-filter-bar :action="route('master.generals.index')" placeholder="Cari Kode, Group, Value1, Key1...">
        <select name="group" class="form-control filter-select" onchange="this.form.submit()">
            <option value="">Semua Group ({{ $availableGroups->count() }})</option>
            @foreach($availableGroups as $grp)
                <option value="{{ $grp }}" {{ request('group') === $grp ? 'selected' : '' }}>{{ $grp }}</option>
            @endforeach
        </select>
        <select name="status" class="form-control filter-select" onchange="this.form.submit()">
            <option value="all">Semua Status</option>
            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Aktif</option>
            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Nonaktif</option>
        </select>
    </x-list-filter-bar>

    <!-- Data Table -->
    <x-data-table :paginator="$generals">
        <x-slot:head>
            <tr>
                <th style="width: 180px;">Group</th>
                <th style="width: 140px;">Kode</th>
                <th>Value1</th>
                <th style="width: 140px;">Key1</th>
                <th style="width: 180px;">Value4</th>
                <th style="text-align:center; width: 100px;">Status</th>
                <th style="text-align:center; width: 140px;">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($generals as $item)
        <tr>
            <td>
                {{ $item->group }}
            </td>
            <td>
                @can('master.generals.view')
                <a href="{{ route('master.generals.show', $item) }}" class="hover:underline" style="color:var(--primary); font-weight:600; text-decoration:none;">
                    {{ $item->code }}
                </a>
                @endcan
            </td>
            <td>
                {{ $item->value1 ?? '-' }}
            </td>
            <td>
                {{ $item->key1 ?: '-' }}
            </td>
            <td title="{{ $item->value4 }}">
                {{ $item->value4 ? Str::limit($item->value4, 25) : '-' }}
            </td>
            <td style="text-align:center;">
                <span class="badge {{ $item->status ? 'badge-done' : 'badge-cancelled' }}">
                    <i class="fa-solid {{ $item->status ? 'fa-check' : 'fa-xmark' }}" style="font-size:10px; margin-right:3px;"></i>
                    {{ $item->status ? 'Aktif' : 'Nonaktif' }}
                </span>
            </td>
            <td class="col-actions">
                <div style="display:flex; gap:6px; justify-content:center;">
                    @can('master.generals.view')
                    <a href="{{ route('master.generals.show', $item) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                    @endcan
                    @can('master.generals.edit')
                    <a href="{{ route('master.generals.edit', $item) }}" class="btn btn-secondary btn-sm btn-icon" title="Edit Item">
                        <i class="fa-solid fa-pen"></i>
                    </a>
                    @endcan
                    @can('master.generals.delete')
                    <form method="POST" action="{{ route('master.generals.destroy', $item) }}" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus item [{{ $item->code }}]?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus Item">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </form>
                    @endcan
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" class="text-center py-8 text-gray-500">
                <i class="fa-solid fa-inbox text-3xl mb-2 text-gray-400 block"></i>
                Belum ada data General. Silakan klik <strong>Tambah General Item</strong>.
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
