<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;

/** FR-AUTH-01/03: Login & registrasi via Google OAuth 2.0 (melewati OTP). */
class GoogleController extends Controller
{
    private function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    private function sandboxEnabled(): bool
    {
        return ! $this->configured() && ! app()->isProduction() && (app()->isLocal() || config('marketplace.google_sandbox'));
    }

    public function redirect(): RedirectResponse
    {
        if ($this->configured()) {
            return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
        }

        if ($this->sandboxEnabled()) {
            return redirect()->route('google.sandbox');
        }

        return redirect()->route('login')->with('error', 'Login Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET di file .env.');
    }

    /** Halaman simulasi pemilih akun Google saat credential OAuth belum diisi di .env (mode development/demo). */
    public function sandbox(): View|RedirectResponse
    {
        if ($this->configured()) {
            return redirect()->route('google.redirect');
        }

        abort_unless($this->sandboxEnabled(), 404);

        $presets = [
            ['name' => 'Budi Santoso', 'email' => 'buyer@pasarkita.test', 'note' => 'Akun Pembeli Demo (sudah ada alamat & riwayat)'],
            ['name' => 'Rina Kartika', 'email' => 'rina.kartika@gmail.com', 'note' => 'Akun Google Baru (otomatis terdaftar tanpa OTP)'],
            ['name' => 'Andi Pratama', 'email' => 'seller1@pasarkita.test', 'note' => 'Akun Penjual Demo (Toko Elektronik Jaya)'],
        ];

        return view('auth.google-sandbox', compact('presets'));
    }

    public function sandboxLogin(Request $request): RedirectResponse
    {
        abort_unless($this->sandboxEnabled(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:120'],
        ]);

        $email = strtolower(trim($data['email']));
        $googleId = 'sandbox_google_'.substr(hash('sha256', $email), 0, 20);

        return $this->completeLogin($request, $googleId, $email, trim($data['name']), true);
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->configured()) {
            return redirect()->route('login');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::warning('Google OAuth gagal: '.$e->getMessage());

            return redirect()->route('login')->with('error', 'Login dengan Google gagal, silakan coba lagi.');
        }

        return $this->completeLogin($request, $google->getId(), $google->getEmail(), $google->getName());
    }

    private function completeLogin(Request $request, string $googleId, ?string $email, ?string $name, bool $isSandbox = false): RedirectResponse
    {
        $user = self::findOrCreateFromGoogle($googleId, $email, $name);

        if (! $user->is_active) {
            return redirect()->route('login')->with('error', 'Akun Anda dinonaktifkan oleh Super Admin.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $msg = $isSandbox
            ? 'Berhasil masuk dengan Google (Mode Simulasi). Verifikasi OTP dilewati.'
            : 'Berhasil masuk dengan Google.';

        return LoginController::redirectAfterLogin($user)->with('success', $msg);
    }

    public static function findOrCreateFromGoogle(string $googleId, ?string $email, ?string $name): User
    {
        $user = User::where('google_id', $googleId)->first()
            ?? ($email ? User::where('email', strtolower($email))->first() : null);

        if ($user) {
            $user->update([
                'google_id' => $googleId,
                'name' => $user->name ?: $name,
                'is_verified' => true,
            ]);

            return $user;
        }

        $base = Str::of($email ? Str::before($email, '@') : ($name ?: 'user'))->slug('_')->limit(40, '');
        $username = (string) ($base->isNotEmpty() ? $base : 'user');
        while (User::where('username', $username)->exists()) {
            $username = $base.'_'.random_int(100, 9999);
        }

        return User::create([
            'username' => $username,
            'name' => $name,
            'email' => $email ? strtolower($email) : null,
            'google_id' => $googleId,
            'password' => null,
            'role' => 'buyer',
            'is_verified' => true,
            'is_active' => true,
        ]);
    }
}
