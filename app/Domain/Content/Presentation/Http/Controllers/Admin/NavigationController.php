<?php

namespace App\Domain\Content\Presentation\Http\Controllers\Admin;

use App\Domain\Content\Application\Services\NavigationServiceContract;
use App\Domain\Content\Pages\Application\Services\PageServiceContract;
use App\Domain\Content\Posts\Application\Services\PostServiceContract;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NavigationController extends Controller
{
    public function __construct(
        private readonly NavigationServiceContract $navigationService,
        private readonly PageServiceContract $pageService,
        private readonly PostServiceContract $postService
    ) {}

    public function index()
    {
        $navigation = $this->navigationService->getNavigationForAdmin();
        $locations = $this->navigationService->getMenuLocations();
        $pages = $this->pageService->getPagesForSelection();
        $posts = $this->postService->getPostsForSelection();

        return Inertia::render('admin/content/navigation/Index', [
            'navigation' => $navigation,
            'locations' => $locations,
            'pages' => $pages,
            'posts' => $posts,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:custom,page,post,external',
            'url' => 'nullable|string|max:255',
            'target' => 'required|in:_self,_blank',
            'parent_id' => 'nullable|exists:navigations,id',
            'menu_location' => 'required|string|max:50',
            'css_class' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:50',
            'page_id' => 'nullable|exists:pages,id',
            'post_id' => 'nullable|exists:posts,id',
            'is_active' => 'boolean',
        ]);

        try {
            $result = $this->navigationService->createNavigationItem($validated);

            return back()->with('success', $result['message']);
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:custom,page,post,external',
            'url' => 'nullable|string|max:255',
            'target' => 'required|in:_self,_blank',
            'parent_id' => 'nullable|exists:navigations,id',
            'menu_location' => 'required|string|max:50',
            'css_class' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:50',
            'page_id' => 'nullable|exists:pages,id',
            'post_id' => 'nullable|exists:posts,id',
            'is_active' => 'boolean',
        ]);

        try {
            $result = $this->navigationService->updateNavigationItem($id, $validated);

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
            $this->navigationService->deleteNavigationItem($id);

            return back()->with('success', 'Navigation item deleted successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|integer|exists:navigations,id',
            'items.*.sort_order' => 'required|integer',
            'items.*.parent_id' => 'nullable|integer|exists:navigations,id',
        ]);

        try {
            $this->navigationService->reorderNavigationItems($validated['items']);

            return back()->with('success', 'Navigation order updated successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}