<?php

namespace App\Domain\Content\Pages\Presentation\Http\Controllers\Admin;

use App\Domain\Content\Pages\Application\Services\PageServiceContract;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PagesController extends Controller
{
    public function __construct(
        private readonly PageServiceContract $pageService
    ) {}

    public function index(Request $request)
    {
        $filters = [
            'search' => $request->get('search'),
            'status' => $request->get('status'),
            'sort' => $request->get('sort', 'newest'),
        ];

        $data = $this->pageService->getPagesForAdmin($filters);

        return Inertia::render('admin/content/pages/Index', [
            ...$data,
            'search' => $filters['search'],
            'sort' => $filters['sort'],
        ]);
    }

    public function create()
    {
        $templates = $this->pageService->getAvailableTemplates();

        return Inertia::render('admin/content/pages/Create', [
            'templates' => $templates,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:pages,slug',
            'content' => 'required|string',
            'excerpt' => 'nullable|string',
            'status' => 'required|in:draft,published',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string|max:255',
            'canonical_url' => 'nullable|url|max:255',
            'template' => 'required|string|max:50',
            'is_homepage' => 'boolean',
        ]);

        try {
            $result = $this->pageService->createPage($validated);

            return redirect()
                ->route('admin.content.pages.edit', $result['page']->id)
                ->with('success', $result['message']);
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function edit(int $id)
    {
        try {
            $data = $this->pageService->getPageForAdmin($id);

            return Inertia::render('admin/content/pages/Edit', $data);
        } catch (\Exception $e) {
            return redirect()
                ->route('admin.content.pages.index')
                ->withErrors(['error' => 'Page not found.']);
        }
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:pages,slug,' . $id,
            'content' => 'required|string',
            'excerpt' => 'nullable|string',
            'status' => 'required|in:draft,published',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string|max:255',
            'canonical_url' => 'nullable|url|max:255',
            'template' => 'required|string|max:50',
            'is_homepage' => 'boolean',
        ]);

        try {
            $result = $this->pageService->updatePage($id, $validated);

            return back()->with('success', $result['message']);
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(int $id)
    {
        try {
            $this->pageService->deletePage($id);

            return back()->with('success', 'Page deleted successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function restore(int $id)
    {
        try {
            $this->pageService->restorePage($id);

            return back()->with('success', 'Page restored successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function forceDestroy(int $id)
    {
        try {
            $this->pageService->forceDeletePage($id);

            return redirect()
                ->route('admin.content.pages.index')
                ->with('success', 'Page permanently deleted.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function setHomepage(int $id)
    {
        try {
            $this->pageService->setAsHomepage($id);

            return back()->with('success', 'Page set as homepage successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}