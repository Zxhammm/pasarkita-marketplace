<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi terpusat PasarKita (In-App Database + Email opsional).
 */
class MarketplaceNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $body,
        public string $url,
        public string $icon = 'receipt',
        public bool $sendMail = false,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ($this->sendMail && ! empty($notifiable->email) && config('mail.default') === 'smtp') {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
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
