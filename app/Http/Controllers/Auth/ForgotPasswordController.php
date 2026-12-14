<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** FR-AUTH-04: reset password dengan OTP via email / nomor HP + kirim ulang OTP. */
class ForgotPasswordController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function show(): View
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $request->validate(['identifier' => ['required', 'string', 'max:120']], [], ['identifier' => 'email / no. HP']);

        $user = User::findByIdentifier($request->input('identifier'));
        if (! $user || (! $user->email && ! $user->phone)) {
            throw ValidationException::withMessages(['identifier' => 'Akun dengan email / nomor HP tersebut tidak ditemukan.']);
        }

        $input = trim($request->input('identifier'));
        $channel = (str_contains($input, '@') || ! $user->phone) && $user->email ? 'email' : 'phone';

        $result = $this->otp->send($user, 'reset_pass', $channel);
        $request->session()->put('reset_user_id', $user->id);
        $request->session()->put('reset_channel', $channel);

        if (! $result['sent']) {
            return redirect()->route('password.reset')->with('error', $result['error'] ?? 'Gagal mengirim kode OTP.');
        }

        return redirect()->route('password.reset')
            ->with('success', 'Kode OTP reset password dikirim ke '.OtpService::maskDestination($result['destination']).'.')
            ->with('otp_debug', $result['debug'] ? $result['code'] : null);
    }

    public function showReset(Request $request): View|RedirectResponse
    {
        $user = User::find($request->session()->get('reset_user_id'));
        if (! $user) {
            return redirect()->route('password.request');
        }

        $channel = $request->session()->get('reset_channel', $user->email ? 'email' : 'phone');
        $last = $user->otps()->where('type', 'reset_pass')->latest('id')->first();
        $resendIn = $last ? max(0, config('marketplace.otp_resend_seconds') - $last->created_at->diffInSeconds(now())) : 0;

        return view('auth.reset-password', [
            'destination' => OtpService::maskDestination($channel === 'email' ? $user->email : $user->phone),
            'resendIn' => (int) $resendIn,
        ]);
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = User::find($request->session()->get('reset_user_id'));
        if (! $user) {
            return redirect()->route('password.request');
        }

        $last = $user->otps()->where('type', 'reset_pass')->latest('id')->first();
        if ($last && $last->created_at->diffInSeconds(now()) < config('marketplace.otp_resend_seconds')) {
            return back()->with('error', 'Tunggu sebentar sebelum meminta kode baru.');
        }

        $channel = $request->session()->get('reset_channel', $user->email ? 'email' : 'phone');
        $result = $this->otp->send($user, 'reset_pass', $channel);

        if (! $result['sent']) {
            return back()->with('error', $result['error'] ?? 'Gagal mengirim ulang kode OTP.');
        }

        return back()
            ->with('success', 'Kode OTP baru dikirim ke '.OtpService::maskDestination($result['destination']).'.')
            ->with('otp_debug', $result['debug'] ? $result['code'] : null);
    }

    public function reset(Request $request): RedirectResponse
    {
        $user = User::find($request->session()->get('reset_user_id'));
        if (! $user) {
            return redirect()->route('password.request');
        }

        $data = $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], ['code' => 'kode OTP']);

        if (! $this->otp->verify($user, $data['code'], 'reset_pass')) {
            throw ValidationException::withMessages(['code' => 'Kode OTP salah, sudah kadaluarsa, atau terlalu banyak percobaan salah.']);
        }

        $user->update(['password' => $data['password'], 'is_verified' => true]);
        $request->session()->forget(['reset_user_id', 'reset_channel']);

        return redirect()->route('login')->with('success', 'Password berhasil diubah. Silakan masuk dengan password baru.');
    }
}
