<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Pastikan akun aktif & sudah verifikasi OTP. */
class EnsureOtpVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $isApi = $request->expectsJson() || $request->is('api/*');

        if ($user && ! $user->is_active) {
            if ($isApi) {
                $user->currentAccessToken()?->delete();

                return response()->json(['message' => 'Akun Anda dinonaktifkan.'], 403);
            }
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->with('error', 'Akun Anda dinonaktifkan oleh Super Admin.');
        }

        if ($user && ! $user->is_verified) {
            if ($isApi) {
                return response()->json(['message' => 'Akun belum diverifikasi OTP.'], 403);
            }
            $request->session()->put('otp_user_id', $user->id);
            Auth::guard('web')->logout();

            return redirect()->route('otp.show')->with('error', 'Silakan verifikasi akun Anda terlebih dahulu.');
        }

        return $next($request);
    }
}
