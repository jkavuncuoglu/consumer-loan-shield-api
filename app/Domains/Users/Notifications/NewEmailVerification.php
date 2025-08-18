<?php

namespace App\Domains\Users\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewEmailVerification extends Notification
{
    use Queueable;

    public function __construct(
        protected $user,
        protected string $verificationUrl
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verify your new email address')
            ->greeting('Hello!')
            ->line('You requested to add this email address to your account. Please verify it by clicking the button below.')
            ->action('Verify New Email', $this->verificationUrl)
            ->line('If you did not request this change, you can safely ignore this email.');
    }
}
