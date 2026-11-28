@extends('layouts.app')
@section('title', 'Role & Hak Akses')
@section('page-title', 'Role & Hak Akses')

@section('content')
<div class="animate-in">
    <x-page-header
        title="Role & Hak Akses"
        subtitle="Atur role dan menu/aksi yang boleh diakses setiap role"
    >
        <x-slot:action>
            @can('master.roles.create')
            <a href="{{ route('master.roles.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Tambah Role
            </a>
            @endcan
        </x-slot:action>
    </x-page-header>

    <div class="card">
        <div class="card-header">
            <h3>Daftar Role</h3>
            <span style="font-size:13px; color:var(--text-secondary);">{{ $roles->count() }} role</span>
        </div>
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Nama Role</th>
                        <th>Keterangan</th>
                        <th style="text-align:center;">Jumlah User</th>
                        <th style="text-align:center;">Hak Akses</th>
                        <th style="text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roles as $role)
                    <tr>
                        <td>
                            <div style="font-weight:600;">{{ $role->name }}</div>
                            <div style="font-size:11px; color:var(--text-secondary);">{{ $role->slug }}</div>
                        </td>
                        <td style="font-size:13px; color:var(--text-secondary);">{{ $role->description ?: '-' }}</td>
                        <td style="text-align:center;">{{ $role->users_count }}</td>
                        <td style="text-align:center;">
                            @if($role->is_system)
                                <span class="badge badge-confirmed">Akses penuh</span>
                            @else
                                {{ $role->permissions_count }} / {{ $totalPermissions }}
                            @endif
                        </td>
                        <td style="text-align:center;">
                            @if(!$role->is_system)
                            <div style="display:flex; gap:6px; justify-content:center;">
                                @can('master.roles.edit')
                                <a href="{{ route('master.roles.edit', $role) }}" class="btn btn-secondary btn-sm btn-icon" title="Atur Hak Akses">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                @endcan
                                @can('master.roles.create')
                                <a href="{{ route('master.roles.create', ['copy_from' => $role->id]) }}" class="btn btn-secondary btn-sm btn-icon" title="Duplikat role ini">
                                    <i class="fa-solid fa-copy"></i>
                                </a>
                                @endcan
                                @can('master.roles.delete')
                                <button type="button" data-confirm-delete="del-role-{{ $role->id }}" data-name="role {{ $role->name }}" class="btn btn-danger btn-sm btn-icon" title="Hapus" @disabled($role->users_count > 0)>
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                                @can('master.roles.delete')
                                <form id="del-role-{{ $role->id }}" method="POST" action="{{ route('master.roles.destroy', $role) }}" style="display:none;">
                                    @csrf @method('DELETE')
                                </form>
                                @endcan
                                @endcan
                            </div>
                            @else
                                <span style="font-size:12px; color:var(--text-secondary);">Terkunci</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
