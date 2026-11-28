<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::withCount(['users', 'permissions'])
            ->orderByDesc('is_system')->orderBy('name')
            ->get();

        $totalPermissions = Permission::whereNotIn('name', Role::SUPERADMIN_ONLY)->count();

        return view('master.roles.index', compact('roles', 'totalPermissions'));
    }

    public function create(Request $request): View
    {
        // Opsional: salin hak akses dari role lain sebagai titik awal
        $copyFrom = $request->filled('copy_from') ? Role::find($request->copy_from) : null;
        $selected = $copyFrom ? $copyFrom->permissions()->pluck('name')->all() : [];

        return view('master.roles.form', $this->formData(null, $selected) + ['copyFrom' => $copyFrom]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $role = DB::transaction(function () use ($data) {
            $role = Role::create([
                'name'        => $data['name'],
                'slug'        => $this->uniqueSlug($data['name']),
                'description' => $data['description'] ?? null,
            ]);
            $role->syncPermissionNames($data['permissions'] ?? []);
            return $role;
        });

        return redirect()->route('master.roles.index')
            ->with('success', "Role {$role->name} berhasil dibuat.");
    }

    public function edit(Role $role): View
    {
        abort_if($role->is_system, 403, 'Role Super Admin selalu memiliki akses penuh dan tidak dapat diubah.');

        return view('master.roles.form', $this->formData($role, $role->permissions()->pluck('name')->all()));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->is_system, 403, 'Role Super Admin selalu memiliki akses penuh dan tidak dapat diubah.');

        $data = $this->validated($request, $role);

        DB::transaction(function () use ($role, $data) {
            $role->update(['name' => $data['name'], 'description' => $data['description'] ?? null]);
            $role->syncPermissionNames($data['permissions'] ?? []);
        });

        return redirect()->route('master.roles.index')
            ->with('success', "Hak akses role {$role->name} berhasil diperbarui.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_system) {
            return back()->with('error', 'Role Super Admin tidak dapat dihapus.');
        }
        if ($role->users()->exists()) {
            return back()->with('error', "Role {$role->name} masih dipakai " . $role->users()->count() . ' user. Pindahkan user ke role lain terlebih dahulu.');
        }

        $role->delete();

        return redirect()->route('master.roles.index')
            ->with('success', "Role {$role->name} berhasil dihapus.");
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name'          => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role?->id)],
            'description'   => ['nullable', 'string', 'max:255'],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name'), Rule::notIn(Role::SUPERADMIN_ONLY)],
        ], [
            'name.unique'          => 'Nama role sudah dipakai.',
            'permissions.*.not_in' => 'Hak akses tersebut khusus Super Admin dan tidak dapat diberikan ke role lain.',
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'role';
        $slug = $base;
        $i = 2;
        while (Role::where('slug', $slug)->exists()) {
            $slug = "{$base}_{$i}";
            $i++;
        }
        return $slug;
    }

    /**
     * Susun matriks: grup → modul → aksi. Kolom standar (Lihat/Tambah/Edit/Hapus/Cetak)
     * ditampilkan sebagai kolom tetap; aksi khusus (Posting, Approve, ...) di kolom "Aksi Lain".
     */
    private function formData(?Role $role, array $selected): array
    {
        $groups = [];
        foreach (Permission::orderBy('module')->orderBy('action')->get() as $perm) {
            $group = PermissionRegistry::groupOf($perm->module);
            $groups[$group]['label'] ??= PermissionRegistry::GROUP_LABELS[$group] ?? ucfirst($group);
            $groups[$group]['modules'][$perm->module]['label'] ??= PermissionRegistry::moduleLabel($perm->module);
            $groups[$group]['modules'][$perm->module]['actions'][$perm->action] = [
                'name'   => $perm->name,
                'label'  => PermissionRegistry::actionLabel($perm->action),
                'locked' => in_array($perm->name, Role::SUPERADMIN_ONLY, true),
            ];
        }

        // Urutan grup mengikuti menu
        $order = array_flip(array_keys(PermissionRegistry::GROUP_LABELS));
        uksort($groups, fn ($a, $b) => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));

        return [
            'role'      => $role,
            'groups'    => $groups,
            'standard'  => PermissionRegistry::STANDARD,
            'selected'  => array_fill_keys($selected, true),
            'copyRoles' => Role::where('is_system', false)->orderBy('name')->get(['id', 'name']),
        ];
    }
}
