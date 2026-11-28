@extends('layouts.app')
@section('title', 'Edit General Item')
@section('page-title', 'Edit General Item')

@section('content')
<div class="animate-in max-w-4xl mx-auto">
    <x-page-header title="Edit General Item" subtitle="Perbarui data parameter general item [{{ $general->code }}]">
        <x-slot:actions>
            @can('master.generals.view')
            <a href="{{ route('master.generals.index') }}" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Daftar
            </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if($errors->any())
        <div class="mb-4 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg">
            <div class="font-bold mb-1"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Periksa kembali isian form:</div>
            <ul class="list-disc list-inside text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-slate-800">Edit General Item Details</h3>
                <p class="text-xs text-slate-500">Perbarui nilai kolom sesuai kebutuhan</p>
            </div>
            <div class="flex items-center gap-2">
                @can('master.generals.view')
                <a href="{{ route('master.generals.show', $general) }}" class="btn btn-secondary btn-sm" title="Lihat Mode Read-Only">
                    <i class="fa-solid fa-eye mr-1"></i> View Details
                </a>
                @endcan
            </div>
        </div>

        @can('master.generals.edit')
        <form action="{{ route('master.generals.update', $general) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Left: Group -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Group <span class="text-rose-500">*</span></label>
                        <input type="text" name="group" list="group-list" value="{{ old('group', $general->group) }}" required class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none font-mono">
                        <datalist id="group-list">
                            @foreach($availableGroups as $grp)
                                <option value="{{ $grp }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <!-- Right: Status -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status <span class="text-rose-500">*</span></label>
                        <select name="status" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            <option value="1" {{ old('status', $general->status ? '1' : '0') == '1' ? 'selected' : '' }}>Aktif</option>
                            <option value="0" {{ old('status', $general->status ? '1' : '0') == '0' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>

                    <!-- Left: Kode -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode <span class="text-rose-500">*</span></label>
                        <input type="text" name="code" value="{{ old('code', $general->code) }}" required class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none font-bold font-mono">
                    </div>

                    <!-- Right: Key1 -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Key1</label>
                        <input type="text" name="key1" value="{{ old('key1', $general->key1) }}" placeholder="Masukkan key1" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <!-- Left: Value1 -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Value1</label>
                        <input type="text" name="value1" value="{{ old('value1', $general->value1) }}" placeholder="Masukkan value1" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none font-semibold">
                    </div>

                    <!-- Right: Value2 -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Value2</label>
                        <input type="text" name="value2" value="{{ old('value2', $general->value2) }}" placeholder="Masukkan value2" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <!-- Left: Value3 -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Value3</label>
                        <input type="text" name="value3" value="{{ old('value3', $general->value3) }}" placeholder="Masukkan value3" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <!-- Right: Value4 -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Value4</label>
                        <input type="text" name="value4" value="{{ old('value4', $general->value4) }}" placeholder="Masukkan value4" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none font-mono text-xs">
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check mr-1"></i> Update General Item
                </button>
            </div>
        </form>
        @endcan
    </div>
</div>
@endsection
