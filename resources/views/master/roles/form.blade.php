@extends('layouts.app')
@section('title', $role ? 'Atur Hak Akses: ' . $role->name : 'Tambah Role')
@section('page-title', 'Role & Hak Akses')

@section('content')
<div class="animate-in" x-data="permissionMatrix()">
    <x-page-header
        :title="$role ? 'Atur Hak Akses: ' . $role->name : 'Tambah Role Baru'"
        subtitle="Centang menu dan aksi yang boleh diakses role ini. Hak akses Closing, Buka Kembali Periode & Unpost khusus Super Admin."
        :back-url="route('master.roles.index')"
    />

    <form method="POST" action="{{ $role ? route('master.roles.update', $role) : route('master.roles.store') }}">
        @csrf
        @if($role) @method('PUT') @endif

        <div class="card" style="margin-bottom:16px;">
            <div class="card-body">
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label class="form-label">Nama Role <span style="color:var(--danger);">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $role->name ?? '') }}" required maxlength="100"
                            class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" placeholder="Contoh: Kasir, Accounting Senior">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Keterangan</label>
                        <input type="text" name="description" value="{{ old('description', $role->description ?? '') }}" maxlength="255"
                            class="form-control" placeholder="Opsional">
                    </div>
                </div>
                @if(!$role)
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Salin hak akses dari role</label>
                    <select class="form-control" style="max-width:320px;"
                        onchange="if(this.value) window.location='{{ route('master.roles.create') }}?copy_from='+this.value">
                        <option value="">-- Mulai dari kosong --</option>
                        @foreach($copyRoles as $cr)
                        <option value="{{ $cr->id }}" @selected(isset($copyFrom) && $copyFrom?->id === $cr->id)>{{ $cr->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                @error('permissions.*')<div style="color:var(--danger); font-size:12px; margin-top:8px;">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="card">
            <div class="card-header" style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                <h3>Hak Akses</h3>
                <div style="display:flex; gap:8px; align-items:center;">
                    <input type="text" x-model="search" class="form-control" placeholder="Cari menu..." style="width:200px; padding:6px 10px; font-size:13px;">
                    <button type="button" class="btn btn-secondary btn-sm" @click="toggleAll(true)">Centang Semua</button>
                    <button type="button" class="btn btn-secondary btn-sm" @click="toggleAll(false)">Kosongkan</button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="erp-table" style="font-size:13px;">
                    <thead>
                        <tr>
                            <th style="min-width:220px;">Menu</th>
                            @foreach($standard as $action)
                            <th style="text-align:center; width:70px;">{{ \App\Support\PermissionRegistry::actionLabel($action) }}</th>
                            @endforeach
                            <th>Aksi Lain</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($groups as $groupKey => $group)
                        <tr style="background:#f8fafc;">
                            <td colspan="{{ count($standard) + 2 }}" style="font-weight:700; color:#0f172a;">
                                {{ $group['label'] }}
                            </td>
                        </tr>
                        @foreach($group['modules'] as $module => $mod)
                        <tr x-show="matches(@js($mod['label']))" data-row x-init="syncRow($el)">
                            <td>
                                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                    <input type="checkbox" data-row-all @change="toggleRow($event)" title="Centang semua aksi di baris ini">
                                    <span>{{ $mod['label'] }}</span>
                                </label>
                            </td>
                            @foreach($standard as $action)
                            <td style="text-align:center;">
                                @isset($mod['actions'][$action])
                                    @php $a = $mod['actions'][$action]; @endphp
                                    <input type="checkbox" name="permissions[]" value="{{ $a['name'] }}"
                                        @if($action === 'view') data-view @endif
                                        @change="onChange($event)"
                                        @checked(isset($selected[$a['name']]) || in_array($a['name'], old('permissions', [])))
                                        @disabled($a['locked']) title="{{ $a['locked'] ? 'Khusus Super Admin' : $a['label'] }}">
                                @else
                                    <span style="color:#cbd5e1;">&ndash;</span>
                                @endisset
                            </td>
                            @endforeach
                            <td>
                                <div style="display:flex; flex-wrap:wrap; gap:4px 12px;">
                                @foreach($mod['actions'] as $action => $a)
                                    @continue(in_array($action, $standard, true))
                                    <label style="display:inline-flex; align-items:center; gap:4px; white-space:nowrap; {{ $a['locked'] ? 'color:#94a3b8;' : '' }}"
                                        title="{{ $a['locked'] ? 'Khusus Super Admin' : '' }}">
                                        <input type="checkbox" name="permissions[]" value="{{ $a['name'] }}"
                                            @change="onChange($event)"
                                            @checked(isset($selected[$a['name']]) || in_array($a['name'], old('permissions', [])))
                                            @disabled($a['locked'])>
                                        {{ $a['label'] }}
                                        @if($a['locked'])<i class="fa-solid fa-lock" style="font-size:10px;"></i>@endif
                                    </label>
                                @endforeach
                                </div>
                            </td>
                        </tr>
                        @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:16px;">
            <a href="{{ route('master.roles.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
        </div>
    </form>
</div>

<script>
    function permissionMatrix() {
        return {
            search: '',
            matches(label) {
                return !this.search || label.toLowerCase().includes(this.search.toLowerCase());
            },
            boxes(tr) {
                return [...tr.querySelectorAll('input[name="permissions[]"]:not(:disabled)')];
            },
            // Checkbox nama menu = tercentang bila semua aksi di baris tercentang
            syncRow(tr) {
                const all = tr.querySelector('[data-row-all]');
                const boxes = this.boxes(tr);
                if (all) all.checked = boxes.length > 0 && boxes.every(cb => cb.checked);
            },
            toggleRow(e) {
                const tr = e.target.closest('tr');
                this.boxes(tr).forEach(cb => cb.checked = e.target.checked);
            },
            onChange(e) {
                const cb = e.target, tr = cb.closest('tr');
                const view = tr.querySelector('[data-view]');
                if (cb === view) {
                    // Default: begitu menu boleh dibuka, semua aksinya ikut tercentang
                    // (lalu kurangi yang tidak boleh). Tanpa "Lihat", aksi lain tidak berguna.
                    this.boxes(tr).forEach(b => b.checked = cb.checked);
                } else if (cb.checked && view && !view.disabled) {
                    view.checked = true; // aksi apa pun butuh akses Lihat menu
                }
                this.syncRow(tr);
            },
            toggleAll(state) {
                document.querySelectorAll('tr[data-row]').forEach(tr => {
                    if (tr.style.display === 'none') return;
                    tr.querySelectorAll('input[type="checkbox"]:not(:disabled)').forEach(cb => cb.checked = state);
                });
            },
        };
    }
</script>
@endsection
