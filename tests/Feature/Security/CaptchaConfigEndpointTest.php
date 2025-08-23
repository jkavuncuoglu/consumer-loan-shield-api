<?php

namespace Tests\Feature\Security;

use App\Domain\Security\Application\Services\GetCaptchaConfigService;
use App\Domain\Security\Domain\Repositories\CaptchaSettingsRepository;
use App\Http\Controllers\Api\SecurityController;
use Illuminate\Http\Request;
use Tests\TestCase;

class CaptchaConfigEndpointTest extends TestCase
{
    public function test_controller_returns_shaped_json(): void
    {
        // Stub Repo to return predictable values
        $repo = new class () implements CaptchaSettingsRepository {
            public function __construct()
            {
            }

            public function getAll(): array
            {
                return [
                    'enabled' => true,
                    'provider' => 'recaptcha_v3',
                    'site_key' => 'site_key_123',
                    'v3_min_score' => 0.7,
                    'actions' => ['comment' => 'comment', 'contact' => 'contact'],
                    'honeypot_enabled' => true,
                    'honeypot_field' => 'company',
                    'min_submit_seconds' => 3,
                ];
            }

            public function setAll(array $values): void
            {
                // no-op for test
            }
        };

        $controller = new SecurityController();
        $request = Request::create('/api/security/captcha-config', 'GET');
        $service = new GetCaptchaConfigService();

        $response = $controller->captchaConfig($request, $repo, $service);

        $this->assertSame(200, $response->getStatusCode());

        $data = $response->getData(true);
        $this->assertSame([
            'enabled' => true,
            'provider' => 'recaptcha_v3',
            'site_key' => 'site_key_123',
            'v3_min_score' => 0.7,
            'actions' => ['comment' => 'comment', 'contact' => 'contact'],
            'honeypot_enabled' => true,
            'honeypot_field' => 'company',
            'min_submit_seconds' => 3,
        ], $data);
    }
}
