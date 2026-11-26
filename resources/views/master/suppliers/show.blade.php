@extends('layouts.app')
@section('title', 'Detail Supplier — ' . $supplier->name)
@section('page-title', 'Detail Supplier')

@section('content')
<div class="animate-in">
    <x-page-header
        :title="'Detail Supplier — ' . $supplier->name"
        subtitle="Tampilan detail informasi supplier (hanya lihat)"
        :back-url="route('master.suppliers.index')"
    />

    <div class="card w-full">
        <div class="card-header">
            <h3>Informasi Supplier</h3>
        </div>
        <div class="card-body">
            <!-- Row 1: 4 Kolom (Kode, Nama, CP, Payment Term) -->
            <div class="form-row form-row-4">
                <div class="form-group">
                    <label class="form-label">Kode Supplier</label>
                    <input type="text" value="{{ $supplier->code }}" class="form-control bg-slate-100 font-bold text-[#0e1b35]" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Supplier</label>
                    <input type="text" value="{{ $supplier->name }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Contact Person</label>
                    <input type="text" value="{{ $supplier->contact_person ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Payment Term</label>
                    <input type="text" value="{{ $supplier->payment_term ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
            </div>

            <!-- Row 2: 3 Kolom (Telepon, Email, Status Supplier) -->
            <div class="form-row form-row-3">
                <div class="form-group">
                    <label class="form-label">No. Telepon / WA</label>
                    <input type="text" value="{{ $supplier->phone ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="text" value="{{ $supplier->email ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Status Supplier</label>
                    <select class="form-control bg-slate-50" disabled>
                        <option value="1" {{ $supplier->is_active ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ !$supplier->is_active ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <!-- Informasi Identitas & Perpajakan -->
            <div class="p-4 rounded-lg border border-border-light bg-[#FAF9FF] mb-5 w-full">
                <div class="flex items-center gap-2 mb-3">
                    <span class="text-sm font-bold text-[#0e1b35] font-sans">Informasi Identitas &amp; Perpajakan</span>
                </div>
                <div class="form-row form-row-2 mb-0">
                    <div class="form-group mb-0">
                        <label class="form-label">Nomor KTP / NIK</label>
                        <input type="text" value="{{ $supplier->ktp_number ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">Nomor NPWP</label>
                        <input type="text" value="{{ $supplier->npwp ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                    </div>
                </div>
                @if($supplier->tax_document)
                <div class="mt-3 pt-3 border-t border-border-light">
                    <div class="text-xs font-bold text-[#0e1b35] uppercase mb-1">Dokumen KTP/NIK atau NPWP</div>
                    <a href="{{ Storage::url($supplier->tax_document) }}" target="_blank" class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-blue-50 text-blue-700 hover:bg-blue-100 rounded text-xs font-semibold transition-colors">
                        <i class="fa-solid fa-file-pdf text-sm"></i>
                        <span>Lihat Dokumen</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px] ml-0.5"></i>
                    </a>
                </div>
                @endif
            </div>

            <!-- Alamat Lengkap Supplier -->
            <div class="form-group mb-5">
                <label class="form-label">Alamat Lengkap Supplier</label>
                <textarea class="form-control bg-slate-50" rows="2" readonly disabled>{{ $supplier->address ?: '-' }}</textarea>
            </div>

            <!-- Informasi Rekening Bank -->
            <div class="p-4 rounded-lg border border-border-light bg-[#FAF9FF] w-full">
                <div class="flex items-center gap-2 mb-3">
                    <span class="text-sm font-bold text-[#0e1b35] font-sans">Informasi Rekening Bank</span>
                </div>
                <div class="form-row form-row-3 mb-0">
                    <div class="form-group mb-0">
                        <label class="form-label">Nama Bank</label>
                        <input type="text" value="{{ $supplier->bank_name ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">Nomor Rekening</label>
                        <input type="text" value="{{ $supplier->bank_account_number ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">Nama Pemilik Rekening</label>
                        <input type="text" value="{{ $supplier->bank_account_holder ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
