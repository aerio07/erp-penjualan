@extends('layouts.app')
@section('title', 'Detail Kategori — ' . $category->name)
@section('page-title', 'Detail Kategori Produk')

@section('content')
<div class="animate-in">
    <x-page-header
        :title="'Detail Kategori — ' . $category->name"
        subtitle="Tampilan detail informasi kategori produk (hanya lihat)"
        :back-url="route('master.categories.index')"
    />

    <div class="card w-full">
        <div class="card-header">
            <h3>Informasi Kategori</h3>
        </div>
        <div class="card-body">
            <!-- Row 1: 3 Kolom (Kode, Nama Kategori, Status Kategori) -->
            <div class="form-row form-row-3">
                <div class="form-group">
                    <label class="form-label">Kode Kategori</label>
                    <input type="text" value="{{ $category->code }}" class="form-control bg-slate-100 font-bold text-[#0e1b35]" readonly disabled>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Kategori</label>
                    <input type="text" value="{{ $category->name }}" class="form-control bg-slate-50" readonly disabled>
                </div>

                <div class="form-group">
                    <label class="form-label">Status Kategori</label>
                    <select class="form-control bg-slate-50" disabled>
                        <option value="1" {{ $category->is_active ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ !$category->is_active ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <!-- Row 2: Deskripsi Kategori -->
            <div class="form-group mb-0">
                <label class="form-label">Deskripsi / Keterangan</label>
                <textarea class="form-control bg-slate-50" rows="2" readonly disabled>{{ $category->description ?: '-' }}</textarea>
            </div>
        </div>
    </div>
</div>
@endsection
