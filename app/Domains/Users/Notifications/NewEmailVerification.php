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
        protected string $verificationUrl,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = trim(((string)($notifiable->first_name ?? '')) . ' ' . ((string)($notifiable->last_name ?? '')));
        if ($name === '') {
            $name = (string)($notifiable->name ?? $notifiable->email ?? 'there');
        }

        return (new MailMessage())
            ->subject('Verify your new email address')
            ->view('emails.system', [
                'name' => $name,
                'headline' => 'Verify your new email address',
                'intro' => 'You requested to add this email address to your account. Please verify it by clicking the button below.',
                'ctaText' => 'Verify New Email',
                'ctaUrl' => $this->verificationUrl,
                'footerNote' => 'If you did not request this change, you can safely ignore this email.',
            ]);
    }
}
