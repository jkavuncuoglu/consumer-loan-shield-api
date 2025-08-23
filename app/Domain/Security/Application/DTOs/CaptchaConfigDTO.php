<?php

namespace App\Domain\Security\Application\DTOs;

/**
 * Application DTO representing safe Captcha configuration exposed to clients.
 */
final class CaptchaConfigDTO
{
    public function __construct(
        public bool $enabled,
        public string $provider,
        public string $siteKey,
        public float $v3MinScore,
        /** @var array<string,string> */
        public array $actions,
        public bool $honeypotEnabled,
        public string $honeypotField,
        public int $minSubmitSeconds,
    ) {
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'enabled' => $this->enabled,
            'provider' => $this->provider,
            'site_key' => $this->siteKey,
            'v3_min_score' => $this->v3MinScore,
            'actions' => $this->actions,
            'honeypot_enabled' => $this->honeypotEnabled,
            'honeypot_field' => $this->honeypotField,
            'min_submit_seconds' => $this->minSubmitSeconds,
        ];
    }
}
