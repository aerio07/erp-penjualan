<?php

namespace App\Http\Middleware;

use App\Support\PermissionRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    /**
     * Cek hak akses berdasarkan nama route (lihat PermissionRegistry).
     *
     * Usage:
     *   Route::middleware('permission')            → permission diturunkan dari nama route
     *   Route::middleware('permission:x.y.view')   → permission eksplisit
     */
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $permission ??= PermissionRegistry::forRoute($request->route()?->getName());

        // Route terlindungi tanpa permission yang bisa diturunkan: hanya Super Admin
        $allowed = $permission ? $user->hasPermission($permission) : $user->isSuperAdmin();

        if (!$allowed) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
