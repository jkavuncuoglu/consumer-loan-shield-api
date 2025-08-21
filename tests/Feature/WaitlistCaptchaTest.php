<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;
use Mockery\MockInterface;
use App\Support\Security\CaptchaVerifier;
use App\Support\Security\CaptchaSettingsRepository;
use App\Domain\Users\Application\UseCases\AddEmailToWaitlist;

class WaitlistCaptchaTest extends TestCase
{
    public function test_waitlist_submission_succeeds_when_captcha_passes(): void
    {
        $this->mock(CaptchaSettingsRepository::class, function (MockInterface $mock) {
            $mock->shouldReceive('getAll')->once()->andReturn([
                'enabled' => true,
                'provider' => 'recaptcha_v3',
                'secret_key' => 'secret',
                'v3_min_score' => 0.5,
                'actions' => ['waitlist' => 'waitlist'],
            ]);
        });

        $this->mock(CaptchaVerifier::class, function (MockInterface $mock) {
            $mock->shouldReceive('verify')
                ->once()
                ->andReturn(['ok' => true, 'reason' => 'ok']);
        });

        $this->mock(AddEmailToWaitlist::class, function (MockInterface $mock) {
            $mock->shouldReceive('handle')->once();
        });

        $response = $this->postJson('/waitlist', [
            'email' => 'alice@example.com',
            'captcha_token' => 'token-123',
            'source' => 'coming_soon',
        ]);

        $response->assertOk()
            ->assertJson([
                'status' => 'ok',
            ]);
    }

    public function test_waitlist_submission_fails_when_captcha_fails(): void
    {
        $this->mock(CaptchaSettingsRepository::class, function (MockInterface $mock) {
            $mock->shouldReceive('getAll')->once()->andReturn([
                'enabled' => true,
                'provider' => 'recaptcha_v3',
                'secret_key' => 'secret',
                'v3_min_score' => 0.5,
                'actions' => ['waitlist' => 'waitlist'],
            ]);
        });

        $this->mock(CaptchaVerifier::class, function (MockInterface $mock) {
            $mock->shouldReceive('verify')
                ->once()
                ->andReturn(['ok' => false, 'reason' => 'recaptcha_fail']);
        });

        $this->mock(AddEmailToWaitlist::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('handle');
        });

        $response = $this->postJson('/waitlist', [
            'email' => 'alice@example.com',
            'captcha_token' => 'bad-token',
            'source' => 'coming_soon',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'CAPTCHA verification failed',
            ]);
    }

    public function test_waitlist_submission_succeeds_when_captcha_disabled(): void
    {
        $this->mock(CaptchaSettingsRepository::class, function (MockInterface $mock) {
            $mock->shouldReceive('getAll')->once()->andReturn([
                'enabled' => false,
                'actions' => ['waitlist' => 'waitlist'],
            ]);
        });

        // Verifier is not called when captcha is disabled
        $this->mock(AddEmailToWaitlist::class, function (MockInterface $mock) {
            $mock->shouldReceive('handle')->once();
        });

        $response = $this->postJson('/waitlist', [
            'email' => 'alice@example.com',
            'source' => 'coming_soon',
        ]);

        $response->assertOk()
            ->assertJson([
                'status' => 'ok',
            ]);
    }
}
