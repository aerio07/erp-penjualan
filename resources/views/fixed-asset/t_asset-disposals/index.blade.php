@extends('layouts.app')
@section('title', 'Asset Disposal')
@section('page-title', 'Asset Disposal')

@section('content')
<div class="animate-in">
    <x-page-header title="Asset Disposal" subtitle="Pencatatan penghapusan, afkir, atau penjualan Fixed Asset beserta jurnal pelepasan">
        <x-slot:actions>
            @can('accounting.asset-disposals.create')
            <a href="{{ route('accounting.asset-disposals.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Buat Asset Disposal
            </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-list-filter-bar :action="route('accounting.asset-disposals.index')" placeholder="Cari No. Disposal, Nama/Kode Asset, Alasan...">
        <select name="disposal_type" class="form-control filter-select">
            <option value="">Semua Tipe</option>
            <option value="disposed" {{ request('disposal_type') === 'disposed' ? 'selected' : '' }}>Rusak</option>
            <option value="sold" {{ request('disposal_type') === 'sold' ? 'selected' : '' }}>Dijual</option>
        </select>
        <select name="status" class="form-control filter-select">
            <option value="">Semua Status</option>
            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="posted" {{ request('status') === 'posted' ? 'selected' : '' }}>Posted</option>
        </select>
    </x-list-filter-bar>

    <x-data-table :paginator="$disposals">
        <x-slot:head>
            <tr>
                <th style="width: 50px;">No</th>
                <x-sortable-header column="disposal_number" title="No. Disposal" />
                <x-sortable-header column="disposal_date" title="Tanggal" :isDefault="true" />
                <th>Asset</th>
                <th style="text-align: center;">Tipe</th>
                <x-sortable-header column="book_value" title="Nilai Buku" align="right" />
                <x-sortable-header column="disposal_amount" title="Nilai Jual" align="right" />
                <th style="text-align: right;">Laba / Rugi</th>
                <x-sortable-header column="status" title="Status" align="center" />
                <th class="text-center col-actions">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($disposals as $i => $item)
        <tr>
            <td style="color: var(--text-secondary); font-size: 12px;">{{ $disposals->firstItem() + $i }}</td>
            <td style="font-family: monospace; font-weight: 700;">
                @can('accounting.asset-disposals.view')
                <a href="{{ route('accounting.asset-disposals.show', $item) }}" style="color: var(--primary); text-decoration: none;">
                    {{ $item->disposal_number }}
                </a>
                @endcan
            </td>
            <td>{{ $item->disposal_date ? $item->disposal_date->format('d/m/Y') : '-' }}</td>
            <td>
                <div style="font-weight: 600; color: var(--text-primary);">{{ $item->fixedAsset->name ?? '-' }}</div>
                <div style="font-size: 11.5px; color: var(--text-secondary);">
                    {{ $item->fixedAsset->asset_code ?? '' }}
                    @if($item->fixedAsset?->category)
                        · {{ $item->fixedAsset->category->name }}
                    @endif
                </div>
            </td>
            <td style="text-align: center;">
                <span class="badge {{ $item->disposal_type === 'sold' ? 'badge-primary' : 'badge-secondary' }}">
                    {{ $item->disposal_type === 'sold' ? 'Dijual' : 'Rusak' }}
                </span>
            </td>
            <td style="text-align: right; font-family: monospace;">
                Rp {{ number_format((float) $item->book_value, 0, ',', '.') }}
            </td>
            <td style="text-align: right; font-family: monospace;">
                Rp {{ number_format((float) $item->disposal_amount, 0, ',', '.') }}
            </td>
            <td style="text-align: right; font-family: monospace; font-weight: 700; color: {{ (float) $item->gain_loss < 0 ? 'var(--danger)' : ((float) $item->gain_loss > 0 ? 'var(--success)' : 'var(--text-secondary)') }};">
                {{ (float) $item->gain_loss > 0 ? '+' : '' }}Rp {{ number_format((float) $item->gain_loss, 0, ',', '.') }}
            </td>
            <td style="text-align: center;">
                <span class="badge {{ $item->status_badge_class }}">{{ $item->status_label }}</span>
            </td>
            <td class="col-actions text-center">
                <div style="display: flex; gap: 6px; justify-content: center;">
                    @can('accounting.asset-disposals.view')
                    <a href="{{ route('accounting.asset-disposals.show', $item) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                    @endcan
                    @if($item->isDraft())
                        @can('accounting.asset-disposals.edit')
                        <a href="{{ route('accounting.asset-disposals.edit', $item) }}" class="btn btn-secondary btn-sm btn-icon" title="Edit">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        @endcan
                        @can('accounting.asset-disposals.delete')
                        <form id="form-delete-ad-{{ $item->id }}" method="POST" action="{{ route('accounting.asset-disposals.destroy', $item) }}" style="display:inline;">
                            @csrf @method('DELETE')
                            @can('accounting.asset-disposals.delete')
                            <button type="button" class="btn btn-danger btn-sm btn-icon" title="Hapus"
                                data-confirm-swal="form-delete-ad-{{ $item->id }}"
                                data-swal-title="Hapus Draft Asset Disposal"
                                data-swal-html="Hapus draft Asset Disposal <strong>{{ $item->disposal_number }}</strong>?"
                                data-swal-icon="warning"
                                data-swal-icon-color="#ef4444"
                                data-swal-btn-text="Ya, Hapus"
                                data-swal-btn-icon="fa-solid fa-trash"
                                data-swal-btn-class="btn btn-danger"
                            >
                                <i class="fa-solid fa-trash"></i>
                            </button>
                            @endcan
                        </form>
                        @endcan
                    @endif
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="10" style="text-align: center; padding: 48px; color: var(--text-secondary);">
                <i class="fa-solid fa-ban" style="font-size: 32px; margin-bottom: 12px; display: block; opacity: 0.4;"></i>
                Belum ada data Asset Disposal.
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
