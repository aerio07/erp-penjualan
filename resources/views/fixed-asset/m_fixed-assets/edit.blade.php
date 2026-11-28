@extends('layouts.app')
@section('title', 'Edit Master Asset - ' . $fixedAsset->asset_code)
@section('page-title', 'Edit Master Asset')

@section('content')
@php
    $typeOptions = $types->map(fn ($t) => [
        'value' => (string) $t->id,
        'label' => $t->name,
    ])->values()->all();
@endphp
<div class="animate-in">
    <x-page-header
        :title="'Edit Master Asset: ' . $fixedAsset->asset_code"
        subtitle="Perbarui data master asset"
        :back-url="route('accounting.fixed-assets.index')"
    />

    @if($errors->any())
    <div class="alert alert-danger" style="margin-bottom:20px;">
        <strong><i class="fa-solid fa-triangle-exclamation"></i> Terdapat kesalahan input:</strong>
        <ul style="margin:8px 0 0 16px; padding:0;">
            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
    @endif

    @can('accounting.fixed-assets.edit')
    <form method="POST" action="{{ route('accounting.fixed-assets.update', $fixedAsset) }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')

        <div class="card">
            <div class="card-header">
                <h3>Informasi Master Asset</h3>
            </div>
            <div class="card-body">
                <div class="form-row form-row-2" style="gap: 16px 24px;">
                    <div class="form-group">
                        <label class="form-label">Kode Asset <span style="font-size:11px; color:var(--text-secondary); font-weight:400;">(Terkunci)</span></label>
                        <input type="text" class="form-control" value="{{ $fixedAsset->asset_code }}" readonly disabled style="background:#f1f5f9; font-weight:700; color:var(--primary); cursor:not-allowed; height:42px;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tipe Asset <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <x-searchable-select
                            name="category_id"
                            :options="$typeOptions"
                            :value="old('category_id', $fixedAsset->category_id)"
                            placeholder="-- Pilih Tipe Asset --"
                            search-placeholder="Cari nama tipe asset..."
                        />
                        @error('category_id')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nama Asset <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $fixedAsset->name) }}" class="form-control" style="height:42px; {{ $errors->has('name') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                        @error('name')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Status <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="status" class="form-control" style="height:42px; {{ $errors->has('status') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                            <option value="active" {{ old('status', $fixedAsset->status) === 'active' ? 'selected' : '' }}>Aktif</option>
                            <option value="inactive" {{ old('status', $fixedAsset->status) === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                        @error('status')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-group" x-data="{ fileName: '{{ $fixedAsset->photo_path ? basename($fixedAsset->photo_path) : '' }}', fileUrl: '{{ $fixedAsset->photo_path ? Storage::url($fixedAsset->photo_path) : '' }}' }">
                        <label class="form-label">Upload Foto Asset</label>
                        <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="form-control" style="height:42px; padding: 6px 12px; {{ $errors->has('photo') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}"
                               @change="
                                   const f = $event.target.files[0];
                                   if (f) {
                                       fileName = f.name;
                                       fileUrl = URL.createObjectURL(f);
                                   }
                               ">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:4px;">
                            <span style="font-size:11px; color:var(--text-secondary);">JPG, PNG, WEBP maks 3MB</span>
                            <template x-if="fileUrl">
                                <a :href="fileUrl" target="_blank" style="color:var(--primary); font-size:12px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:4px;">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat File (<span x-text="fileName"></span>)
                                </a>
                            </template>
                        </div>
                        @error('photo')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" rows="3" class="form-control">{{ old('notes', $fixedAsset->notes) }}</textarea>
                        @error('notes')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 mt-4">
            <a href="{{ route('accounting.fixed-assets.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-save"></i> Simpan Perubahan
            </button>
        </div>
    </form>
    @endcan
</div>
@endsection
