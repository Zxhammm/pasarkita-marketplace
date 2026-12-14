<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function register(Request $request): JsonResponse
    {
        if ($request->filled('phone')) {
            $request->merge(['phone' => User::normalizePhone($request->input('phone'))]);
        }

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:4', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:120', 'unique:users,email'],
            'phone' => ['nullable', 'required_without:email', 'regex:/^08[0-9]{8,12}$/', 'unique:users,phone'],
            'password' => ['required', Password::min(8)],
        ]);

        $user = User::create([
            'username' => $data['username'],
            'name' => $data['name'] ?? null,
            'email' => ! empty($data['email']) ? strtolower($data['email']) : null,
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => 'buyer',
            'is_verified' => false,
        ]);

        $channel = $user->email ? 'email' : 'phone';
        $result = $this->otp->send($user, $channel, $channel);

        if (! $result['sent']) {
            return response()->json(['message' => $result['error'] ?? 'Gagal mengirim kode OTP.'], 502);
        }

        return response()->json([
            'message' => 'Registrasi berhasil. Kode OTP telah dikirim.',
            'user' => $user,
            'otp_type' => $channel,
            'otp_debug_code' => $result['debug'] ? $result['code'] : null,
        ], 201);
    }

    /** Login/register via Google OAuth (id_token). Bypass OTP email. */
    public function google(Request $request): JsonResponse
    {
        $data = $request->validate(['id_token' => ['required', 'string']]);

        $res = Http::get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $data['id_token']]);
        if (! $res->ok() || ! $res->json('sub')) {
            return response()->json(['message' => 'Google ID Token tidak valid.'], 401);
        }

        $clientId = config('services.google.client_id');
        if ($clientId && $res->json('aud') !== $clientId) {
            return response()->json(['message' => 'Audience token Google tidak cocok.'], 401);
        }

        $user = GoogleController::findOrCreateFromGoogle($res->json('sub'), $res->json('email'), $res->json('name'));

        if (! $user->is_active) {
            return response()->json(['message' => 'Akun Anda dinonaktifkan.'], 403);
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json(['message' => 'Login Google berhasil.', 'token' => $token, 'user' => $user]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string'],
            'code' => ['required', 'digits:6'],
            'type' => ['required', 'in:email,phone'],
        ]);

        $user = User::findByIdentifier($data['identifier']);
        if (! $user || ! $this->otp->verify($user, $data['code'], $data['type'])) {
            return response()->json(['message' => 'Kode OTP salah atau sudah kadaluarsa.'], 422);
        }

        $user->update(['is_verified' => true]);
        $token = $user->createToken('api')->plainTextToken;

        return response()->json(['message' => 'Verifikasi OTP berhasil.', 'token' => $token, 'user' => $user]);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::findByIdentifier($data['identifier']);
        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Kredensial salah.'], 401);
        }
        if (! $user->is_active) {
            return response()->json(['message' => 'Akun Anda dinonaktifkan.'], 403);
        }
        if (! $user->is_verified) {
            return response()->json(['message' => 'Akun belum diverifikasi OTP.'], 403);
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json(['message' => 'Login berhasil.', 'token' => $token, 'user' => $user->load('store')]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['identifier' => ['required', 'string']]);
        $user = User::findByIdentifier($data['identifier']);

        if (! $user || (! $user->email && ! $user->phone)) {
            return response()->json(['message' => 'Akun tidak ditemukan.'], 404);
        }

        $channel = (str_contains($data['identifier'], '@') || ! $user->phone) && $user->email ? 'email' : 'phone';
        $result = $this->otp->send($user, 'reset_pass', $channel);

        return response()->json([
            'message' => 'Kode OTP reset password telah dikirim.',
            'otp_debug_code' => $result['debug'] ? $result['code'] : null,
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string'],
            'code' => ['required', 'digits:6'],
            'new_password' => ['required', Password::min(8)],
        ]);

        $user = User::findByIdentifier($data['identifier']);
        if (! $user || ! $this->otp->verify($user, $data['code'], 'reset_pass')) {
            return response()->json(['message' => 'Kode OTP salah atau sudah kadaluarsa.'], 422);
        }

        $user->update(['password' => $data['new_password'], 'is_verified' => true]);

        return response()->json(['message' => 'Password berhasil direset.']);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logout berhasil.']);
    }
}
