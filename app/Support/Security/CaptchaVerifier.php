<?php

namespace App\Support\Security;

use Illuminate\Contracts\Container\Container;
use App\Domain\Security\Domain\Services\CaptchaVerifier as DomainCaptchaVerifier;

class CaptchaVerifier
{
    public function __construct(
        private Container $app
    ) {
    }

    /**
     * Adapter to Domain-layer verifier.
     *
     * @param string|null $token
     * @param string|null $action
     * @param array<string,mixed> $settings
     * @return array{ok:bool,reason:string}
     */
    public function verify(string $token = null, string $action = null, array $settings = []): array
    {
        /** @var DomainCaptchaVerifier $verifier */
        $verifier = $this->app->make(DomainCaptchaVerifier::class);
        $tok = $token ?? '';
        $act = $action ?? '';
        return $verifier->verify($tok, $act, $settings);
    }
}
