@extends('layouts.app')
@section('title', 'Detail Gudang — ' . $warehouse->name)
@section('page-title', 'Detail Gudang')

@section('content')
<div class="animate-in">
    <x-page-header
        :title="'Detail Gudang — ' . $warehouse->name"
        subtitle="Tampilan detail informasi gudang (hanya lihat)"
        :back-url="route('master.warehouses.index')"
    />

    <div class="card w-full">
        <div class="card-header">
            <h3>Informasi Gudang</h3>
        </div>
        <div class="card-body">
            <!-- Row 1: 3 Kolom (Kode, Nama Gudang, Status Gudang) -->
            <div class="form-row form-row-3">
                <div class="form-group">
                    <label class="form-label">Kode Gudang</label>
                    <input type="text" value="{{ $warehouse->code }}" class="form-control bg-slate-100 font-bold text-[#0e1b35]" readonly disabled>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Gudang</label>
                    <input type="text" value="{{ $warehouse->name }}" class="form-control bg-slate-50" readonly disabled>
                </div>

                <div class="form-group">
                    <label class="form-label">Status Gudang</label>
                    <select class="form-control bg-slate-50" disabled>
                        <option value="1" {{ $warehouse->is_active ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ !$warehouse->is_active ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <!-- Row 2: Alamat Lengkap Gudang -->
            <div class="form-group mb-0">
                <label class="form-label">Alamat Lengkap Gudang</label>
                <textarea class="form-control bg-slate-50" rows="2" readonly disabled>{{ $warehouse->address ?: '-' }}</textarea>
            </div>
        </div>
    </div>
</div>
@endsection
