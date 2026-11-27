@extends('layouts.app')
@section('title', 'Detail Asset Confirmation - ' . $assetConfirmation->confirmation_number)
@section('page-title', 'Detail Asset Confirmation')

@section('content')
<div class="animate-in">
    <x-detail-header
        :title="$assetConfirmation->confirmation_number"
        :subtitle="'Asset Confirmation • ' . ($assetConfirmation->confirmation_date ? $assetConfirmation->confirmation_date->format('d/m/Y') : '-')"
        :badge-text="$assetConfirmation->status_label"
        :badge-class="$assetConfirmation->status_badge_class"
        :back-url="route('accounting.asset-confirmations.index')"
    >
        @if($assetConfirmation->isDraft())
        <x-slot:actions>
            <form id="form-confirm-ac" method="POST" action="{{ route('accounting.asset-confirmations.confirm', $assetConfirmation) }}">
                @csrf
                @method('PATCH')
                <button type="button" class="btn btn-primary"
                    data-confirm-swal="form-confirm-ac"
                    data-swal-title="Konfirmasi Asset"
                    data-swal-html="Konfirmasi <strong>{{ $assetConfirmation->confirmation_number }}</strong>?<br><span style='font-size:12.5px; color:#64748b;'>Data tanggal perolehan, harga perolehan, dan masa manfaat akan diperbarui ke Master Asset serta jadwal penyusutan akan dibuat.</span>"
                    data-swal-icon="question"
                    data-swal-icon-color="#2563eb"
                    data-swal-btn-text="Ya, Konfirmasi"
                    data-swal-btn-icon="fa-solid fa-check"
                    data-swal-btn-class="btn btn-primary"
                >
                    <i class="fa-solid fa-check"></i> Konfirmasi Asset
                </button>
            </form>
        </x-slot:actions>
        @endif
    </x-detail-header>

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

    <div class="card">
        <div class="card-header">
            <h3>Informasi Konfirmasi Asset</h3>
        </div>
        <div class="card-body">
            <div class="form-row form-row-2" style="gap: 16px 24px;">
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Master Asset</div>
                    <div style="font-weight:700; font-size:15px;">
                        <a href="{{ route('accounting.fixed-assets.show', $assetConfirmation->fixedAsset) }}" style="color:var(--primary); text-decoration:none;">
                            [{{ $assetConfirmation->fixedAsset->asset_code ?? '-' }}] {{ $assetConfirmation->fixedAsset->name ?? '-' }}
                        </a>
                    </div>
                    <div style="font-size:12px; color:var(--text-secondary);">
                        Tipe Asset: {{ $assetConfirmation->fixedAsset?->category?->name ?? '-' }}
                        @if($assetConfirmation->fixedAsset?->category?->account)
                            · CoA [{{ $assetConfirmation->fixedAsset->category->account->code }}] {{ $assetConfirmation->fixedAsset->category->account->name }}
                        @endif
                    </div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Referensi Faktur Pembelian</div>
                    @if($assetConfirmation->purchaseInvoice)
                        <div style="font-weight:600;">
                            <a href="{{ route('purchase.invoices.show', $assetConfirmation->purchaseInvoice) }}" style="color:var(--primary); text-decoration:none;">
                                {{ $assetConfirmation->purchaseInvoice->invoice_number }}
                            </a>
                        </div>
                        <div style="font-size:12px; color:var(--text-secondary);">
                            Supplier: {{ $assetConfirmation->purchaseInvoice->purchaseOrder?->supplier?->name ?? '-' }}
                        </div>
                    @else
                        <div>Manual (Tanpa Referensi Faktur)</div>
                    @endif
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Tanggal Perolehan / Konfirmasi</div>
                    <div style="font-weight:600;">{{ $assetConfirmation->confirmation_date ? $assetConfirmation->confirmation_date->format('d/m/Y') : '-' }}</div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Harga Perolehan</div>
                    <div style="font-weight:700; font-size:16px; color:var(--primary);">
                        Rp {{ number_format((float) $assetConfirmation->acquisition_cost, 0, ',', '.') }}
                    </div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Nilai Residu</div>
                    <div style="font-weight:600;">Rp {{ number_format((float) $assetConfirmation->salvage_value, 0, ',', '.') }}</div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Masa Manfaat & Metode Penyusutan</div>
                    <div style="font-weight:600;">{{ $assetConfirmation->useful_life_months }} bulan · {{ $assetConfirmation->depreciation_method_label }}</div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Lokasi Penempatan</div>
                    <div style="font-weight:600;">{{ $assetConfirmation->location ?: '-' }}</div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Nomor Seri</div>
                    <div style="font-weight:600;">{{ $assetConfirmation->serial_number ?: '-' }}</div>
                </div>

                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Dibuat Oleh</div>
                    <div style="font-weight:600;">{{ $assetConfirmation->creator->name ?? '-' }}</div>
                </div>

                @if($assetConfirmation->isConfirmed())
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Dikonfirmasi Oleh</div>
                    <div style="font-weight:600;">
                        {{ $assetConfirmation->confirmer->name ?? '-' }}
                        @if($assetConfirmation->confirmed_at)
                            ({{ $assetConfirmation->confirmed_at->format('d/m/Y H:i') }})
                        @endif
                    </div>
                </div>
                @endif

                <div style="grid-column: 1 / -1;">
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Catatan</div>
                    <div style="white-space: pre-line;">{{ $assetConfirmation->notes ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    @if($assetConfirmation->isConfirmed())
    <div class="card" style="margin-top: 20px;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <div>
                <h3>Jadwal Penyusutan Asset</h3>
                <div style="font-size:12px; color:var(--text-secondary); margin-top:2px;">
                    Metode: <strong>{{ $assetConfirmation->depreciation_method_label }}</strong>
                    · Nilai Disusutkan: <strong>Rp {{ number_format(max(0, (float)$assetConfirmation->acquisition_cost - (float)$assetConfirmation->salvage_value), 0, ',', '.') }}</strong>
                    ({{ $assetConfirmation->useful_life_months }} bulan)
                </div>
            </div>
        </div>
        <div class="card-body" style="padding:0;">
            @if($assetConfirmation->depreciation_method === 'none')
                <div style="padding: 32px; text-align:center; color:var(--text-secondary);">
                    Asset ini diset <strong>Tidak Disusutkan</strong>, sehingga tidak memiliki jadwal penyusutan.
                </div>
            @elseif($assetConfirmation->depreciationSchedules->isEmpty())
                <div style="padding: 32px; text-align:center; color:var(--text-secondary);">
                    Tidak ada jadwal penyusutan (masa manfaat 0 atau harga perolehan tidak melebihi nilai residu).
                </div>
            @else
                <div class="table-responsive">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th style="width: 55px; text-align:center;">No</th>
                                <th>Tanggal Penyusutan</th>
                                <th style="text-align:right;">Nilai Buku Awal</th>
                                <th style="text-align:right;">Beban Penyusutan</th>
                                <th style="text-align:right;">Akumulasi Penyusutan</th>
                                <th style="text-align:right;">Nilai Buku Akhir</th>
                                <th style="text-align:center;">Status</th>
                                <th style="text-align:center; width: 150px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assetConfirmation->depreciationSchedules as $row)
                            <tr>
                                <td style="text-align:center; color:var(--text-secondary);">{{ $row->period_number }}</td>
                                <td>{{ $row->depreciation_date ? $row->depreciation_date->format('d/m/Y') : '-' }}</td>
                                <td style="text-align:right; font-family:monospace;">Rp {{ number_format((float)$row->book_value_before, 0, ',', '.') }}</td>
                                <td style="text-align:right; font-family:monospace; font-weight:700; color:var(--primary);">Rp {{ number_format((float)$row->depreciation_expense, 0, ',', '.') }}</td>
                                <td style="text-align:right; font-family:monospace;">Rp {{ number_format((float)$row->accumulated_depreciation, 0, ',', '.') }}</td>
                                <td style="text-align:right; font-family:monospace; font-weight:600;">Rp {{ number_format((float)$row->book_value_after, 0, ',', '.') }}</td>
                                <td style="text-align:center;">
                                    <span class="badge {{ $row->status_badge_class }}">{{ $row->status_label }}</span>
                                </td>
                                <td style="text-align:center;">
                                    @if($row->isPending() && (float)$row->depreciation_expense > 0)
                                        <form id="form-post-dep-{{ $row->id }}" method="POST" action="{{ route('accounting.asset-depreciations.post', $row) }}" style="display:inline;">
                                            @csrf
                                            @method('PATCH')
                                            <button type="button" class="btn btn-primary btn-sm"
                                                data-confirm-swal="form-post-dep-{{ $row->id }}"
                                                data-swal-title="Posting Jurnal Penyusutan"
                                                data-swal-html="Posting jurnal penyusutan bulan ke-<strong>{{ $row->period_number }}</strong> sebesar <strong>Rp {{ number_format((float)$row->depreciation_expense, 0, ',', '.') }}</strong>?"
                                                data-swal-icon="question"
                                                data-swal-icon-color="#2563eb"
                                                data-swal-btn-text="Ya, Posting Jurnal"
                                                data-swal-btn-icon="fa-solid fa-check"
                                                data-swal-btn-class="btn btn-primary"
                                            >
                                                <i class="fa-solid fa-check"></i> Post Jurnal
                                            </button>
                                        </form>
                                    @elseif($row->isPosted() && $row->journal_entry_id)
                                        <a href="{{ route('accounting.journals.show', $row->journal_entry_id) }}" class="btn btn-secondary btn-sm">
                                            <i class="fa-solid fa-eye"></i> Lihat Jurnal
                                        </a>
                                    @else
                                        <span style="color:var(--text-secondary); font-size:12px;">-</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    @endif
</div>
@endsection
