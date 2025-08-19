<?php

namespace App\Mail;

use App\Domains\Users\Models\User as AppUser;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MaintenanceModeEnabled extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $secret,
        public string $bypassUrl,
        public ?AppUser $initiatedBy = null
    ) {
    }

    public function build()
    {
        return $this->subject('Maintenance Mode Enabled')
            ->view('emails.maintenance_enabled')
            ->with([
                'secret' => $this->secret,
                'bypassUrl' => $this->bypassUrl,
                'initiatedBy' => $this->initiatedBy,
                'appName' => config('app.name'),
                'environment' => config('app.env'),
            ]);
    }
}
