<?php

namespace App\Domain\CallToAction\Presentation\Http\Controllers\Admin;

use App\Domain\CallToAction\Infrastructure\Repositories\SettingsRepository;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CtaSettingsController extends Controller
{
    public function __construct(private SettingsRepository $settings)
    {
    }

    public function index(): Response
    {
        return Inertia::render('admin/content/cta-settings/Index', [
            'settings' => $this->settings->getAll(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'max_per_post' => ['required', 'integer', 'min:0', 'max:10'],
            'auto_inject_enabled' => ['required', 'boolean'],
            'tracking_enabled' => ['required', 'boolean'],
            'disclosure_enabled' => ['required', 'boolean'],
            'disclosure_text' => ['nullable', 'string', 'max:1000'],
        ]);
        $this->settings->setAll($data);

        return back()->with('success', 'CTA settings updated');
    }
}