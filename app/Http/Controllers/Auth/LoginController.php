<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    /** FR-AUTH-03: login dengan username / email / no. HP + password. */
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
        ], [], ['identifier' => 'username / email / no. HP']);

        $user = User::findByIdentifier($data['identifier']);

        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['identifier' => 'Username/email/no. HP atau password salah.']);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['identifier' => 'Akun Anda dinonaktifkan oleh Super Admin.']);
        }

        if (! $user->is_verified) {
            $request->session()->put('otp_user_id', $user->id);

            return redirect()->route('otp.show')->with('error', 'Akun belum diverifikasi. Silakan kirim & masukkan kode OTP.');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $this->redirectAfterLogin($user)->with('success', 'Selamat datang kembali, '.$user->displayName().'!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda berhasil keluar.');
    }

    public static function redirectAfterLogin(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('home'));
    }
}
