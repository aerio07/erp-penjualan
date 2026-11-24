@extends('layouts.app')
@section('title', 'View General Item Details')
@section('page-title', 'View General Item Details')

@section('content')
<div class="animate-in max-w-4xl mx-auto">
    <x-page-header title="View General Item Details" subtitle="View general setting information in read-only mode">
        <x-slot:actions>
            <a href="{{ route('master.generals.index') }}" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left mr-1"></i> Back to List
            </a>
            <a href="{{ route('master.generals.edit', $general) }}" class="btn btn-primary">
                <i class="fa-solid fa-pen-to-square mr-1"></i> Edit General Item
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-slate-800">View General Item Details</h3>
                <p class="text-xs text-slate-500">View general setting information in read-only mode</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('master.generals.edit', $general) }}" class="p-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition" title="Edit General Item">
                    <i class="fa-solid fa-pen-to-square text-sm"></i>
                </a>
                <a href="{{ route('master.generals.index') }}" class="p-2 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition" title="Close">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </a>
            </div>
        </div>

        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Left: Group -->
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Group <span class="text-rose-500">*</span></label>
                    <input type="text" value="{{ $general->group }}" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default font-mono">
                </div>

                <!-- Right: Status -->
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Status <span class="text-rose-500">*</span></label>
                    <input type="text" value="{{ $general->status ? 'Aktif' : 'Nonaktif' }}" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default">
                </div>

                <!-- Left: Kode -->
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Kode</label>
                    <input type="text" value="{{ $general->code }}" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default font-bold font-mono">
                </div>

                <!-- Right: Key1 -->
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Key1</label>
                    <input type="text" value="{{ $general->key1 }}" placeholder="Masukkan key1" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default placeholder:text-slate-400">
                </div>

                <!-- Left: Value1 -->
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Value1</label>
                    <input type="text" value="{{ $general->value1 }}" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default font-semibold">
                </div>

                <!-- Right: Value2 -->
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Value2</label>
                    <input type="text" value="{{ $general->value2 }}" placeholder="Masukkan value2" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default placeholder:text-slate-400">
                </div>

                <!-- Left: Value3 -->
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Value3</label>
                    <input type="text" value="{{ $general->value3 }}" placeholder="Masukkan value3" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default placeholder:text-slate-400">
                </div>

                <!-- Right: Value4 -->
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Value4</label>
                    <input type="text" value="{{ $general->value4 }}" placeholder="Masukkan value4" readonly class="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none cursor-default font-mono text-xs placeholder:text-slate-400">
                </div>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('master.generals.edit', $general) }}" class="btn btn-primary">
                Edit General Item
            </a>
        </div>
    </div>
</div>
@endsection
