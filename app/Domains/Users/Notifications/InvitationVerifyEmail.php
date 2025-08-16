<?php

namespace App\Domains\Users\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Carbon;

class InvitationVerifyEmail extends BaseVerifyEmail
{
    public function __construct(protected bool $forceReset = false)
    {
    }

    protected function verificationUrl($notifiable): string
    {
        $routeName = 'invite.verify';

        $temporarySignedUrl = URL::temporarySignedRoute(
            $routeName,
            now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
                'force_reset' => $this->forceReset ? 1 : 0,
            ]
        );

        return $temporarySignedUrl;
    }

    public function toMail($notifiable): MailMessage
    {
        $url = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Confirm your email address')
            ->greeting('Welcome to '.config('app.name').'!')
            ->line('Please confirm your email address by clicking the button below.')
            ->action('Confirm Email', $url)
            ->line('If you did not expect this email, no further action is required.');
    }
}
