<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * OTP 6 digit, berlaku 5 menit, tersimpan terenkripsi (hash), maks 5x salah input.
 * - Email  : dikirim lewat Brevo API HTTPS (port 443) atau SMTP sesuai MAIL_MAILER / BREVO_API_KEY.
 * - No. HP : dikirim via Fonnte / Wablas / Twilio jika dikonfigurasi, atau simulasi di mode lokal.
 */
class OtpService
{
    private const REAL_EMAIL_DRIVERS = ['smtp', 'brevo', 'resend', 'postmark', 'ses'];

    public function __construct(private WhatsAppService $wa) {}

    /**
     * Tentukan mailer email aktif: otomatis gunakan 'brevo' (HTTPS port 443) bila BREVO_API_KEY
     * terisi dan mailer default masih 'smtp', sehingga tidak terkena blokir port SMTP di Railway.
     */
    private function resolveEmailMailer(): string
    {
        $mailer = (string) config('mail.default', 'log');
        if ($mailer === 'smtp' && filled(config('services.brevo.api_key'))) {
            return 'brevo';
        }

        return $mailer;
    }

    /**
     * @param  string  $type  email|phone|reset_pass
     * @param  string  $channel  email|phone (media pengiriman)
     * @return array{code:string, channel:string, destination:string, debug:bool, sent:bool, driver:string, error:?string}
     */
    public function send(User $user, string $type, string $channel): array
    {
        // Batalkan OTP lama yang belum dipakai untuk tipe yang sama
        $user->otps()->where('type', $type)->where('is_used', false)->update(['is_used' => true]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $destination = $channel === 'email' ? $user->email : $user->phone;
        $sent = true;
        $error = null;
        $driver = $channel === 'email' ? $this->resolveEmailMailer() : 'simulation';

        if ($channel === 'email') {
            try {
                Mail::mailer($driver)->to($user->email)->send(new OtpMail($user, $code, $type));
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim OTP email: '.$e->getMessage(), [
                    'mailer' => $driver,
                    'email' => $user->email,
                ]);
                $sent = false;
                $error = app()->isProduction()
                    ? 'Gagal mengirim email OTP saat ini. Silakan coba kirim ulang beberapa saat lagi.'
                    : 'Gagal mengirim email OTP. Periksa konfigurasi mail (MAIL_MAILER / BREVO_API_KEY / SMTP) di .env.';
            }
        } else {
            $res = $this->wa->sendOtp($user->phone, $code, $type);
            $sent = $res['sent'];
            $driver = $res['driver'];
            $error = $res['error'];
        }

        OtpVerification::create([
            'user_id' => $user->id,
            'code' => $driver === 'twilio_verify' ? 'TWILIO_VERIFY' : Hash::make($code),
            'type' => $type,
            'expires_at' => now()->addMinutes(config('marketplace.otp_expiry_minutes')),
            'attempts' => 0,
        ]);

        // Hanya tulis log OTP di non-production (tidak pernah bocorkan OTP ke log production)
        if (! app()->isProduction()) {
            Log::info("[OTP {$driver}] {$channel} {$destination} type={$type} code={$code}");
        }

        // Mode debug toast hanya boleh aktif di non-production saat simulasi / mail log
        $isSimulatedChannel = ($channel === 'phone' && $driver === 'simulation')
            || ($channel === 'email' && ! in_array($driver, self::REAL_EMAIL_DRIVERS, true));
        $debug = ! app()->isProduction() && ($isSimulatedChannel || config('marketplace.otp_debug_toast'));

        return [
            'code' => $code,
            'channel' => $channel,
            'destination' => $destination,
            'debug' => $debug,
            'sent' => $sent,
            'driver' => $driver,
            'error' => $error,
        ];
    }

    /**
     * Verifikasi kode OTP (mendukung max attempts agar aman dari brute-force).
     */
    public function verify(User $user, string $code, string $type): bool
    {
        $otp = $user->otps()
            ->where('type', $type)
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp) {
            return false;
        }

        $maxAttempts = (int) config('marketplace.otp_max_attempts', 5);
        if ($otp->attempts >= $maxAttempts) {
            $otp->update(['is_used' => true]);

            return false;
        }

        // Cek via Twilio Verify V2 bila OTP dikirim oleh Twilio Verify
        if ($otp->code === 'TWILIO_VERIFY') {
            $matches = $user->phone ? $this->wa->verifyTwilioCode($user->phone, $code) : false;
        } else {
            // Bandingkan hash (dengan fallback plain untuk kompatibilitas data lama)
            $matches = str_starts_with($otp->code, '$2y$') || str_starts_with($otp->code, '$2a$')
                ? Hash::check($code, $otp->code)
                : hash_equals($otp->code, $code);
        }

        if (! $matches) {
            $otp->increment('attempts');
            if ($otp->fresh()->attempts >= $maxAttempts) {
                $otp->update(['is_used' => true]);
            }

            return false;
        }

        $otp->update(['is_used' => true]);

        return true;
    }

    public static function maskDestination(?string $value): string
    {
        if (! $value) {
            return '-';
        }
        if (str_contains($value, '@')) {
            [$name, $domain] = explode('@', $value, 2);

            return substr($name, 0, 2).str_repeat('*', max(1, strlen($name) - 2)).'@'.$domain;
        }

        return substr($value, 0, 4).str_repeat('*', max(1, strlen($value) - 7)).substr($value, -3);
    }
}
