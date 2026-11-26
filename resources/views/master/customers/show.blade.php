@extends('layouts.app')
@section('title', 'Detail Customer — ' . $customer->name)
@section('page-title', 'Detail Customer')

@section('content')
<div class="animate-in">
    <x-page-header
        :title="'Detail Customer — ' . $customer->name"
        subtitle="Tampilan detail informasi customer (hanya lihat)"
        :back-url="route('master.customers.index')"
    />

    <div class="card w-full">
        <div class="card-header">
            <h3>Informasi Customer</h3>
        </div>
        <div class="card-body">
            <!-- Row 1: 4 Kolom (Kode, Nama, CP, Payment Term) -->
            <div class="form-row form-row-4">
                <div class="form-group">
                    <label class="form-label">Kode Customer</label>
                    <input type="text" value="{{ $customer->code }}" class="form-control bg-slate-100 font-bold text-[#0e1b35]" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Customer</label>
                    <input type="text" value="{{ $customer->name }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Contact Person</label>
                    <input type="text" value="{{ $customer->contact_person ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Payment Term</label>
                    <input type="text" value="{{ $customer->payment_term ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
            </div>

            <!-- Row 2: 4 Kolom (Telepon, Email, Credit Limit, Sales PIC) -->
            <div class="form-row form-row-4">
                <div class="form-group">
                    <label class="form-label">No. Telepon / WA</label>
                    <input type="text" value="{{ $customer->phone ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="text" value="{{ $customer->email ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Credit Limit (Rp)</label>
                    <input type="text" value="{{ $customer->credit_limit !== null ? number_format($customer->credit_limit, 0, ',', '.') : '0' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Sales PIC</label>
                    <input type="text" value="{{ $customer->salesPerson->name ?? '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
            </div>

            <!-- Informasi Perpajakan & Identitas -->
            <div class="p-4 rounded-lg border border-border-light bg-[#FAF9FF] mb-5 w-full">
                <div class="flex items-center gap-2 mb-3">
                    <span class="text-sm font-bold text-[#0e1b35] font-sans">Informasi Perpajakan &amp; Identitas</span>
                </div>
                <div class="form-row form-row-3 mb-0">
                    <div class="form-group mb-0">
                        <label class="form-label">Tipe Customer</label>
                        <input type="text" value="{{ $customer->tax_type === 'pkp' ? 'PKP (Pengusaha Kena Pajak / Badan)' : 'Non-PKP (Perorangan)' }}" class="form-control bg-slate-50" readonly disabled>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">Nomor NPWP</label>
                        <input type="text" value="{{ $customer->npwp ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">NIK (Nomor KTP)</label>
                        <input type="text" value="{{ $customer->nik ?: '-' }}" class="form-control bg-slate-50" readonly disabled>
                    </div>
                </div>
                @if($customer->tax_document)
                <div class="mt-3 pt-3 border-t border-border-light">
                    <div class="text-xs font-bold text-[#0e1b35] uppercase mb-1">Dokumen NPWP / NIK (KTP)</div>
                    <a href="{{ Storage::url($customer->tax_document) }}" target="_blank" class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-blue-50 text-blue-700 hover:bg-blue-100 rounded text-xs font-semibold transition-colors">
                        <i class="fa-solid fa-file-pdf text-sm"></i>
                        <span>Lihat Dokumen</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px] ml-0.5"></i>
                    </a>
                </div>
                @endif
            </div>

            <!-- Alamat Lengkap Customer -->
            <div class="form-group mb-5">
                <label class="form-label">Alamat Lengkap Customer</label>
                <textarea class="form-control bg-slate-50" rows="2" readonly disabled>{{ $customer->address ?: '-' }}</textarea>
            </div>

            <!-- Status Customer -->
            <div class="form-row form-row-4 mb-0">
                <div class="form-group mb-0">
                    <label class="form-label">Status Customer</label>
                    <select class="form-control bg-slate-50" disabled>
                        <option value="1" {{ $customer->is_active ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ !$customer->is_active ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
