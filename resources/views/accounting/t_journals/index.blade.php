@extends('layouts.app')
@section('title', 'Memorial Jurnal')
@section('page-title', 'Memorial Jurnal')

@section('content')
<div class="animate-in">
    <x-page-header title="Memorial Jurnal" subtitle="Pencatatan jurnal manual double-entry untuk transaksi di luar modul otomatis">
        <x-slot:actions>
            @can('accounting.journals.create')
            <a href="{{ route('accounting.journals.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Buat Memorial Jurnal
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

    <x-list-filter-bar :action="route('accounting.journals.index')" placeholder="Cari No. Entri, Keterangan..." :showDateFilter="true" dateFromParam="date_from" dateToParam="date_to">
        <select name="status" class="form-control filter-select">
            <option value="">Semua Status</option>
            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="posted" {{ request('status') === 'posted' ? 'selected' : '' }}>Posted</option>
        </select>
    </x-list-filter-bar>

    <x-data-table :paginator="$entries">
        <x-slot:head>
            <tr>
                <x-sortable-header column="entry_number" title="No. Entri" />
                <x-sortable-header column="entry_date" title="Tanggal" :isDefault="true" />
                <th style="text-align: right;">Debit / Kredit</th>
                <th>Keterangan Header</th>
                <x-sortable-header column="status" title="Status" align="center" />
                <th class="text-center col-actions">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($entries as $entry)
        <tr>
            <td>
                @can('accounting.journals.view')
                <a href="{{ route('accounting.journals.show', $entry) }}" style="color:var(--primary); font-weight:600; font-family:monospace; text-decoration:none;">
                    {{ $entry->entry_number }}
                </a>
                @endcan
            </td>
            <td>{{ $entry->entry_date ? $entry->entry_date->format('d/m/Y') : '-' }}</td>
            <td style="text-align: right; font-weight: 600; font-family: 'Inter', monospace; color: var(--primary);">
                Rp {{ number_format($entry->total_debit, 0, ',', '.') }}
            </td>
            <td>
                <div class="col-notes" title="{{ $entry->description ?? '-' }}">{{ $entry->description ?? '-' }}</div>
                @if($entry->creator)
                <div style="font-size:11.5px; color:var(--text-secondary); margin-top:2px;">Oleh: {{ $entry->creator->name }}</div>
                @endif
            </td>
            <td style="text-align:center;">
                <span class="badge badge-{{ $entry->status === 'posted' ? 'posted' : 'draft' }}">
                    {{ ucfirst($entry->status) }}
                </span>
            </td>
            <td class="col-actions text-center">
                <div style="display:flex; gap:6px; justify-content:center;">
                    @can('accounting.journals.view')
                    <a href="{{ route('accounting.journals.show', $entry) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail Jurnal">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                    @endcan
                    @if($entry->status === 'draft')
                    @can('accounting.journals.edit')
                    <a href="{{ route('accounting.journals.edit', $entry) }}" class="btn btn-warning btn-sm btn-icon" title="Edit Jurnal">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </a>
                    @endcan
                    @can('accounting.journals.post')
                    <form method="POST" action="{{ route('accounting.journals.post', $entry) }}" style="display:inline;" onsubmit="return confirm('Posting jurnal {{ $entry->entry_number }}?')">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-success btn-sm btn-icon" title="Posting Jurnal">
                            <i class="fa-solid fa-check"></i>
                        </button>
                    </form>
                    @endcan
                    @can('accounting.journals.delete')
                    <form method="POST" action="{{ route('accounting.journals.destroy', $entry) }}" style="display:inline;" onsubmit="return confirm('Hapus jurnal draft {{ $entry->entry_number }}?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus Jurnal Draft">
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
            <td colspan="6" style="text-align:center; padding:48px; color:var(--text-secondary);">
                <i class="fa-solid fa-book-open" style="font-size:32px; margin-bottom:12px; display:block; opacity:0.4;"></i>
                Belum ada entri jurnal akuntansi yang sesuai filter
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
