<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\MarketplaceNotification;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BrevoMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_email_uses_brevo_https_api_when_brevo_key_is_configured(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response([
                'messageId' => '<brevo-test-123@pasarkita.test>',
            ], 201),
        ]);

        config([
            'mail.default' => 'smtp',
            'mail.from.address' => 'no-reply@pasarkita.test',
            'mail.from.name' => 'PasarKita',
            'services.brevo.api_key' => 'brevo-fake-api-key-testing',
        ]);
        Mail::purge('brevo');

        $user = User::create([
            'username' => 'brevo_buyer',
            'name' => 'Pembeli Brevo',
            'email' => 'pembeli@gmail.com',
            'password' => 'password123',
            'role' => 'buyer',
            'is_verified' => false,
        ]);

        $result = app(OtpService::class)->send($user, 'email', 'email');

        $this->assertTrue($result['sent']);
        $this->assertSame('brevo', $result['driver']);
        $this->assertNull($result['error']);

        Http::assertSent(function (Request $request) use ($result) {
            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'brevo-fake-api-key-testing')
                && $request['sender']['email'] === 'no-reply@pasarkita.test'
                && $request['to'][0]['email'] === 'pembeli@gmail.com'
                && str_contains((string) $request['htmlContent'], $result['code']);
        });
    }

    public function test_otp_email_handles_brevo_api_error_gracefully(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response([
                'code' => 'unauthorized',
                'message' => 'Key not found',
            ], 401),
        ]);

        config([
            'mail.default' => 'brevo',
            'services.brevo.api_key' => 'brevo-invalid-test-key',
        ]);
        Mail::purge('brevo');

        $user = User::create([
            'username' => 'brevo_gagal',
            'name' => 'Pembeli Gagal',
            'email' => 'gagal@gmail.com',
            'password' => 'password123',
            'role' => 'buyer',
            'is_verified' => false,
        ]);

        $result = app(OtpService::class)->send($user, 'email', 'email');

        $this->assertFalse($result['sent']);
        $this->assertSame('brevo', $result['driver']);
        $this->assertNotNull($result['error']);
    }

    public function test_marketplace_notification_send_safely_keeps_database_notification_on_mail_failure(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['message' => 'Unauthorized'], 401),
        ]);

        config([
            'mail.default' => 'brevo',
            'services.brevo.api_key' => 'brevo-invalid-test-key',
        ]);
        Mail::purge('brevo');

        $user = User::create([
            'username' => 'brevo_notif',
            'name' => 'Pembeli Notif',
            'email' => 'notif@gmail.com',
            'password' => 'password123',
            'role' => 'buyer',
            'is_verified' => true,
        ]);

        MarketplaceNotification::sendSafely($user, new MarketplaceNotification(
            'Pembayaran Lunas',
            'Pesanan Anda sudah lunas.',
            '/orders',
            'check-circle',
            true
        ));

        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame('Pembayaran Lunas', $user->notifications()->first()->data['title']);
    }
}
