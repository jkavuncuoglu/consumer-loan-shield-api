<?php

namespace App\Domain\Content\Application\Services;

use App\Domain\Content\Models\Navigation;
use App\Domain\Content\Pages\Models\Page;
use App\Domain\Content\Posts\Models\Post;
use Illuminate\Support\Facades\DB;

class NavigationService implements NavigationServiceContract
{
    public function getNavigationByLocation(string $location = 'main'): array
    {
        $items = Navigation::query()
            ->with(['children' => function ($query) {
                $query->active()->ordered();
            }, 'page:id,title,slug', 'post:id,title,slug'])
            ->active()
            ->byLocation($location)
            ->rootItems()
            ->ordered()
            ->get();

        return [
            'navigation' => $this->buildNavigationTree($items),
            'location' => $location,
        ];
    }

    public function getNavigationForPublic(string $location = 'main'): array
    {
        return $this->getNavigationByLocation($location);
    }

    public function getNavigationForAdmin(): array
    {
        $items = Navigation::query()
            ->with(['children', 'page:id,title,slug', 'post:id,title,slug'])
            ->orderBy('menu_location')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('menu_location');

        return [
            'navigation' => $items,
            'locations' => $this->getMenuLocations(),
        ];
    }

    public function createNavigationItem(array $data): array
    {
        DB::beginTransaction();

        try {
            // Set sort order if not provided
            if (!isset($data['sort_order'])) {
                $maxOrder = Navigation::where('menu_location', $data['menu_location'])
                    ->where('parent_id', $data['parent_id'] ?? null)
                    ->max('sort_order');
                $data['sort_order'] = ($maxOrder ?? 0) + 1;
            }

            // Generate URL based on type
            $data = $this->generateUrl($data);

            $item = Navigation::create($data);

            DB::commit();

            return [
                'item' => $item->load(['page:id,title,slug', 'post:id,title,slug']),
                'message' => 'Navigation item created successfully.',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function updateNavigationItem(int $id, array $data): array
    {
        DB::beginTransaction();

        try {
            $item = Navigation::findOrFail($id);

            // Generate URL based on type
            $data = $this->generateUrl($data);

            $item->update($data);

            DB::commit();

            return [
                'item' => $item->load(['page:id,title,slug', 'post:id,title,slug']),
                'message' => 'Navigation item updated successfully.',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function deleteNavigationItem(int $id): bool
    {
        $item = Navigation::findOrFail($id);
        return $item->delete();
    }

    public function reorderNavigationItems(array $items): bool
    {
        DB::beginTransaction();

        try {
            foreach ($items as $item) {
                Navigation::where('id', $item['id'])
                    ->update([
                        'sort_order' => $item['sort_order'],
                        'parent_id' => $item['parent_id'] ?? null,
                    ]);
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function getMenuLocations(): array
    {
        return [
            'main' => 'Main Navigation',
            'footer' => 'Footer Navigation',
            'sidebar' => 'Sidebar Navigation',
            'mobile' => 'Mobile Navigation',
        ];
    }

    public function getNavigationTree(string $location = 'main'): array
    {
        $items = Navigation::query()
            ->with(['children.children', 'page:id,title,slug', 'post:id,title,slug'])
            ->active()
            ->byLocation($location)
            ->rootItems()
            ->ordered()
            ->get();

        return [
            'tree' => $this->buildNavigationTree($items),
            'location' => $location,
        ];
    }

    public function getAvailableContent(): array
    {
        $pages = Page::query()
            ->where('status', 'published')
            ->orderBy('title')
            ->get(['id', 'title', 'slug']);

        $posts = Post::query()
            ->where('status', 'published')
            ->orderBy('title')
            ->get(['id', 'title', 'slug']);

        return [
            'pages' => $pages,
            'posts' => $posts,
        ];
    }

    private function buildNavigationTree($items): array
    {
        return $items->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'url' => $item->full_url,
                'target' => $item->target,
                'css_class' => $item->css_class,
                'icon' => $item->icon,
                'is_active' => $item->is_active,
                'type' => $item->type,
                'children' => $item->children ? $this->buildNavigationTree($item->children) : [],
            ];
        })->toArray();
    }

    private function generateUrl(array $data): array
    {
        switch ($data['type']) {
            case 'page':
                if (!empty($data['page_id'])) {
                    $page = Page::find($data['page_id']);
                    $data['url'] = $page ? route('pages.show', $page->slug) : null;
                    $data['post_id'] = null;
                }
                break;

            case 'post':
                if (!empty($data['post_id'])) {
                    $post = Post::find($data['post_id']);
                    $data['url'] = $post ? route('blog.show', $post->slug) : null;
                    $data['page_id'] = null;
                }
                break;

            case 'external':
                $data['page_id'] = null;
                $data['post_id'] = null;
                break;

            case 'custom':
                $data['page_id'] = null;
                $data['post_id'] = null;
                break;
        }

        return $data;
    }
}