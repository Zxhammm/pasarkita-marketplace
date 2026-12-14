<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengiriman pesan OTP ke Nomor HP (WhatsApp / SMS).
 * Mendukung driver: simulation | fonnte | wablas | twilio.
 */
class WhatsAppService
{
    public function activeDriver(): string
    {
        $driver = strtolower((string) config('marketplace.otp_phone_driver', 'simulation'));

        return match ($driver) {
            'fonnte' => filled(config('services.fonnte.token')) ? 'fonnte' : 'simulation',
            'wablas' => filled(config('services.wablas.token')) && filled(config('services.wablas.url')) ? 'wablas' : 'simulation',
            'twilio' => filled(config('services.twilio.sid'))
                && filled(config('services.twilio.token'))
                && (filled(config('services.twilio.verify_sid')) || filled(config('services.twilio.from')))
                ? 'twilio' : 'simulation',
            default => 'simulation',
        };
    }

    /** Konversi 08xxx -> 628xxx untuk provider WA/SMS internasional. */
    public static function toInternational(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }

    /**
     * @return array{sent:bool, driver:string, error:?string}
     */
    public function sendOtp(string $phone, string $code, string $type): array
    {
        $driver = $this->activeDriver();
        $label = $type === 'reset_pass' ? 'reset password' : 'verifikasi akun';
        $message = "*".config('app.name')."*\n\nKode OTP {$label} Anda adalah: *{$code}*\nBerlaku selama ".config('marketplace.otp_expiry_minutes', 5)." menit.\nJangan bagikan kode ini kepada siapa pun.";

        if ($driver === 'simulation') {
            return ['sent' => true, 'driver' => 'simulation', 'error' => null];
        }

        $target = self::toInternational($phone);

        try {
            if ($driver === 'fonnte') {
                $res = Http::withHeaders(['Authorization' => config('services.fonnte.token')])
                    ->asForm()->timeout(10)
                    ->post(config('services.fonnte.url'), [
                        'target' => $target,
                        'message' => $message,
                        'countryCode' => '62',
                    ]);

                if ($res->ok() && ($res->json('status') === true || $res->json('status') === 'true')) {
                    return ['sent' => true, 'driver' => 'fonnte', 'error' => null];
                }

                return ['sent' => false, 'driver' => 'fonnte', 'error' => $res->json('reason') ?? 'Gagal mengirim WA via Fonnte.'];
            }

            if ($driver === 'wablas') {
                $res = Http::withHeaders(['Authorization' => config('services.wablas.token')])
                    ->timeout(10)
                    ->post(rtrim(config('services.wablas.url'), '/').'/api/send-message', [
                        'phone' => $target,
                        'message' => $message,
                    ]);

                if ($res->ok() && $res->json('status')) {
                    return ['sent' => true, 'driver' => 'wablas', 'error' => null];
                }

                return ['sent' => false, 'driver' => 'wablas', 'error' => $res->json('message') ?? 'Gagal mengirim WA via Wablas.'];
            }

            if ($driver === 'twilio') {
                $sid = config('services.twilio.sid');
                $verifySid = config('services.twilio.verify_sid');

                // Gunakan Twilio Verify V2 API (resmi untuk OTP 6 digit & didukung akun Trial)
                if (filled($verifySid)) {
                    $res = Http::withBasicAuth($sid, config('services.twilio.token'))
                        ->asForm()->timeout(10)
                        ->post("https://verify.twilio.com/v2/Services/{$verifySid}/Verifications", [
                            'To' => '+'.$target,
                            'Channel' => 'sms',
                        ]);

                    if ($res->successful()) {
                        return ['sent' => true, 'driver' => 'twilio_verify', 'error' => null];
                    }

                    return ['sent' => false, 'driver' => 'twilio_verify', 'error' => $res->json('message') ?? 'Gagal mengirim OTP SMS via Twilio Verify.'];
                }

                $from = (string) config('services.twilio.from');
                $to = str_starts_with($from, 'whatsapp:') ? 'whatsapp:+'.$target : '+'.$target;

                $res = Http::withBasicAuth($sid, config('services.twilio.token'))
                    ->asForm()->timeout(10)
                    ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                        'From' => $from,
                        'To' => $to,
                        'Body' => strip_tags(str_replace('*', '', $message)),
                    ]);

                if ($res->successful()) {
                    return ['sent' => true, 'driver' => 'twilio', 'error' => null];
                }

                return ['sent' => false, 'driver' => 'twilio', 'error' => $res->json('message') ?? 'Gagal mengirim SMS via Twilio.'];
            }
        } catch (\Throwable $e) {
            Log::error("OTP {$driver} gagal: ".$e->getMessage());

            return ['sent' => false, 'driver' => $driver, 'error' => 'Koneksi ke gateway pesan gagal.'];
        }

        return ['sent' => false, 'driver' => $driver, 'error' => 'Driver OTP tidak dikenal.'];
    }

    /** Cek kode OTP langsung ke Twilio Verify V2 (jika memakai TWILIO_VERIFY_SID). */
    public function verifyTwilioCode(string $phone, string $code): bool
    {
        $sid = config('services.twilio.sid');
        $verifySid = config('services.twilio.verify_sid');
        if (! filled($sid) || ! filled($verifySid)) {
            return false;
        }

        try {
            $res = Http::withBasicAuth($sid, config('services.twilio.token'))
                ->asForm()->timeout(10)
                ->post("https://verify.twilio.com/v2/Services/{$verifySid}/VerificationCheck", [
                    'To' => '+'.self::toInternational($phone),
                    'Code' => $code,
                ]);

            return $res->successful() && $res->json('status') === 'approved';
        } catch (\Throwable $e) {
            Log::error('Twilio VerifyCheck gagal: '.$e->getMessage());

            return false;
        }
    }
}
