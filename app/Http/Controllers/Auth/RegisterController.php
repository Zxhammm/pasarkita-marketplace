<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function show(): View
    {
        return view('auth.register');
    }

    /** FR-AUTH-01: registrasi manual via email atau nomor HP, lalu kirim OTP. */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['phone' => User::normalizePhone($request->input('phone'))]);

        // Pendaftaran lama yang belum pernah diverifikasi OTP (tanpa data apa pun) dibersihkan
        // agar pengguna bisa mendaftar ulang dengan email / nomor HP yang sama.
        $stale = User::where('is_verified', false)
            ->whereNull('google_id')
            ->where('role', 'buyer')
            ->where(function ($q) use ($request) {
                $q->when($request->filled('email'), fn ($w) => $w->orWhere('email', strtolower((string) $request->input('email'))))
                    ->when($request->filled('phone'), fn ($w) => $w->orWhere('phone', $request->input('phone')));
            })
            ->get();
        foreach ($stale as $old) {
            if (! $old->transactions()->exists() && ! $old->store()->exists()) {
                $old->delete();
            }
        }

        $data = $request->validate([
            'method' => ['required', 'in:email,phone'],
            'name' => ['nullable', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:4', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required_if:method,email', 'nullable', 'email', 'max:120', 'unique:users,email'],
            'phone' => ['required_if:method,phone', 'nullable', 'regex:/^08[0-9]{8,12}$/', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'phone.regex' => 'Format nomor HP tidak valid (contoh: 081234567890).',
            'email.required_if' => 'Email wajib diisi.',
            'phone.required_if' => 'Nomor HP wajib diisi.',
        ]);

        $user = User::create([
            'username' => $data['username'],
            'name' => $data['name'] ?? null,
            'email' => $data['method'] === 'email' ? strtolower($data['email']) : null,
            'phone' => $data['method'] === 'phone' ? $data['phone'] : null,
            'password' => $data['password'],
            'role' => 'buyer',
            'is_verified' => false,
        ]);

        $request->session()->put('otp_user_id', $user->id);
        $result = $this->otp->send($user, $data['method'], $data['method']);

        if (! $result['sent']) {
            return redirect()->route('otp.show')
                ->with('error', $result['error'] ?? 'Gagal mengirim kode OTP. Coba tekan kirim ulang.');
        }

        return redirect()->route('otp.show')
            ->with('success', 'Registrasi berhasil! Kode OTP telah dikirim ke '.OtpService::maskDestination($result['destination']).'.')
            ->with('otp_debug', $result['debug'] ? $result['code'] : null);
    }
}
