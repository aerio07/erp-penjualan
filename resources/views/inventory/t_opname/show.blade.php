@extends('layouts.app')
@section('title', 'Detail Opname - ' . $opname->opname_number)
@section('page-title', 'Detail Stock Opname')

@section('content')
<div class="animate-in">
    @if($opname->status === 'draft')
    @can('inventory.opname.complete')
    <form id="form-complete-opname" method="POST" action="{{ route('inventory.opname.complete', $opname) }}" style="display:none;">
        @csrf @method('PATCH')
    </form>
    @endcan
    @endif

    <x-page-header 
        :title="$opname->opname_number"
        :back-url="route('inventory.opname.index')"
    >
        <x-slot:subtitle>
            Gudang: <strong>{{ $opname->warehouse->name ?? '-' }}</strong> &bull; Tgl Opname: {{ $opname->opname_date->format('d/m/Y') }}
        </x-slot:subtitle>
        @if($opname->status === 'draft')
        <x-slot:actions>
            @can('inventory.opname.complete')
            <button type="button" class="btn btn-success"
                data-confirm-swal="form-complete-opname"
                data-swal-title="Selesaikan Stock Opname"
                data-swal-html="Selesaikan opname <strong>{{ $opname->opname_number }}</strong> dan sesuaikan stok otomatis di sistem?<br><span style='font-size:12.5px; color:#64748b;'>Jurnal penyesuaian stok akan otomatis diterbitkan.</span>"
                data-swal-icon="question"
                data-swal-icon-color="#16a34a"
                data-swal-btn-text="Ya, Selesaikan Opname"
                data-swal-btn-icon="fa-solid fa-check"
                data-swal-btn-class="btn btn-success"
            >
                <i class="fa-solid fa-check"></i> Selesaikan Opname & Penyesuaian Stok
            </button>
            @endcan
        </x-slot:actions>
        @endif
    </x-page-header>

    <div class="grid grid-3" style="margin-bottom:20px;">
        <div class="card" style="grid-column:span 2;">
            <div class="card-header">
                <h3>Informasi Stock Opname</h3>
                <span class="badge badge-{{ $opname->status === 'completed' ? 'done' : 'pending' }}">
                    {{ ucfirst($opname->status) }}
                </span>
            </div>
            <div class="card-body">
                <div class="form-row form-row-2">
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Gudang</div>
                        <div style="font-weight:600;">{{ $opname->warehouse->name ?? '-' }}</div>
                    </div>
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary); margin-bottom:4px;">Petugas Hitung</div>
                        <div style="font-weight:600;">{{ $opname->user->name ?? '-' }}</div>
                    </div>
                </div>

                @if($opname->notes)
                <div style="margin-top:16px; padding:12px; background:#f8fafc; border-radius:10px; font-size:13.5px; color:var(--text-secondary);">
                    <i class="fa-solid fa-note-sticky" style="margin-right:6px;"></i> {{ $opname->notes }}
                </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3>Statistik Selisih</h3></div>
            <div class="card-body">
                <div style="display:flex; flex-direction:column; gap:12px;">
                    <div>
                        <div style="font-size:12px; color:var(--text-secondary);">Jumlah Produk Ber-selisih</div>
                        <div style="font-size:24px; font-weight:700; color:var(--warning);">
                            {{ $opname->items->where('difference', '!=', 0)->count() }} produk
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Table Items --}}
    <div class="card">
        <div class="card-header"><h3>Hasil Perhitungan Fisik</h3></div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Produk</th>
                        <th style="text-align:right;">Stok Sistem</th>
                        <th style="text-align:right;">Stok Fisik</th>
                        <th style="text-align:right;">Selisih</th>
                        <th>Alasan & Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($opname->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <div style="font-weight:600;">{{ $item->product->name ?? '-' }}</div>
                            <div style="font-size:12px; color:var(--text-secondary);">{{ $item->product->sku ?? '-' }}</div>
                        </td>
                        <td style="text-align:right;">{{ number_format($item->system_qty) }}</td>
                        <td style="text-align:right; font-weight:600;">{{ number_format($item->physical_qty) }}</td>
                        <td style="text-align:right; font-weight:700; color:{{ $item->difference < 0 ? 'var(--danger)' : ($item->difference > 0 ? 'var(--success)' : 'var(--text-primary)') }};">
                            {{ $item->difference > 0 ? '+'.$item->difference : $item->difference }}
                        </td>
                        <td>
                            @if($item->difference !== 0)
                                <div style="font-weight:600; color:var(--primary);">
                                    <i class="fa-solid fa-tag" style="font-size:11px;"></i> {{ $item->reason_label }}
                                </div>
                                @if($item->adjustment_note)
                                    <div style="font-size:12px; color:var(--text-secondary); margin-top:2px;">
                                        {{ $item->adjustment_note }}
                                    </div>
                                @endif
                            @else
                                <span style="color:var(--text-secondary); font-size:12.5px;">- Cocok -</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
