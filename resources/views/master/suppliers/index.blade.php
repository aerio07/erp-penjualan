@extends('layouts.app')
@section('title', 'Supplier')
@section('page-title', 'Supplier')

@section('content')
<div class="animate-in">
    <x-page-header title="Supplier" subtitle="Kelola semua data pemasok barang">
        <x-slot:actions>
            @can('master.suppliers.create')
            <a href="{{ route('master.suppliers.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Tambah Supplier
            </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-list-filter-bar :action="route('master.suppliers.index')" placeholder="Cari Kode, Nama Supplier, CP, Telepon...">
        <select name="is_active" class="form-control filter-select">
            <option value="">Semua Status</option>
            <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Aktif</option>
            <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Nonaktif</option>
        </select>
    </x-list-filter-bar>

    <x-data-table :paginator="$suppliers">
        <x-slot:head>
            <tr>
                <x-sortable-header column="code" title="Kode" />
                <x-sortable-header column="name" title="Nama Supplier" />
                <th>Telepon</th>
                <x-sortable-header column="payment_term" title="Payment Term" />
                <th style="text-align:center;">Status</th>
                <th style="text-align:center;">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($suppliers as $s)
        <tr>
            <td style="font-weight:600;">
                @can('master.suppliers.view')
                <a href="{{ route('master.suppliers.show', $s) }}" style="color:var(--primary); text-decoration:none;" title="Lihat Detail Supplier">
                    {{ $s->code }}
                </a>
                @endcan
            </td>
            <td>
                <div style="font-weight:600;">
                    @can('master.suppliers.view')
                    <a href="{{ route('master.suppliers.show', $s) }}" style="color:inherit; text-decoration:none;" title="Lihat Detail Supplier">
                        {{ $s->name }}
                    </a>
                    @endcan
                </div>
            </td>
            <td>{{ $s->phone ?? '-' }}</td>
            <td>
                @if($s->payment_term)
                <span class="badge badge-confirmed">{{ $s->payment_term }}</span>
                @else
                <span style="color:var(--text-secondary);">-</span>
                @endif
            </td>
            <td style="text-align:center;">
                @can('master.suppliers.edit')
                <form method="POST" action="{{ route('master.suppliers.toggle-status', $s) }}" style="display:inline;">
                    @csrf
                    @method('PATCH')
                    <button type="submit" style="background:none; border:none; padding:0; cursor:pointer;" title="Klik untuk {{ $s->is_active ? 'menonaktifkan' : 'mengaktifkan' }} supplier ini">
                        <span class="badge {{ $s->is_active ? 'badge-done' : 'badge-cancelled' }}" style="cursor:pointer; transition:opacity 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                            <i class="fa-solid {{ $s->is_active ? 'fa-check' : 'fa-xmark' }}" style="font-size:10px; margin-right:3px;"></i>
                            {{ $s->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </button>
                </form>
                @endcan
            </td>
            <td class="col-actions">
                <div style="display:flex; gap:6px; justify-content:center;">
                    @can('master.suppliers.view')
                    <a href="{{ route('master.suppliers.show', $s) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                    @endcan
                    @can('master.suppliers.edit')
                    <a href="{{ route('master.suppliers.edit', $s) }}" class="btn btn-secondary btn-sm btn-icon" title="Edit">
                        <i class="fa-solid fa-pen"></i>
                    </a>
                    @endcan
                    @can('master.suppliers.delete')
                    <button type="button" data-confirm-delete="del-sup-{{ $s->id }}" data-name="{{ $s->name }} ({{ $s->code }})" class="btn btn-danger btn-sm btn-icon" title="Hapus">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                    @endcan
                    @can('master.suppliers.delete')
                    <form id="del-sup-{{ $s->id }}" method="POST" action="{{ route('master.suppliers.destroy', $s) }}" style="display:none;">
                        @csrf @method('DELETE')
                    </form>
                    @endcan
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" style="text-align:center; padding:48px; color:var(--text-secondary);">
                <i class="fa-solid fa-truck" style="font-size:32px; opacity:0.3; display:block; margin-bottom:12px;"></i>
                Belum ada data supplier yang sesuai filter
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
