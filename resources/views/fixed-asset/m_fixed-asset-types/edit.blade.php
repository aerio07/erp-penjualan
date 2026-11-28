@extends('layouts.app')
@section('title', 'Edit Tipe Asset - ' . $fixedAssetType->code)
@section('page-title', 'Edit Tipe Asset')

@section('content')
<div class="animate-in">
    <x-page-header
        :title="'Edit Tipe Asset: ' . $fixedAssetType->name"
        subtitle="Perbarui informasi tipe asset dan mapping akun CoA"
        :back-url="route('accounting.fixed-asset-types.index')"
    />

    @if($errors->any())
    <div class="alert alert-danger" style="margin-bottom:20px;">
        <strong><i class="fa-solid fa-triangle-exclamation"></i> Terdapat kesalahan input:</strong>
        <ul style="margin:8px 0 0 16px; padding:0;">
            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
    @endif

    @can('accounting.fixed-asset-types.edit')
    <form method="POST" action="{{ route('accounting.fixed-asset-types.update', $fixedAssetType) }}" novalidate>
        @csrf @method('PUT')

        <div class="card">
            <div class="card-header">
                <h3>Informasi Tipe Asset</h3>
            </div>
            <div class="card-body">
                <div class="form-row form-row-2" style="gap: 16px 24px;">
                    <div class="form-group">
                        <label class="form-label">Kode Tipe <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" name="code" value="{{ old('code', $fixedAssetType->code) }}" class="form-control" maxlength="20" style="text-transform: uppercase; height:42px; {{ $errors->has('code') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                        @error('code')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nama Tipe Asset <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $fixedAssetType->name) }}" class="form-control" style="height:42px; {{ $errors->has('name') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                        @error('name')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Akun Aset (CoA) <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <x-searchable-select
                            name="chart_of_account_id"
                            :options="$assetAccounts"
                            :value="old('chart_of_account_id', $fixedAssetType->chart_of_account_id)"
                            placeholder="-- Pilih Akun Aset (CoA) --"
                            search-placeholder="Cari kode atau nama akun CoA..."
                        />
                        @error('chart_of_account_id')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Akun Akumulasi Penyusutan (CoA)</label>
                        <x-searchable-select
                            name="accumulated_depreciation_account_id"
                            :options="$accumAccounts"
                            :value="old('accumulated_depreciation_account_id', $fixedAssetType->accumulated_depreciation_account_id)"
                            placeholder="-- Opsional / Pilih Akun Akumulasi --"
                            search-placeholder="Cari kode atau nama akun CoA..."
                        />
                        @error('accumulated_depreciation_account_id')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Akun Beban Penyusutan (CoA)</label>
                        <x-searchable-select
                            name="depreciation_expense_account_id"
                            :options="$expenseAccounts"
                            :value="old('depreciation_expense_account_id', $fixedAssetType->depreciation_expense_account_id)"
                            placeholder="-- Opsional / Pilih Akun Beban --"
                            search-placeholder="Cari kode atau nama akun CoA..."
                        />
                        @error('depreciation_expense_account_id')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Status <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="is_active" class="form-control" style="height:42px;">
                            <option value="1" {{ old('is_active', $fixedAssetType->is_active ? '1' : '0') == '1' ? 'selected' : '' }}>Aktif</option>
                            <option value="0" {{ old('is_active', $fixedAssetType->is_active ? '1' : '0') == '0' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 16px; margin-bottom: 0;">
                    <label class="form-label">Catatan</label>
                    <textarea name="description" rows="3" class="form-control">{{ old('description', $fixedAssetType->description) }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 mt-4">
            <a href="{{ route('accounting.fixed-asset-types.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-save"></i> Simpan Perubahan
            </button>
        </div>
    </form>
    @endcan
</div>

@if(count($missingInterfaces ?? []) > 0)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const missingList = @json($missingInterfaces).join(', ');
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'warning',
            title: 'Interface Akuntansi Belum Diatur',
            html: 'Variabel Interface berikut belum di-setting atau belum aktif:<br><strong style="color:#b91c1c;">' + missingList + '</strong><br><br>Silakan atur terlebih dahulu pada menu <b>Interface Akuntansi</b>.',
            confirmButtonColor: '#03193c',
            confirmButtonText: 'Oke',
            allowOutsideClick: false,
            allowEscapeKey: false
        }).then(() => {
            window.location.href = "{{ route('accounting.fixed-asset-types.index') }}";
        });
    } else {
        alert('Variabel Interface Akuntansi belum di-setting: ' + missingList);
        window.location.href = "{{ route('accounting.fixed-asset-types.index') }}";
    }
});
</script>
@endif
@endsection
