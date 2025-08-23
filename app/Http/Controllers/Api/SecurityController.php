<?php

namespace App\Http\Controllers\Api;

use App\Domain\Security\Application\Services\GetCaptchaConfigService;
use App\Domain\Security\Domain\Repositories\CaptchaSettingsRepository;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SecurityController extends Controller
{
    public function captchaConfig(
        Request $request,
        CaptchaSettingsRepository $repo,
        GetCaptchaConfigService $service,
    ) {
        $settings = $repo->getAll();
        $dto = $service->buildDTO($settings);

        return response()->json($dto->toArray());
    }
}
