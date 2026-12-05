<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MailgunChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $domain = config('services.mailgun.domain');
        $secret = config('services.mailgun.secret');
        $endpoint = rtrim(config('services.mailgun.endpoint', 'https://api.mailgun.net'), '/');

        if (! $domain || ! $secret) {
            throw new RuntimeException('Mailgun domain or secret is not configured.');
        }

        $message = $notification->toMailgun($notifiable);
        $fromAddress = config('mail.from.address');
        $fromName = config('mail.from.name');
        $from = $fromName ? sprintf('%s <%s>', $fromName, $fromAddress) : $fromAddress;

        Http::withBasicAuth('api', $secret)
            ->asMultipart()
            ->timeout(15)
            ->post($endpoint.'/v3/'.$domain.'/messages', [
                [
                    'name' => 'from',
                    'contents' => $from,
                ],
                [
                    'name' => 'to',
                    'contents' => $notifiable->getEmailForPasswordReset(),
                ],
                [
                    'name' => 'subject',
                    'contents' => $message['subject'],
                ],
                [
                    'name' => 'text',
                    'contents' => $message['text'],
                ],
                [
                    'name' => 'html',
                    'contents' => $message['html'],
                ],
            ])
            ->throw();
    }
}
