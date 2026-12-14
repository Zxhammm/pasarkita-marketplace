<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC 3 level. Contoh pemakaian: ->middleware('role:admin') atau ->middleware('role:buyer,seller')
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Anda tidak memiliki akses ke fitur ini.'], 403);
            }

            if ($user?->isAdmin()) {
                return redirect()->route('admin.dashboard')->with('error', 'Akun Super Admin tidak dapat mengakses halaman tersebut.');
            }

            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
