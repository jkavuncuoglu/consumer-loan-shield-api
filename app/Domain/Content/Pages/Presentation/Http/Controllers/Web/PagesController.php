<?php

namespace App\Domain\Content\Pages\Presentation\Http\Controllers\Web;

use App\Domain\Content\Pages\Application\Services\PageServiceContract;
use App\Http\Controllers\Controller;
use Inertia\Inertia;

class PagesController extends Controller
{
    public function __construct(
        private readonly PageServiceContract $pageService
    ) {}

    public function homepage()
    {
        try {
            $data = $this->pageService->getHomepage();

            if ($data['page']) {
                return Inertia::render('Page', $data);
            }

            // Fallback to default welcome page
            return Inertia::render('Welcome');
        } catch (\Exception $e) {
            return Inertia::render('Welcome');
        }
    }

    public function show(string $slug)
    {
        try {
            $data = $this->pageService->getPageBySlug($slug);

            return Inertia::render('Page', $data);
        } catch (\Exception $e) {
            abort(404);
        }
    }
}