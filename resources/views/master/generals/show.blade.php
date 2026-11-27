@extends('layouts.app')
@section('title', 'Detail General — ' . ($general->code ?: $general->group))
@section('page-title', 'Detail General')

@section('content')
<div class="animate-in">
    <x-page-header
        :title="'Detail General — ' . ($general->code ?: $general->group)"
        subtitle="Tampilan detail informasi general item (hanya lihat)"
        :back-url="route('master.generals.index')"
    />

    <div class="card w-full">
        <div class="card-header">
            <h3>Informasi General</h3>
        </div>
        <div class="card-body">
            <div class="form-row form-row-2">
                <div class="form-group">
                    <label class="form-label">Group</label>
                    <input type="text" value="{{ $general->group }}" class="form-control bg-slate-100 font-bold text-[#0e1b35]" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select class="form-control bg-slate-50" disabled>
                        <option value="1" {{ $general->status ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ !$general->status ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="form-row form-row-2">
                <div class="form-group">
                    <label class="form-label">Kode</label>
                    <input type="text" value="{{ $general->code }}" class="form-control bg-slate-50 font-mono font-bold" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Key1</label>
                    <input type="text" value="{{ $general->key1 ?? '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
            </div>

            <div class="form-row form-row-2">
                <div class="form-group">
                    <label class="form-label">Value1</label>
                    <input type="text" value="{{ $general->value1 ?? '-' }}" class="form-control bg-slate-50 font-semibold" readonly disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Value2</label>
                    <input type="text" value="{{ $general->value2 ?? '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
            </div>

            <div class="form-row form-row-2">
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Value3</label>
                    <input type="text" value="{{ $general->value3 ?? '-' }}" class="form-control bg-slate-50" readonly disabled>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Value4</label>
                    <input type="text" value="{{ $general->value4 ?? '-' }}" class="form-control bg-slate-50 font-mono" readonly disabled>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
