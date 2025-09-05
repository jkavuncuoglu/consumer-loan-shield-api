<?php

namespace App\Domain\CallToAction\Presentation\Http\Controllers\Api;

use App\Domain\CallToAction\Infrastructure\Repositories\SettingsRepository;
use App\Domain\CallToAction\Models\CallToAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CtaTrackingController extends Controller
{
    public function __construct(private SettingsRepository $settings)
    {
    }

    public function impression(Request $request, int $ctaId): Response
    {
        $cfg = $this->settings->getAll();
        if (!($cfg['tracking_enabled'] ?? true)) {
            return response()->noContent();
        }
        $cta = CallToAction::find($ctaId);
        if ($cta) {
            $cta->increment('impression_count');
        }

        return response()->noContent();
    }

    public function click(Request $request, int $ctaId): Response
    {
        $cfg = $this->settings->getAll();
        if (!($cfg['tracking_enabled'] ?? true)) {
            return response()->noContent();
        }
        $cta = CallToAction::find($ctaId);
        if ($cta) {
            $cta->increment('click_count');
        }

        return response()->noContent();
    }
}