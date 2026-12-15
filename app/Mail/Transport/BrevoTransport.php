<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Custom Laravel Mail Transport untuk Brevo Transactional Email API v3 (HTTPS port 443).
 * Digunakan agar pengiriman email tetap berjalan di platform cloud yang memblokir port SMTP
 * seperti Railway Free/Trial/Hobby.
 */
class BrevoTransport extends AbstractTransport
{
    public function __construct(
        protected string $apiKey,
        protected string $endpoint = 'https://api.brevo.com/v3/smtp/email',
        protected int $timeout = 15,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new TransportException('BREVO_API_KEY belum dikonfigurasi.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $envelope = $message->getEnvelope();

        $from = $email->getFrom()[0] ?? $envelope->getSender();
        $sender = ['email' => $from->getAddress()];
        if ($from->getName() !== '') {
            $sender['name'] = $from->getName();
        }

        $payload = [
            'sender' => $sender,
            'to' => $this->formatAddresses($this->getDirectRecipients($email, $envelope)),
            'subject' => (string) $email->getSubject(),
        ];

        $cc = $this->formatAddresses($email->getCc());
        if ($cc !== []) {
            $payload['cc'] = $cc;
        }

        $bcc = $this->formatAddresses($email->getBcc());
        if ($bcc !== []) {
            $payload['bcc'] = $bcc;
        }

        $replyTo = $email->getReplyTo()[0] ?? null;
        if ($replyTo instanceof Address) {
            $payload['replyTo'] = $this->formatAddress($replyTo);
        }

        $htmlBody = $this->extractBody($email->getHtmlBody());
        if ($htmlBody !== null && $htmlBody !== '') {
            $payload['htmlContent'] = $htmlBody;
        }

        $textBody = $this->extractBody($email->getTextBody());
        if ($textBody !== null && $textBody !== '') {
            $payload['textContent'] = $textBody;
        }

        try {
            $response = Http::withHeaders([
                'api-key' => $this->apiKey,
                'accept' => 'application/json',
            ])
                ->asJson()
                ->timeout($this->timeout)
                ->post($this->endpoint, $payload);
        } catch (\Throwable $e) {
            throw new TransportException(
                sprintf('Gagal terhubung ke Brevo API: %s', $e->getMessage()),
                0,
                $e
            );
        }

        if (! $response->successful()) {
            $apiMessage = (string) ($response->json('message') ?? $response->body());
            throw new TransportException(
                sprintf('Brevo API error (%d): %s', $response->status(), $apiMessage),
                $response->status()
            );
        }

        $messageId = $response->json('messageId');
        if (is_string($messageId) && $messageId !== '') {
            $email->getHeaders()->addTextHeader('X-Brevo-Message-ID', $messageId);
        }
    }

    /**
     * @return Address[]
     */
    protected function getDirectRecipients(Email $email, Envelope $envelope): array
    {
        $ccAndBcc = array_map(
            static fn (Address $a) => strtolower($a->getAddress()),
            array_merge($email->getCc(), $email->getBcc())
        );

        return array_values(array_filter(
            $envelope->getRecipients(),
            static fn (Address $a) => ! in_array(strtolower($a->getAddress()), $ccAndBcc, true)
        ));
    }

    /**
     * @param  Address[]  $addresses
     * @return array<int, array{email: string, name?: string}>
     */
    protected function formatAddresses(array $addresses): array
    {
        return array_values(array_map(fn (Address $a) => $this->formatAddress($a), $addresses));
    }

    /**
     * @return array{email: string, name?: string}
     */
    protected function formatAddress(Address $address): array
    {
        $item = ['email' => $address->getAddress()];
        if ($address->getName() !== '') {
            $item['name'] = $address->getName();
        }

        return $item;
    }

    /**
     * @param  string|resource|null  $body
     */
    protected function extractBody(mixed $body): ?string
    {
        if (is_resource($body)) {
            return stream_get_contents($body) ?: null;
        }

        return is_string($body) ? $body : null;
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
