<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Notifications\Channels\MailgunChannel;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected string $token
    ) {
    }

    public function via(object $notifiable): array
    {
        return [MailgunChannel::class];
    }

    public function toMailgun(object $notifiable): array
    {
        $resetUrl = rtrim(config('app.frontend_url'), '/').'/reset-password?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return [
            'subject' => 'Reset Your Password',
            'text' => implode(PHP_EOL.PHP_EOL, [
                'You are receiving this email because we received a password reset request for your account.',
                'Reset your password here: '.$resetUrl,
                'This password reset link will expire in 60 minutes.',
                'If you did not request a password reset, no further action is required.',
            ]),
            'html' => '<p>You are receiving this email because we received a password reset request for your account.</p>'
                .'<p><a href="'.e($resetUrl).'">Reset Password</a></p>'
                .'<p>This password reset link will expire in 60 minutes.</p>'
                .'<p>If you did not request a password reset, no further action is required.</p>',
        ];
    }
}
