<?php

namespace App\Domain\Admin\Settings\Presentation\Http\Controllers;

use App\Domain\Users\Models\User;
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
            'maintenance_display' => $this->getMaintenanceDisplay(),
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
            'maintenance_display' => ['nullable', 'in:maintenance,coming_soon'],
            'dark_mode_default' => ['boolean'],
        ]);

        $enable = (bool) ($validated['maintenance_mode'] ?? false);
        $isDown = app()->isDownForMaintenance();
        $display = $validated['maintenance_display'] ?? 'maintenance';

        // Persist selection regardless of current mode so handler can read it
        $this->setMaintenanceDisplay($display);

        if ($enable && ! $isDown) {
            // Generate UUID secret and enable maintenance mode with bypass
            $secret = (string) Str::uuid();
            // We don't need to set a render view; our exception handler will choose based on the persisted flag
            Artisan::call('down', ['--secret' => $secret]);

            $bypassUrl = url($secret);
            $initiator = $request->user();

            // Notify all superadmins with the UUID and bypass URL
            $superadmins = User::role('superadmin')->get(['id', 'email', 'first_name', 'last_name']);
            foreach ($superadmins as $recipient) {
                Mail::to($recipient->email)->send(
                    new MaintenanceModeEnabled($secret, $bypassUrl, $initiator),
                );
            }

            // Immediately render the page with the secret so the admin can access the site
            return Inertia::render('admin/settings/SiteSettings', [
                'title' => 'Site Settings',
                'settings' => [
                    'site_name' => $validated['site_name'],
                    'maintenance_mode' => true,
                    'maintenance_display' => $display,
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

        if ($enable && $isDown) {
            // Already in maintenance: update display preference (handled by exception renderer)
            return back()->with('success', 'Maintenance settings updated.');
        }

        if (! $enable && $isDown) {
            Artisan::call('up');

            return back()->with('success', 'Maintenance mode disabled.');
        }

        // No change in maintenance mode; just confirm save
        return back()->with('success', 'Settings updated.');
    }

    private function getMaintenanceDisplay(): string
    {
        try {
            $path = storage_path('framework/maintenance_display.json');
            if (is_file($path)) {
                $data = json_decode((string) file_get_contents($path), true);
                $display = is_array($data) ? ($data['display'] ?? null) : null;
                if (in_array($display, ['maintenance', 'coming_soon'], true)) {
                    return $display;
                }
            }
        } catch (\Throwable $e) {
            // ignore and fall back
        }

        return 'maintenance';
    }

    private function setMaintenanceDisplay(string $display): void
    {
        $value = in_array($display, ['maintenance', 'coming_soon'], true) ? $display : 'maintenance';
        $dir = storage_path('framework');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $path = $dir . DIRECTORY_SEPARATOR . 'maintenance_display.json';
        @file_put_contents($path, json_encode(['display' => $value]));
    }
}
