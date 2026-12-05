<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApiPasswordResetCodeNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $code, private readonly int $expiryMinutes = 60)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject(translate('Password reset code'))
            ->line(translate('Use this code to reset your password:'))
            ->line($this->code)
            ->line(str_replace(':minutes', (string) $this->expiryMinutes, translate('This code expires in :minutes minutes.')));
    }
}
