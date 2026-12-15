<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Notifikasi terpusat PasarKita (In-App Database + Email opsional).
 */
class MarketplaceNotification extends Notification
{
    use Queueable;

    private const REAL_EMAIL_DRIVERS = ['smtp', 'brevo', 'resend', 'postmark', 'ses'];

    public function __construct(
        public string $title,
        public string $body,
        public string $url,
        public string $icon = 'receipt',
        public bool $sendMail = false,
    ) {}

    public static function sendSafely(?object $notifiable, self $notification): void
    {
        if (! $notifiable || ! method_exists($notifiable, 'notify')) {
            return;
        }

        try {
            $notifiable->notify($notification);
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim notifikasi email: '.$e->getMessage(), [
                'title' => $notification->title,
                'notifiable_id' => $notifiable->id ?? null,
            ]);
        }
    }

    private function resolveMailer(): string
    {
        $mailer = (string) config('mail.default', 'log');
        if ($mailer === 'smtp' && filled(config('services.brevo.api_key'))) {
            return 'brevo';
        }

        return $mailer;
    }

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        $mailer = $this->resolveMailer();

        if ($this->sendMail && ! empty($notifiable->email) && in_array($mailer, self::REAL_EMAIL_DRIVERS, true)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->mailer($this->resolveMailer())
            ->subject($this->title.' — '.config('app.name'))
            ->greeting('Halo, '.$notifiable->displayName().'!')
            ->line($this->body)
            ->action('Lihat Detail', url($this->url))
            ->salutation('Salam hangat, Tim '.config('app.name'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'icon' => $this->icon,
        ];
    }
}
