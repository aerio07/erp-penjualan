@extends('layouts.app')
@section('title', 'Tambah Master Asset')
@section('page-title', 'Tambah Master Asset')

@section('content')
@php
    $typeOptions = $types->map(fn ($t) => [
        'value' => (string) $t->id,
        'label' => $t->name,
    ])->values()->all();
@endphp
<div class="animate-in">
    <x-page-header
        title="Tambah Master Asset"
        subtitle="Daftarkan data master asset baru berdasarkan Tipe Asset"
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

    @can('accounting.fixed-assets.create')
    <form method="POST" action="{{ route('accounting.fixed-assets.store') }}" enctype="multipart/form-data" novalidate>
        @csrf

        <div class="card">
            <div class="card-header">
                <h3>Informasi Master Asset</h3>
            </div>
            <div class="card-body">
                <div class="form-row form-row-2" style="gap: 16px 24px;">
                    <div class="form-group">
                        <label class="form-label">Kode Asset <span style="font-size:11px; color:var(--text-secondary); font-weight:400;">(Otomatis sesuai Tipe Asset)</span></label>
                        <input type="text" class="form-control" value="[Auto Generated]" readonly disabled style="background:#f1f5f9; color:#64748b; font-weight:600; cursor:not-allowed; height:42px;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tipe Asset <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <x-searchable-select
                            name="category_id"
                            :options="$typeOptions"
                            :value="old('category_id')"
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
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="Contoh: Laptop Lenovo ThinkPad / Toyota Avanza" style="height:42px; {{ $errors->has('name') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                        @error('name')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Status <span style="color:#ef4444; font-weight:700;">*</span></label>
                        <select name="status" class="form-control" style="height:42px; {{ $errors->has('status') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}">
                            <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Aktif</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                        @error('status')
                            <div style="color:#ef4444; font-size:12px; font-weight:600; margin-top:4px; display:flex; align-items:center; gap:4px;">
                                <i class="fa-solid fa-circle-exclamation"></i> {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-group" x-data="{ fileName: '', fileUrl: '' }">
                        <label class="form-label">Upload Foto Asset</label>
                        <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="form-control" style="height:42px; padding: 6px 12px; {{ $errors->has('photo') ? 'border-color:#ef4444 !important; background-color:#fff5f5;' : '' }}"
                               @change="
                                   const f = $event.target.files[0];
                                   if (f) {
                                       fileName = f.name;
                                       fileUrl = URL.createObjectURL(f);
                                   } else {
                                       fileName = '';
                                       fileUrl = '';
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
                        <textarea name="notes" rows="3" class="form-control" placeholder="Catatan / spesifikasi singkat asset...">{{ old('notes') }}</textarea>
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
                <i class="fa-solid fa-save"></i> Simpan Master Asset
            </button>
        </div>
    </form>
    @endcan
</div>
@endsection
