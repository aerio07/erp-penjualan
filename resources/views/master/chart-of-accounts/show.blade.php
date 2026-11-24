@extends('layouts.app')
@section('title', 'Detail Akun: ' . $chartOfAccount->name)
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
<div class="animate-in max-w-4xl mx-auto space-y-6">
    <x-page-header 
        :title="'Detail Akun: ' . $chartOfAccount->name" 
        subtitle="Informasi konfigurasi dan parameter akun Chart of Accounts" 
        :back-url="route('master.chart-of-accounts.index')" 
    />

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-slate-800">Informasi Akun CoA</h3>
                <p class="text-xs text-slate-500 font-mono">Kode: {{ $chartOfAccount->code }}</p>
            </div>
            <span class="badge {{ $chartOfAccount->is_active ? 'badge-done' : 'badge-cancelled' }}">
                <i class="fa-solid {{ $chartOfAccount->is_active ? 'fa-check' : 'fa-xmark' }}" style="font-size:10px; margin-right:3px;"></i>
                {{ $chartOfAccount->is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>

        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Baris 1 - Kiri: Tipe Akun -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Akun</label>
                    <input type="text" readonly value="{{ $typeLabel }}" 
                           class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-slate-50 text-slate-900 font-medium focus:outline-none">
                </div>

                <!-- Baris 1 - Kanan: Akun Induk -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Akun Induk</label>
                    <input type="text" readonly 
                           value="{{ $chartOfAccount->parent ? '[' . $chartOfAccount->parent->code . '] ' . $chartOfAccount->parent->name : 'Tidak Ada (Akun Induk Utama)' }}" 
                           class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-slate-50 text-slate-900 font-medium focus:outline-none">
                </div>

                <!-- Baris 2 - Kiri: Kode Akun -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Akun</label>
                    <input type="text" readonly value="{{ $chartOfAccount->code }}" 
                           class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-slate-50 text-slate-900 font-mono font-bold focus:outline-none">
                </div>

                <!-- Baris 2 - Kanan: Saldo Normal -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Debit / Kredit (Saldo Normal)</label>
                    <input type="text" readonly value="{{ ucfirst($chartOfAccount->normal_balance) }}" 
                           class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-slate-50 text-slate-900 font-semibold focus:outline-none">
                </div>

                <!-- Baris 3 - Kiri: Nama Akun -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Akun</label>
                    <input type="text" readonly value="{{ $chartOfAccount->name }}" 
                           class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-slate-50 text-slate-900 font-medium focus:outline-none">
                </div>

                <!-- Baris 3 - Kanan: Status -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                    <input type="text" readonly value="{{ $chartOfAccount->is_active ? 'Aktif' : 'Nonaktif' }}" 
                           class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-slate-50 text-slate-900 font-medium focus:outline-none">
                </div>

                <!-- Baris 4 - Full Width: Keterangan -->
                <div class="col-span-1 md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan</label>
                    <textarea readonly rows="3" 
                              class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-slate-50 text-slate-900 focus:outline-none">{{ $chartOfAccount->description ?: '-' }}</textarea>
                </div>
            </div>

            <!-- Jika Akun ini memiliki Sub-Akun (Anak) -->
            @if($chartOfAccount->children->count() > 0)
            <div class="border-t border-slate-200 pt-5 mt-6">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-sm font-bold text-slate-800">
                        Sub-Akun Terdaftar ({{ $chartOfAccount->children->count() }})
                    </h4>
                </div>

                <div class="table-responsive" style="margin-bottom: 0; border: 1px solid #e2e8f0; border-radius: 8px; overflow-x: auto;">
                    <table class="erp-table" style="width: 100%; margin: 0; border-collapse: collapse; font-size: 12.5px;">
                        <thead>
                            <tr>
                                <th style="width: 45px; text-align: center;">No</th>
                                <th style="width: 140px;">Kode Sub-Akun</th>
                                <th>Nama Akun</th>
                                <th style="width: 120px; text-align: center;">Saldo Normal</th>
                                <th>Keterangan</th>
                                <th style="width: 100px; text-align: center;">Status</th>
                                <th style="width: 70px; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($chartOfAccount->children as $idx => $child)
                            <tr>
                                <td style="text-align: center; color: #64748b; font-family: monospace;">{{ $idx + 1 }}</td>
                                <td style="font-family: monospace; font-weight: 700; color: #03193c;">{{ $child->code }}</td>
                                <td style="font-weight: 500; color: #1e293b;">{{ $child->name }}</td>
                                <td style="text-align: center; text-transform: capitalize;">{{ $child->normal_balance }}</td>
                                <td style="color: #64748b; font-size: 12px;">{{ $child->description ?: '-' }}</td>
                                <td style="text-align: center;">
                                    <span class="badge {{ $child->is_active ? 'badge-done' : 'badge-cancelled' }}">
                                        {{ $child->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <a href="{{ route('master.chart-of-accounts.show', $child) }}" class="btn btn-secondary btn-sm btn-icon" title="Lihat Akun">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
