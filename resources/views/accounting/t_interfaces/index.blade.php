@extends('layouts.app')
@section('title', 'Interface Akun (COA)')
@section('page-title', 'Interface Akun (COA)')

@section('content')
<div class="animate-in">
    <x-page-header title="Interface Akun (COA)" subtitle="Pengaturan integrasi variabel sistem dengan daftar akun Chart of Accounts (COA)">
        <x-slot:actions>
            @can('accounting.interfaces.create')
            <a href="{{ route('accounting.interfaces.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus mr-1"></i> Tambah Interface Baru
            </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-500"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
        </div>
    @endif

    <x-list-filter-bar :action="route('accounting.interfaces.index')" placeholder="Cari Notes, Variabel, atau Kode COA...">
        <select name="variable_id" class="form-control filter-select" onchange="this.form.submit()">
            <option value="">Semua Variable ({{ $variables->count() }})</option>
            @foreach($variables as $v)
                <option value="{{ $v->id }}" {{ request('variable_id') === $v->id ? 'selected' : '' }}>{{ $v->value1 ?: $v->code }}</option>
            @endforeach
        </select>
        <select name="status" class="form-control filter-select" onchange="this.form.submit()">
            <option value="all">Semua Status</option>
            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Aktif</option>
            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Nonaktif</option>
        </select>
    </x-list-filter-bar>

    <x-data-table :paginator="$interfaces">
        <x-slot:head>
            <tr>
                <th style="width: 250px;">Variable</th>
                <th>Notes</th>
                <th style="text-align:center; width: 140px;">Jumlah COA</th>
                <th style="text-align:center; width: 100px;">Status</th>
                <th style="text-align:center; width: 140px;">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($interfaces as $item)
        <tr>
            <td>
                <span class="font-semibold text-slate-900">
                    {{ $item->interfaceVariable?->value1 ?: ($item->interfaceVariable?->code ?: '-') }}
                </span>
            </td>
            <td class="text-slate-600 text-xs">
                {{ $item->notes ?? '-' }}
            </td>
            <td style="text-align:center;">
                <span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700;">
                    {{ $item->details->count() }} Akun
                </span>
            </td>
            <td style="text-align:center;">
                @can('accounting.interfaces.edit')
                <form method="POST" action="{{ route('accounting.interfaces.toggle-status', $item) }}" style="display:inline;">
                    @csrf
                    @method('PATCH')
                    <button type="submit" style="background:none; border:none; padding:0; cursor:pointer;" title="Klik untuk ubah status">
                        <span class="badge {{ $item->status ? 'badge-done' : 'badge-cancelled' }}">
                            <i class="fa-solid {{ $item->status ? 'fa-check' : 'fa-xmark' }}" style="font-size:10px; margin-right:3px;"></i>
                            {{ $item->status ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </button>
                </form>
                @endcan
            </td>
            <td class="col-actions">
                <div style="display:flex; gap:6px; justify-content:center;">
                    @can('accounting.interfaces.view')
                    <a href="{{ route('accounting.interfaces.show', $item) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                    @endcan
                    @can('accounting.interfaces.edit')
                    <a href="{{ route('accounting.interfaces.edit', $item) }}" class="btn btn-secondary btn-sm btn-icon" title="Edit Interface">
                        <i class="fa-solid fa-pen"></i>
                    </a>
                    @endcan
                    @can('accounting.interfaces.delete')
                    <button type="button" data-confirm-delete="del-int-{{ $item->id }}" data-name="{{ $item->interfaceVariable?->value1 ?: $item->interfaceVariable?->code }}" class="btn btn-danger btn-sm btn-icon" title="Hapus Interface">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                    @endcan
                    @can('accounting.interfaces.delete')
                    <form id="del-int-{{ $item->id }}" method="POST" action="{{ route('accounting.interfaces.destroy', $item) }}" style="display:none;">
                        @csrf
                        @method('DELETE')
                    </form>
                    @endcan
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="5" class="text-center py-8 text-gray-500">
                <i class="fa-solid fa-inbox text-3xl mb-2 text-gray-400 block"></i>
                Belum ada data Interface. Klik tombol <strong>Tambah Interface Baru</strong> untuk membuat pemetaan variabel dan daftar COA.
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
