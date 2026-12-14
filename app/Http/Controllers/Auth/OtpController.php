<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** FR-AUTH-02: verifikasi OTP 6 digit untuk pendaftaran manual. */
class OtpController extends Controller
{
    public function __construct(private OtpService $otp) {}

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('otp_user_id');

        return $id ? User::find($id) : null;
    }

    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login');
        }
        if ($user->is_verified) {
            $request->session()->forget('otp_user_id');

            return redirect()->route('login')->with('success', 'Akun sudah terverifikasi, silakan masuk.');
        }

        $channel = $user->email ? 'email' : 'phone';
        $last = $user->otps()->where('type', $channel)->latest('id')->first();
        $resendIn = $last ? max(0, config('marketplace.otp_resend_seconds') - $last->created_at->diffInSeconds(now())) : 0;

        return view('auth.verify-otp', [
            'user' => $user,
            'channel' => $channel,
            'destination' => OtpService::maskDestination($channel === 'email' ? $user->email : $user->phone),
            'resendIn' => (int) $resendIn,
            'hasOtp' => (bool) $last,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login');
        }

        $request->validate(['code' => ['required', 'digits:6']], [], ['code' => 'kode OTP']);
        $channel = $user->email ? 'email' : 'phone';

        if (! $this->otp->verify($user, $request->input('code'), $channel)) {
            throw ValidationException::withMessages(['code' => 'Kode OTP salah atau sudah kadaluarsa.']);
        }

        $user->update(['is_verified' => true]);
        $request->session()->forget('otp_user_id');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('success', 'Verifikasi berhasil! Selamat berbelanja di '.config('app.name').'.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login');
        }

        $channel = $user->email ? 'email' : 'phone';
        $last = $user->otps()->where('type', $channel)->latest('id')->first();
        if ($last && $last->created_at->diffInSeconds(now()) < config('marketplace.otp_resend_seconds')) {
            return back()->with('error', 'Tunggu sebentar sebelum meminta kode baru.');
        }

        $result = $this->otp->send($user, $channel, $channel);

        if (! $result['sent']) {
            return back()->with('error', $result['error'] ?? 'Gagal mengirim kode OTP.');
        }

        return back()
            ->with('success', 'Kode OTP baru telah dikirim ke '.OtpService::maskDestination($result['destination']).'.')
            ->with('otp_debug', $result['debug'] ? $result['code'] : null);
    }
}
