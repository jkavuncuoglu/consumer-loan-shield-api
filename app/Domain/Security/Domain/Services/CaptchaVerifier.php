<?php

namespace App\Domain\Security\Domain\Services;

interface CaptchaVerifier
{
    /**
     * Verify a captcha token for a given action based on provided settings.
     *
     * @param string $token
     * @param string $action
     * @param array<string,mixed> $settings
     * @return array{ok:bool,reason:string}
     */
    public function verify(string $token, string $action, array $settings = []): array;
}
