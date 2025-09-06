<?php

namespace App\Domain\Admin\Settings\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Security\CaptchaSettingsRepository;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CaptchaSettingsController extends Controller
{
    public function __construct(private CaptchaSettingsRepository $settings)
    {
    }

    public function index(): Response
    {
        return Inertia::render('admin/settings/CaptchaSettings', [
            'title' => 'CAPTCHA & Anti-bot Settings',
            'settings' => $this->settings->getAll(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'provider' => ['required', 'in:recaptcha_v3,hcaptcha'],
            'site_key' => ['nullable', 'string', 'max:255'],
            'secret_key' => ['nullable', 'string', 'max:255'],
            'v3_min_score' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'actions.comment' => ['nullable', 'string', 'max:50'],
            'actions.contact' => ['nullable', 'string', 'max:50'],
            'honeypot_enabled' => ['required', 'boolean'],
            'honeypot_field' => ['required', 'string', 'max:50'],
            'min_submit_seconds' => ['required', 'integer', 'min:0', 'max:30'],
        ]);
        // normalize defaults
        $data['actions'] = array_merge([
            'comment' => 'comment',
            'contact' => 'contact',
        ], $data['actions'] ?? []);
        $this->settings->setAll($data);

        return back()->with('success', 'Security settings updated.');
    }
}
