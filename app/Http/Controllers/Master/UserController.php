<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

use App\Traits\HasListFilters;

class UserController extends Controller
{
    use HasListFilters;

    public function index(Request $request): View
    {
        $roleCounts = User::selectRaw('role, count(*) as count')->groupBy('role')->pluck('count', 'role')->toArray();

        $query = User::query();
        $query = $this->applySearch($query, $request, ['name', 'email', 'role']);
        $query = $this->applyFilter($query, $request, 'role');
        $query = $this->applySort($query, $request, ['name', 'email', 'role', 'created_at'], 'created_at', 'desc');

        $perPage = (int) $request->get('per_page', 10);
        $users = $query->with('assignedRole')->paginate($perPage)->withQueryString();
        $roleNames = Role::pluck('name', 'slug')->all();

        return view('master.users.index', compact('users', 'roleCounts', 'roleNames'));
    }

    /**
     * Role yang boleh diberikan user yang sedang login.
     * Hanya superadmin yang boleh membuat/mengangkat superadmin, supaya admin biasa
     * tidak bisa menaikkan aksesnya sendiri ke fitur closing & unpost.
     */
    private function assignableRoles(): array
    {
        return Role::query()
            ->when(!auth()->user()->isSuperAdmin(), fn ($q) => $q->where('slug', '!=', Role::SUPERADMIN))
            ->orderByDesc('is_system')->orderBy('name')
            ->pluck('slug')
            ->all();
    }

    private function guardSuperAdminTarget(User $user): void
    {
        abort_if($user->isSuperAdmin() && !auth()->user()->isSuperAdmin(), 403,
            'Hanya Super Admin yang dapat mengubah akun Super Admin.');
    }

    public function create(): View
    {
        return view('master.users.form', ['assignableRoles' => $this->assignableRoles()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'role'     => 'required|in:' . implode(',', $this->assignableRoles()),
            'password' => 'required|min:8|confirmed',
        ]);

        User::create([
            'name'              => $request->name,
            'email'             => $request->email,
            'role'              => $request->role,
            'password'          => Hash::make($request->password),
            'email_verified_at' => now(),
        ]);

        return redirect()->route('master.users.index')
            ->with('success', 'User berhasil ditambahkan.');
    }

    public function show(User $user): View
    {
        $this->guardSuperAdminTarget($user);
        return view('master.users.form', ['user' => $user, 'assignableRoles' => $this->assignableRoles()]);
    }

    public function edit(User $user): View
    {
        $this->guardSuperAdminTarget($user);
        return view('master.users.form', ['user' => $user, 'assignableRoles' => $this->assignableRoles()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->guardSuperAdminTarget($user);

        $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'role'  => 'required|in:' . implode(',', $this->assignableRoles()),
            'password' => 'nullable|min:8|confirmed',
        ]);

        $data = $request->only('name', 'email', 'role');
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->route('master.users.index')
            ->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->guardSuperAdminTarget($user);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
        $user->delete();
        return redirect()->route('master.users.index')
            ->with('success', 'User berhasil dihapus.');
    }
}
