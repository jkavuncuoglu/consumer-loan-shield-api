<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController
{
    public function index(): Response
    {
        // Example placeholder settings
        $settings = [
            'site_name' => config('app.name'),
            'maintenance_mode' => false,
            'dark_mode_default' => false,
        ];

        return Inertia::render('admin/Settings', [
            'title' => 'Admin Settings',
            'settings' => $settings,
        ]);
    }

    public function update(Request $request)
    {
        // Placeholder validation & no-op save
        $request->validate([
            'site_name' => ['required', 'string', 'max:255'],
            'maintenance_mode' => ['boolean'],
            'dark_mode_default' => ['boolean'],
        ]);

        return back()->with('success', 'Settings updated (demo).');
    }
}
