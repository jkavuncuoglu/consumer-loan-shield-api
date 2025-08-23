<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use App\Domain\Security\Infrastructure\Services\HttpCaptchaVerifier;

class HttpCaptchaVerifierTest extends TestCase
{
    public function test_disabled_returns_ok_without_http_call(): void
    {
        $verifier = new HttpCaptchaVerifier();

        $res = $verifier->verify('any', 'waitlist', ['enabled' => false]);

        $this->assertTrue($res['ok']);
        $this->assertSame('disabled', $res['reason']);
    }

    public function test_recaptcha_success_with_score_and_action(): void
    {
        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'score' => 0.9,
                'action' => 'waitlist',
            ], 200),
        ]);

        $verifier = new HttpCaptchaVerifier();
        $res = $verifier->verify('token', 'waitlist', [
            'enabled' => true,
            'provider' => 'recaptcha_v3',
            'secret_key' => 'secret',
            'v3_min_score' => 0.5,
        ]);

        $this->assertTrue($res['ok']);
        $this->assertSame('ok', $res['reason']);
    }

    public function test_hcaptcha_failure_http_error(): void
    {
        Http::fake([
            'hcaptcha.com/siteverify' => Http::response('', 500),
        ]);

        $verifier = new HttpCaptchaVerifier();
        $res = $verifier->verify('token', 'waitlist', [
            'enabled' => true,
            'provider' => 'hcaptcha',
            'secret_key' => 'secret',
        ]);

        $this->assertFalse($res['ok']);
        $this->assertSame('hcaptcha_http_error', $res['reason']);
    }

    public function test_missing_token_or_secret_fails(): void
    {
        $verifier = new HttpCaptchaVerifier();
        $res = $verifier->verify('', 'waitlist', [
            'enabled' => true,
            'provider' => 'recaptcha_v3',
            'secret_key' => '',
        ]);

        $this->assertFalse($res['ok']);
        $this->assertSame('missing_token_or_secret', $res['reason']);
    }
}
