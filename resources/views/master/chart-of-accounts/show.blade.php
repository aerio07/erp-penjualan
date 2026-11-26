@extends('layouts.app')
@section('title', 'Detail Akun CoA — ' . $chartOfAccount->name)
@section('page-title', 'Detail Akun CoA')

@php
    $typeLabels = [
        'asset'     => 'Aset (Aktiva)',
        'liability' => 'Kewajiban (Hutang)',
        'equity'    => 'Ekuitas (Modal)',
        'revenue'   => 'Pendapatan (Penjualan)',
        'expense'   => 'Beban (Biaya Operasional)',
    ];
    $typeLabel = $typeLabels[$chartOfAccount->type] ?? ucfirst($chartOfAccount->type);
@endphp

@section('content')
<div class="animate-in">
    <x-page-header
        :title="'Detail Akun CoA — ' . $chartOfAccount->name"
        subtitle="Tampilan detail konfigurasi akun Chart of Accounts (hanya lihat)"
        :back-url="route('master.chart-of-accounts.index')"
    />

    <div class="card w-full">
        <div class="card-header">
            <h3>Informasi Akun CoA</h3>
        </div>
        <div class="card-body">
            <!-- Row 1: Tipe Akun, Akun Induk -->
            <div class="form-row form-row-2">
                <div class="form-group">
                    <label class="form-label">Tipe Akun</label>
                    <input type="text" value="{{ $typeLabel }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Akun Induk</label>
                    <input type="text" value="{{ $chartOfAccount->parent ? '[' . $chartOfAccount->parent->code . '] ' . $chartOfAccount->parent->name : 'Tidak Ada (Akun Induk Utama)' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
            </div>

            <!-- Row 2: Kode Akun, Debit / Kredit -->
            <div class="form-row form-row-2">
                <div class="form-group">
                    <label class="form-label">Kode Akun</label>
                    <input type="text" value="{{ $chartOfAccount->code }}" class="form-control bg-slate-100 font-bold text-[#0e1b35]" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Debit / Kredit (Saldo Normal)</label>
                    <input type="text" value="{{ $chartOfAccount->normal_balance === 'debit' ? 'Debit' : 'Kredit' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
            </div>

            <!-- Row 3: Nama Akun, Status Akun -->
            <div class="form-row form-row-2">
                <div class="form-group">
                    <label class="form-label">Nama Akun</label>
                    <input type="text" value="{{ $chartOfAccount->name }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Status Akun</label>
                    <select class="form-control bg-slate-50" disabled>
                        <option value="1" {{ $chartOfAccount->is_active ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ !$chartOfAccount->is_active ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <!-- Row 4: Keterangan -->
            <div class="form-group mb-0">
                <label class="form-label">Keterangan</label>
                <textarea class="form-control bg-slate-50" rows="2" readonly disabled>{{ $chartOfAccount->description ?: '-' }}</textarea>
            </div>
        </div>
    </div>
</div>
@endsection
