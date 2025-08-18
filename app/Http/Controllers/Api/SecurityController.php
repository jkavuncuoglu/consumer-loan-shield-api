<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Security\CaptchaSettingsRepository;
use Illuminate\Http\Request;

class SecurityController extends Controller
{
    public function captchaConfig(Request $request, CaptchaSettingsRepository $repo)
    {
        $settings = $repo->getAll();
        // Expose only safe fields to the client
        return response()->json([
            'enabled' => (bool)($settings['enabled'] ?? false),
            'provider' => (string)($settings['provider'] ?? 'recaptcha_v3'),
            'site_key' => (string)($settings['site_key'] ?? ''),
            'v3_min_score' => (float)($settings['v3_min_score'] ?? 0.5),
            'actions' => $settings['actions'] ?? ['comment' => 'comment', 'contact' => 'contact'],
            'honeypot_enabled' => (bool)($settings['honeypot_enabled'] ?? true),
            'honeypot_field' => (string)($settings['honeypot_field'] ?? 'company'),
            'min_submit_seconds' => (int)($settings['min_submit_seconds'] ?? 2),
        ]);
    }
}
