@extends('layouts.app')
@section('title', 'Stock Opname')
@section('page-title', 'Stock Opname')

@section('content')
<div class="animate-in">
    <x-page-header
        title="Stock Opname"
        subtitle="Pengadaan dan pendaftaran stok awal barang per gudang">
        <x-slot:actions>
            <a href="{{ route('inventory.stock-opnames.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Daftar Stock Opname
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-list-filter-bar :action="route('inventory.stock-opnames.index')" placeholder="Cari No. Opname, Gudang, Catatan..." :showDateFilter="true">
        <select name="warehouse_id" class="form-control filter-select" onchange="this.form.submit()">
            <option value="">Semua Gudang</option>
            @foreach($warehouses as $wh)
            <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
            @endforeach
        </select>

        <select name="status" class="form-control filter-select" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="waiting_approval" {{ request('status') === 'waiting_approval' ? 'selected' : '' }}>Waiting Approval</option>
            <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
            <option value="revised" {{ request('status') === 'revised' ? 'selected' : '' }}>Perlu Revisi</option>
            <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
        </select>
    </x-list-filter-bar>

    <x-data-table :paginator="$opnames">
        <x-slot:head>
            <tr>
                <x-sortable-header column="opname_number" title="No. Stock Opname" />
                <th>Gudang</th>
                <x-sortable-header column="opname_date" title="Tgl Opname" :isDefault="true" />
                <th>Petugas</th>
                <x-sortable-header column="status" title="Status" align="center" />
                <th class="text-center col-actions">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($opnames as $op)
        <tr>
            <td>
                <a href="{{ route('inventory.stock-opnames.show', $op) }}" style="color:var(--primary); font-weight:600; text-decoration:none;">
                    {{ $op->opname_number }}
                </a>
            </td>
            <td>{{ $op->warehouse->name ?? '-' }}</td>
            <td>{{ $op->opname_date ? $op->opname_date->format('d/m/Y') : '-' }}</td>
            <td>{{ $op->user->name ?? '-' }}</td>
            <td style="text-align:center;">
                <span class="badge {{ $op->status_badge_class }}">
                    {{ $op->status_label }}
                </span>
            </td>
            <td class="col-actions text-center">
                <div style="display:flex; gap:4px; justify-content:center;">
                    <a href="{{ route('inventory.stock-opnames.show', $op) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                    <a href="{{ route('inventory.stock-opnames.pdf', $op) }}" target="_blank" class="btn btn-secondary btn-sm btn-icon" title="{{ $op->isDraft() ? 'Cetak Lembar Hitung (PDF)' : 'Cetak Stock Opname (PDF)' }}">
                        <i class="fa-solid fa-file-pdf"></i>
                    </a>
                    @if($op->canEdit())
                    <a href="{{ route('inventory.stock-opnames.edit', $op) }}" class="btn btn-secondary btn-sm btn-icon" title="Edit Draft">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </a>
                    <form method="POST" action="{{ route('inventory.stock-opnames.destroy', $op) }}" style="display:inline;" onsubmit="return confirm('Hapus draft Stock Opname ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus Draft">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </form>
                    @endif
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" style="text-align:center; padding:48px; color:var(--text-secondary);">
                <i class="fa-solid fa-clipboard-list" style="font-size:32px; margin-bottom:12px; display:block; opacity:0.4;"></i>
                Belum ada data Stock Opname yang sesuai filter
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
