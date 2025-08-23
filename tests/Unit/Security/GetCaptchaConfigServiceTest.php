<?php

namespace Tests\Unit\Security;

use App\Domain\Security\Application\DTOs\CaptchaConfigDTO;
use App\Domain\Security\Application\Services\GetCaptchaConfigService;
use PHPUnit\Framework\TestCase;

class GetCaptchaConfigServiceTest extends TestCase
{
    public function test_build_dto_with_full_settings(): void
    {
        $service = new GetCaptchaConfigService();

        $settings = [
            'enabled' => 1,
            'provider' => 'recaptcha_v3',
            'site_key' => 'abc123',
            'v3_min_score' => 0.9,
            'actions' => ['comment' => 'comment', 'contact' => 'contact'],
            'honeypot_enabled' => false,
            'honeypot_field' => 'company_name',
            'min_submit_seconds' => 4,
        ];

        $dto = $service->buildDTO($settings);

        $this->assertInstanceOf(CaptchaConfigDTO::class, $dto);
        $this->assertTrue($dto->enabled);
        $this->assertSame('recaptcha_v3', $dto->provider);
        $this->assertSame('abc123', $dto->siteKey);
        $this->assertSame(0.9, $dto->v3MinScore);
        $this->assertSame(['comment' => 'comment', 'contact' => 'contact'], $dto->actions);
        $this->assertFalse($dto->honeypotEnabled);
        $this->assertSame('company_name', $dto->honeypotField);
        $this->assertSame(4, $dto->minSubmitSeconds);
    }

    public function test_build_dto_with_defaults_and_casts(): void
    {
        $service = new GetCaptchaConfigService();

        // Deliberately provide partial/incorrect types to verify casting and defaults
        $settings = [
            'enabled' => '0',
            // provider missing -> default 'recaptcha_v3'
            'site_key' => 999, // cast to string
            // v3_min_score missing -> default 0.5
            'actions' => ['signup' => 123], // values cast to string
            // honeypot_enabled missing -> default true
            // honeypot_field missing -> default 'company'
            // min_submit_seconds missing -> default 2
        ];

        $dto = $service->buildDTO($settings);

        $this->assertFalse($dto->enabled);
        $this->assertSame('recaptcha_v3', $dto->provider);
        $this->assertSame('999', $dto->siteKey);
        $this->assertSame(0.5, $dto->v3MinScore);
        $this->assertSame(['signup' => '123'], $dto->actions);
        $this->assertTrue($dto->honeypotEnabled);
        $this->assertSame('company', $dto->honeypotField);
        $this->assertSame(2, $dto->minSubmitSeconds);

        $this->assertSame([
            'enabled' => false,
            'provider' => 'recaptcha_v3',
            'site_key' => '999',
            'v3_min_score' => 0.5,
            'actions' => ['signup' => '123'],
            'honeypot_enabled' => true,
            'honeypot_field' => 'company',
            'min_submit_seconds' => 2,
        ], $dto->toArray());
    }
}
