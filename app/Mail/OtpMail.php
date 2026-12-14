<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $code, public string $type) {}

    public function envelope(): Envelope
    {
        $subject = $this->type === 'reset_pass' ? 'Kode OTP Reset Password' : 'Kode OTP Verifikasi Akun';

        return new Envelope(subject: $subject.' - '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.otp');
    }
}
