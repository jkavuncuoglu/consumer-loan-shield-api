<?php

namespace App\Domain\Users\Presentation\Http\Controllers;

use App\Domain\Users\Application\UseCases\AddEmailToWaitlist;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class WaitlistController extends Controller
{
    public function __construct(private readonly AddEmailToWaitlist $useCase)
    {
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc,dns', 'max:255'],
            'source' => ['nullable', 'string', 'max:50'],
            'captcha_token' => ['nullable', 'string'],
        ]);

        // CAPTCHA verification using existing security settings
        try {
            $settings = app(\App\Support\Security\CaptchaSettingsRepository::class)->getAll();
            if (!empty($settings['enabled'])) {
                $action = (string)($settings['actions']['waitlist'] ?? 'waitlist');
                $ver = app(\App\Support\Security\CaptchaVerifier::class)->verify((string)($validated['captcha_token'] ?? ''), $action, $settings);
                if (!($ver['ok'] ?? false)) {
                    return response()->json(['message' => 'CAPTCHA verification failed'], 422);
                }
            }
        } catch (\Throwable $e) {
            // In case settings are misconfigured, fail closed
            return response()->json(['message' => 'CAPTCHA verification failed'], 422);
        }

        $meta = [
            'source' => $validated['source'] ?? 'coming_soon',
            'ip' => (string) $request->ip(),
            'user_agent' => (string) $request->userAgent(),
        ];

        $this->useCase->handle($validated['email'], $meta);

        return response()->json(['status' => 'ok']);
    }
}
