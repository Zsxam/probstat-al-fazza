<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

class BrevoTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiKey
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new \RuntimeException('BREVO_API_KEY belum dikonfigurasi.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $fromList = $email->getFrom();
        $fromAddress = !empty($fromList) ? $fromList[0]->getAddress() : (string) config('mail.from.address');
        $fromName = (!empty($fromList) && $fromList[0]->getName() !== '')
            ? $fromList[0]->getName()
            : (string) config('mail.from.name', 'Al-Fazza Bakery');

        $to = [];
        foreach ($email->getTo() as $recipient) {
            $item = ['email' => $recipient->getAddress()];
            if ($recipient->getName() !== '') {
                $item['name'] = $recipient->getName();
            }
            $to[] = $item;
        }

        $payload = [
            'sender' => [
                'name' => $fromName,
                'email' => $fromAddress,
            ],
            'to' => $to,
            'subject' => (string) $email->getSubject(),
        ];

        $htmlBody = $email->getHtmlBody();
        $textBody = $email->getTextBody();

        if (is_string($htmlBody) && $htmlBody !== '') {
            $payload['htmlContent'] = $htmlBody;
        }
        if (is_string($textBody) && $textBody !== '') {
            $payload['textContent'] = $textBody;
        }
        if (!isset($payload['htmlContent']) && !isset($payload['textContent'])) {
            $payload['textContent'] = ' ';
        }

        $http = Http::withHeaders([
            'api-key' => trim($this->apiKey),
            'accept' => 'application/json',
        ])->timeout(10);

        if (app()->environment('local')) {
            $http = $http->withoutVerifying();
        }

        $response = $http->post('https://api.brevo.com/v3/smtp/email', $payload);

        if ($response->failed()) {
            throw new \RuntimeException('Brevo API error (' . $response->status() . '): ' . $response->body());
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}

