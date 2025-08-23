<?php

namespace App\Domain\Security\Application\Services;

use App\Domain\Security\Application\DTOs\CaptchaConfigDTO;

/**
 * Application service: shapes raw settings into a safe DTO.
 * Keeps controllers thin and avoids business logic in adapters.
 */
class GetCaptchaConfigService
{
    /**
     * @param array<string,mixed> $settings
     */
    public function buildDTO(array $settings): CaptchaConfigDTO
    {
        $enabled = (bool)($settings['enabled'] ?? false);
        $provider = (string)($settings['provider'] ?? 'recaptcha_v3');
        $siteKey = (string)($settings['site_key'] ?? '');
        $v3MinScore = (float)($settings['v3_min_score'] ?? 0.5);
        $actionsRaw = $settings['actions'] ?? ['comment' => 'comment', 'contact' => 'contact'];

        // Ensure actions is a string -> string map
        $actions = [];
        if (is_array($actionsRaw)) {
            foreach ($actionsRaw as $k => $v) {
                $actions[(string)$k] = (string)$v;
            }
        }

        $honeypotEnabled = (bool)($settings['honeypot_enabled'] ?? true);
        $honeypotField = (string)($settings['honeypot_field'] ?? 'company');
        $minSubmitSeconds = (int)($settings['min_submit_seconds'] ?? 2);

        return new CaptchaConfigDTO(
            enabled: $enabled,
            provider: $provider,
            siteKey: $siteKey,
            v3MinScore: $v3MinScore,
            actions: $actions,
            honeypotEnabled: $honeypotEnabled,
            honeypotField: $honeypotField,
            minSubmitSeconds: $minSubmitSeconds,
        );
        }
}
