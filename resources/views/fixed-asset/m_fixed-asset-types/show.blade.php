@extends('layouts.app')
@section('title', 'Detail Tipe Asset - ' . $fixedAssetType->name)
@section('page-title', 'Detail Tipe Asset')

@section('content')
<div class="animate-in">
    <x-detail-header
        :title="$fixedAssetType->name"
        :subtitle="'Master Tipe Asset • Kode: ' . $fixedAssetType->code"
        :badge-text="$fixedAssetType->is_active ? 'Aktif' : 'Nonaktif'"
        :badge-class="$fixedAssetType->is_active ? 'badge-confirmed' : 'badge-cancelled'"
        :back-url="route('accounting.fixed-asset-types.index')"
    />

    <div class="card">
        <div class="card-header">
            <h3>Informasi Tipe Asset</h3>
        </div>
        <div class="card-body">
            <div class="form-row form-row-2" style="gap: 16px 24px;">
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Kode Tipe</div>
                    <div style="font-weight:700; font-family:monospace; font-size:15px; color:var(--primary);">{{ $fixedAssetType->code }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Nama Tipe Asset</div>
                    <div style="font-weight:700; font-size:14px;">{{ $fixedAssetType->name }}</div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Akun Aset (CoA)</div>
                    <div style="font-weight:600;">
                        @if($fixedAssetType->account)
                            [{{ $fixedAssetType->account->code }}] {{ $fixedAssetType->account->name }}
                        @else
                            -
                        @endif
                    </div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Jumlah Asset Terdaftar</div>
                    <div><span class="badge badge-secondary">{{ $fixedAssetType->fixed_assets_count }} Unit</span></div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Akun Akumulasi Penyusutan (CoA)</div>
                    <div>
                        @if($fixedAssetType->accumulatedDepreciationAccount)
                            [{{ $fixedAssetType->accumulatedDepreciationAccount->code }}] {{ $fixedAssetType->accumulatedDepreciationAccount->name }}
                        @else
                            -
                        @endif
                    </div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Akun Beban Penyusutan (CoA)</div>
                    <div>
                        @if($fixedAssetType->depreciationExpenseAccount)
                            [{{ $fixedAssetType->depreciationExpenseAccount->code }}] {{ $fixedAssetType->depreciationExpenseAccount->name }}
                        @else
                            -
                        @endif
                    </div>
                </div>
                <div>
                    <div style="font-size:12px; color:var(--text-secondary); margin-bottom:2px;">Catatan</div>
                    <div style="white-space: pre-line;">{{ $fixedAssetType->description ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
