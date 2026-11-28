@extends('layouts.app')
@section('title', 'Asset Confirmation')
@section('page-title', 'Asset Confirmation')

@section('content')
<div class="animate-in">
    <x-page-header title="Asset Confirmation" subtitle="Konfirmasi perolehan, nilai, dan masa manfaat Fixed Asset dari faktur pembelian">
        <x-slot:actions>
            @can('accounting.asset-confirmations.create')
            <a href="{{ route('accounting.asset-confirmations.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Buat Konfirmasi Asset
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

    <x-list-filter-bar :action="route('accounting.asset-confirmations.index')" placeholder="Cari No. Konfirmasi, Nama/Kode Asset, Faktur...">
        <select name="status" class="form-control filter-select">
            <option value="">Semua Status</option>
            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Dikonfirmasi</option>
            <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
        </select>
    </x-list-filter-bar>

    <x-data-table :paginator="$confirmations">
        <x-slot:head>
            <tr>
                <th style="width: 50px;">No</th>
                <x-sortable-header column="confirmation_number" title="No. Konfirmasi" />
                <x-sortable-header column="confirmation_date" title="Tanggal" :isDefault="true" />
                <th>Asset</th>
                <th>Ref. Faktur Pembelian</th>
                <x-sortable-header column="acquisition_cost" title="Harga Perolehan" align="right" />
                <th style="text-align: center;">Masa Manfaat</th>
                <x-sortable-header column="status" title="Status" align="center" />
                <th class="text-center col-actions">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse($confirmations as $i => $item)
        <tr>
            <td style="color: var(--text-secondary); font-size: 12px;">{{ $confirmations->firstItem() + $i }}</td>
            <td style="font-family: monospace; font-weight: 700;">
                @can('accounting.asset-confirmations.view')
                <a href="{{ route('accounting.asset-confirmations.show', $item) }}" style="color: var(--primary); text-decoration: none;">
                    {{ $item->confirmation_number }}
                </a>
                @endcan
            </td>
            <td>{{ $item->confirmation_date ? $item->confirmation_date->format('d/m/Y') : '-' }}</td>
            <td>
                <div style="font-weight: 600; color: var(--text-primary);">{{ $item->fixedAsset->name ?? '-' }}</div>
                <div style="font-size: 11.5px; color: var(--text-secondary);">
                    {{ $item->fixedAsset->asset_code ?? '' }}
                    @if($item->fixedAsset?->category)
                        · {{ $item->fixedAsset->category->name }}
                    @endif
                </div>
            </td>
            <td>
                @if($item->purchaseInvoice)
                    @can('purchase.invoices.view')
                    <a href="{{ route('purchase.invoices.show', $item->purchaseInvoice) }}" style="color: var(--primary); font-weight: 600; text-decoration: none;">
                        {{ $item->purchaseInvoice->invoice_number }}
                    </a>
                    @endcan
                @else
                    <span style="color: var(--text-secondary);">Manual</span>
                @endif
            </td>
            <td style="text-align: right; font-weight: 600; font-family: 'Inter', monospace; color: var(--primary);">
                Rp {{ number_format((float) $item->acquisition_cost, 0, ',', '.') }}
            </td>
            <td style="text-align: center;">{{ $item->useful_life_months }} bulan</td>
            <td style="text-align: center;">
                <span class="badge {{ $item->status_badge_class }}">{{ $item->status_label }}</span>
            </td>
            <td class="col-actions text-center">
                <div style="display: flex; gap: 6px; justify-content: center;">
                    @can('accounting.asset-confirmations.view')
                    <a href="{{ route('accounting.asset-confirmations.show', $item) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Detail">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                    @endcan
                    @if($item->isDraft())
                        @can('accounting.asset-confirmations.edit')
                        <a href="{{ route('accounting.asset-confirmations.edit', $item) }}" class="btn btn-secondary btn-sm btn-icon" title="Edit">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        @endcan
                        @can('accounting.asset-confirmations.delete')
                        <form id="form-delete-ac-{{ $item->id }}" method="POST" action="{{ route('accounting.asset-confirmations.destroy', $item) }}" style="display:inline;">
                            @csrf @method('DELETE')
                            @can('accounting.asset-confirmations.delete')
                            <button type="button" class="btn btn-danger btn-sm btn-icon" title="Hapus"
                                data-confirm-swal="form-delete-ac-{{ $item->id }}"
                                data-swal-title="Hapus Draft Asset Confirmation"
                                data-swal-html="Hapus draft Asset Confirmation <strong>{{ $item->confirmation_number }}</strong>?"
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
            <td colspan="9" style="text-align: center; padding: 48px; color: var(--text-secondary);">
                <i class="fa-solid fa-clipboard-check" style="font-size: 32px; margin-bottom: 12px; display: block; opacity: 0.4;"></i>
                Belum ada data Asset Confirmation yang sesuai filter.
            </td>
        </tr>
        @endforelse
    </x-data-table>
</div>
@endsection
