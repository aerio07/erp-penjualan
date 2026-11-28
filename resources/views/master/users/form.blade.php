@extends('layouts.app')
@section('title', isset($user) ? 'Edit User' : 'Tambah User')
@section('page-title', isset($user) ? 'Edit User' : 'Tambah User')

@section('content')
<div class="animate-in">
    <x-page-header 
        :title="isset($user) ? 'Edit User: '.$user->name : 'Tambah User Baru'"
        subtitle="Formulir data akun dan hak akses pengguna"
        :back-url="route('master.users.index')"
    />

    <div class="card w-full">
        <div class="card-header"><h3>Informasi User</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ isset($user) ? route('master.users.update', $user) : route('master.users.store') }}">
                @csrf
                @if(isset($user)) @method('PUT') @endif

                <!-- Row 1: 3 Kolom (Nama, Email, Role) -->
                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap <span style="color:var(--danger);">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}"
                            class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" required placeholder="Nama lengkap staf / user">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email <span style="color:var(--danger);">*</span></label>
                        <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}"
                            class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}" required placeholder="user@company.com">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Role <span style="color:var(--danger);">*</span></label>
                        <select name="role" class="form-control {{ $errors->has('role') ? 'is-invalid' : '' }}" required>
                            <option value="">-- Pilih Role --</option>
                            @php
                                $roleLabels = ['superadmin' => 'Super Admin (Closing & Unpost)', 'admin' => 'Admin', 'purchasing' => 'Purchasing', 'gudang' => 'Gudang', 'sales' => 'Sales', 'finance' => 'Finance'];
                            @endphp
                            @foreach(array_intersect_key($roleLabels, array_flip($assignableRoles ?? array_keys($roleLabels))) as $val => $label)
                            <option value="{{ $val }}" {{ old('role', $user->role ?? '') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <!-- Row 2: 2 Kolom (Password & Konfirmasi) -->
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label class="form-label">
                            Password {{ isset($user) ? '(Kosongkan jika tidak diubah)' : '' }}
                            @if(!isset($user))<span style="color:var(--danger);">*</span>@endif
                        </label>
                        <input type="password" name="password"
                            class="form-control {{ $errors->has('password') ? 'is-invalid' : '' }}"
                            {{ !isset($user) ? 'required' : '' }} placeholder="Min. 8 karakter">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" class="form-control" placeholder="Ulangi password">
                    </div>
                </div>

                {{-- Role descriptions --}}
                <div style="padding:14px 18px; background:#f8fafc; border-radius:10px; margin-bottom:20px; font-size:13px; border:1px solid #E2E8F0;">
                    <div style="font-weight:600; margin-bottom:8px; color:var(--text-secondary);">Hak Akses Per Role:</div>
                    <div class="form-row form-row-3" style="gap:10px; margin-bottom:0;">
                        <div><span style="font-weight:600; color:#7c3aed;">Admin</span> — Akses penuh semua modul</div>
                        <div><span style="font-weight:600; color:#1d4ed8;">Purchasing</span> — PO & Retur Beli</div>
                        <div><span style="font-weight:600; color:#065f46;">Gudang</span> — LPB, Transfer, Opname</div>
                        <div><span style="font-weight:600; color:#92400e;">Sales</span> — SO, Delivery, Retur Jual</div>
                        <div><span style="font-weight:600; color:#991b1b;">Finance</span> — Invoice, Bayar, Jurnal</div>
                    </div>
                </div>

                <x-form-actions 
                    :back-url="route('master.users.index')" 
                    :submit-label="isset($user) ? 'Perbarui User' : 'Simpan User'" 
                />
            </form>
        </div>
    </div>
</div>
@endsection
