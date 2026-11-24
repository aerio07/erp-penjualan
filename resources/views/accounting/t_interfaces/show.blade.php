@extends('layouts.app')
@section('title', 'Detail Interface Akun (COA)')
@section('page-title', 'Detail Interface Akun (COA)')

@section('content')
<div class="animate-in max-w-4xl mx-auto">
    <x-page-header 
        title="Detail Interface Akun (COA)" 
        subtitle="Informasi pemetaan variabel sistem dengan daftar akun Chart of Accounts" 
        :back-url="route('accounting.interfaces.index')" 
    />

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-slate-800">Detail Interface Header & Details</h3>
                <p class="text-xs text-slate-500 font-mono">ID Interface: {{ $interface->id }}</p>
            </div>
            <span class="badge {{ $interface->status ? 'badge-done' : 'badge-cancelled' }}">
                <i class="fa-solid {{ $interface->status ? 'fa-check' : 'fa-xmark' }}" style="font-size:10px; margin-right:3px;"></i>
                {{ $interface->status ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>

        <div class="p-6 space-y-6">
            <!-- Header Fields (Form Layout) -->
            <div class="grid grid-cols-1 gap-4">
                <!-- Variable -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Variable</label>
                    <input type="text" readonly 
                           value="{{ $interface->interfaceVariable?->value1 ?: ($interface->interfaceVariable?->code ?: '-') }}" 
                           class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-slate-50 text-slate-900 font-mono font-semibold focus:outline-none">
                </div>

                <!-- Notes -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Notes</label>
                    <textarea readonly rows="2" 
                              class="w-full px-3 py-1.5 text-sm border border-slate-300 rounded-lg bg-slate-50 text-slate-900 focus:outline-none">{{ $interface->notes ?: '-' }}</textarea>
                </div>
            </div>

            <!-- Section: Interface Details -->
            <div class="border-t border-slate-200 pt-5">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h4 class="text-sm font-bold text-slate-800">Interface Details</h4>
                        <p class="text-xs text-slate-500">Daftar akun COA yang terhubung dengan interface ini</p>
                    </div>
                    <span class="text-xs font-bold text-slate-700 bg-slate-100 px-2.5 py-1 rounded">
                        Total: {{ $interface->details->count() }} Akun
                    </span>
                </div>

                <!-- Tabel Daftar COA (Bentuk Form Kompak) -->
                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 text-[11px]">
                            <tr>
                                <th class="py-1.5 px-2.5 text-center" style="width: 45px;">NO</th>
                                <th class="py-1.5 px-3">AKUN COA (KODE & NAMA)</th>
                                <th class="py-1.5 px-2.5 text-center" style="width: 120px;">STATUS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($interface->details as $idx => $detail)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-1.5 px-2.5 text-center text-slate-400 font-mono text-xs">{{ $idx + 1 }}</td>
                                <td class="py-1.5 px-3">
                                    <input type="text" readonly 
                                           value="[{{ $detail->chartOfAccount?->code }}] {{ $detail->chartOfAccount?->name }} ({{ ucfirst($detail->chartOfAccount?->type) }})" 
                                           class="w-full px-2.5 py-1 text-xs border border-slate-300 rounded-md bg-slate-50 font-mono text-slate-900 font-medium focus:outline-none">
                                </td>
                                <td class="py-1.5 px-2.5 text-center">
                                    <input type="text" readonly 
                                           value="{{ $detail->status ? 'Active' : 'Inactive' }}" 
                                           class="w-full px-2 py-1 text-xs border border-slate-300 rounded-md bg-slate-50 text-slate-900 font-semibold text-center focus:outline-none">
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="py-5 text-center text-slate-400 text-xs italic">
                                    Belum ada rincian akun COA pada interface ini.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
