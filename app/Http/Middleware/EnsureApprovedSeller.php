<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Dashboard penjual hanya bisa diakses bila toko berstatus approved (bukan pending/rejected/suspended). */
class EnsureApprovedSeller
{
    public function handle(Request $request, Closure $next): Response
    {
        $store = $request->user()?->store;

        if (! $store || $store->status !== 'approved') {
            $message = match ($store?->status) {
                'suspended' => 'Toko Anda sedang dinonaktifkan oleh Super Admin.',
                'pending' => 'Pengajuan toko Anda masih menunggu verifikasi.',
                default => 'Anda belum memiliki toko yang disetujui.',
            };

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()->route('become-seller')->with('error', $message);
        }

        return $next($request);
    }
}
