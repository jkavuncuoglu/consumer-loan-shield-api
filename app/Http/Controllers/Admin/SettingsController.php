<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Users\Models\User;
use App\Mail\MaintenanceModeEnabled;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController
{
    public function index(): Response
    {
        // Reflect the actual maintenance state
        $settings = [
            'site_name' => config('app.name'),
            'maintenance_mode' => app()->isDownForMaintenance(),
            'dark_mode_default' => false,
        ];

        return Inertia::render('admin/settings/SiteSettings', [
            'title' => 'Site Settings',
            'settings' => $settings,
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:255'],
            'maintenance_mode' => ['boolean'],
            'dark_mode_default' => ['boolean'],
        ]);

        $enable = (bool) ($validated['maintenance_mode'] ?? false);
        $isDown = app()->isDownForMaintenance();

        if ($enable && ! $isDown) {
            // Generate UUID secret and enable maintenance mode with bypass
            $secret = (string) Str::uuid();
            Artisan::call('down', ['--secret' => $secret]);

            $bypassUrl = url($secret);
            $initiator = $request->user();

            // Notify all superadmins with the UUID and bypass URL
            $superadmins = User::role('superadmin')->get(['id', 'email', 'first_name', 'last_name']);
            foreach ($superadmins as $recipient) {
                Mail::to($recipient->email)->send(
                    new MaintenanceModeEnabled($secret, $bypassUrl, $initiator)
                );
            }

            // Immediately render the page with the secret so the admin can access the site
            return Inertia::render('admin/settings/SiteSettings', [
                'title' => 'Site Settings',
                'settings' => [
                    'site_name' => $validated['site_name'],
                    'maintenance_mode' => true,
                    'dark_mode_default' => (bool) ($validated['dark_mode_default'] ?? false),
                ],
                'maintenance' => [
                    'enabled' => true,
                    'secret' => $secret,
                    'bypass_url' => $bypassUrl,
                ],
                'success' => 'Maintenance mode enabled. Superadmins have been emailed the UUID and bypass URL.',
            ]);
        }

        if (! $enable && $isDown) {
            Artisan::call('up');

            return back()->with('success', 'Maintenance mode disabled.');
        }

        // No change in maintenance mode; just confirm save
        return back()->with('success', 'Settings updated.');
    }
}
