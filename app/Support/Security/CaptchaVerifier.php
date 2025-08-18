<?php

namespace App\Support\Security;

use Illuminate\Support\Facades\Http;

class CaptchaVerifier
{
    public function verify(string $token = null, string $action = null, array $settings = []): array
    {
        $enabled = (bool)($settings['enabled'] ?? false);
        if (!$enabled) {
            return ['ok' => true, 'reason' => 'disabled'];
        }
        $provider = (string)($settings['provider'] ?? 'recaptcha_v3');
        $secret = (string)($settings['secret_key'] ?? '');
        if (empty($token) || empty($secret)) {
            return ['ok' => false, 'reason' => 'missing_token_or_secret'];
        }

        if ($provider === 'hcaptcha') {
            $resp = Http::asForm()->post('https://hcaptcha.com/siteverify', [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => request()->ip(),
            ]);
            if (!$resp->ok()) {
                return ['ok' => false, 'reason' => 'hcaptcha_http_error'];
            }
            $data = $resp->json();
            $success = (bool)($data['success'] ?? false);
            return [
                'ok' => $success,
                'reason' => $success ? 'ok' : 'hcaptcha_fail',
                'provider' => 'hcaptcha',
                'raw' => $data,
            ];
        }

        // Default: Google reCAPTCHA v3
        $resp = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
            'secret' => $secret,
            'response' => $token,
            'remoteip' => request()->ip(),
        ]);
        if (!$resp->ok()) {
            return ['ok' => false, 'reason' => 'recaptcha_http_error'];
        }
        $data = $resp->json();
        $success = (bool)($data['success'] ?? false);
        if (!$success) {
            return [
                'ok' => false,
                'reason' => 'recaptcha_fail',
                'provider' => 'recaptcha_v3',
                'raw' => $data,
            ];
        }
        $score = (float)($data['score'] ?? 0.0);
        $min = (float)($settings['v3_min_score'] ?? 0.5);
        // Optional: validate action if provided
        $actionOk = true;
        if ($action && isset($data['action'])) {
            $actionOk = ($data['action'] === $action);
        }
        $ok = $success && $score >= $min && $actionOk;
        return [
            'ok' => $ok,
            'reason' => $ok ? 'ok' : 'recaptcha_score_or_action_fail',
            'provider' => 'recaptcha_v3',
            'score' => $score,
            'raw' => $data,
        ];
    }
}
