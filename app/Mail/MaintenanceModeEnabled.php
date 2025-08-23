<?php

namespace App\Mail;

use App\Domains\Users\Models\User as AppUser;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MaintenanceModeEnabled extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $secret,
        public string $bypassUrl,
        public ?AppUser $initiatedBy = null,
    ) {
    }

    public function build()
    {
        $appName = config('app.name');
        $environment = config('app.env');
        $initiator = $this->initiatedBy;

        return $this->subject('Maintenance Mode Enabled')
            ->view('emails.system', [
                'name' => 'there',
                'headline' => "{$appName} is now in maintenance mode ({$environment})",
                'intro' => 'The application has been put into maintenance mode to perform updates or maintenance tasks.',
                'message' => sprintf(
                    'A bypass URL has been generated so you can access the site while it is down.\n\nSecret: <code>%s</code><br>Bypass URL: <a href="%s">%s</a>%s',
                    e($this->secret),
                    e($this->bypassUrl),
                    e($this->bypassUrl),
                    $initiator ? sprintf('<br>Initiated by: %s', e(trim(($initiator->first_name ?? '') . ' ' . ($initiator->last_name ?? '')) ?: ($initiator->email ?? ''))) : '',
                ),
                'ctaText' => 'Open Bypass Link',
                'ctaUrl' => $this->bypassUrl,
                'details' => [
                    ['label' => 'Environment', 'value' => $environment],
                    ['label' => 'Secret', 'value' => $this->secret],
                ],
                'footerNote' => 'Keep this email secure. Do not share the secret or bypass URL publicly.',
            ]);
    }
}
