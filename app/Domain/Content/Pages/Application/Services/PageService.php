<?php

namespace App\Domain\Content\Pages\Application\Services;

use App\Domain\Content\Pages\Models\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PageService implements PageServiceContract
{
    public function getPagesForAdmin(array $filters = []): array
    {
        $query = Page::query()
            ->with(['author:id,first_name,last_name,email'])
            ->withTrashed();

        // Apply search filter
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        // Apply status filter
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'deleted') {
                $query->onlyTrashed();
            } else {
                $query->where('status', $filters['status']);
            }
        }

        // Apply sorting
        $sort = $filters['sort'] ?? 'newest';
        switch ($sort) {
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            case 'title_az':
                $query->orderBy('title', 'asc');
                break;
            case 'title_za':
                $query->orderBy('title', 'desc');
                break;
            case 'updated':
                $query->orderBy('updated_at', 'desc');
                break;
            default:
                $query->orderBy('created_at', 'desc');
        }

        $pages = $query->paginate(15);

        return [
            'pages' => $pages->items(),
            'pagination' => [
                'current_page' => $pages->currentPage(),
                'last_page' => $pages->lastPage(),
                'per_page' => $pages->perPage(),
                'total' => $pages->total(),
                'from' => $pages->firstItem(),
                'to' => $pages->lastItem(),
            ],
        ];
    }

    public function getPageForAdmin(int $id): array
    {
        $page = Page::withTrashed()->with(['author:id,first_name,last_name,email'])->findOrFail($id);

        return [
            'page' => $page,
            'templates' => $this->getAvailableTemplates(),
        ];
    }

    public function getPageBySlug(string $slug): array
    {
        $page = Page::where('slug', $slug)
            ->published()
            ->with(['author:id,first_name,last_name,email'])
            ->firstOrFail();

        $meta = [
            'title' => $page->meta_title ?: $page->title,
            'description' => $page->meta_description ?: $page->excerpt,
            'keywords' => $page->meta_keywords,
            'canonical_url' => $page->canonical_url,
        ];

        return [
            'page' => $page,
            'meta' => $meta,
        ];
    }

    public function getHomepage(): array
    {
        $page = Page::getHomepage();

        if (!$page) {
            // Return default homepage data
            return [
                'page' => null,
                'meta' => [
                    'title' => config('app.name'),
                    'description' => 'Welcome to ' . config('app.name'),
                ],
            ];
        }

        $meta = [
            'title' => $page->meta_title ?: $page->title,
            'description' => $page->meta_description ?: $page->excerpt,
            'keywords' => $page->meta_keywords,
            'canonical_url' => $page->canonical_url ?: url('/'),
        ];

        return [
            'page' => $page,
            'meta' => $meta,
        ];
    }

    public function createPage(array $data): array
    {
        DB::beginTransaction();

        try {
            // Generate slug if not provided
            if (empty($data['slug'])) {
                $data['slug'] = Str::slug($data['title']);
            }

            // Ensure slug is unique
            $originalSlug = $data['slug'];
            $counter = 1;
            while (Page::where('slug', $data['slug'])->exists()) {
                $data['slug'] = $originalSlug . '-' . $counter;
                $counter++;
            }

            // Set author if not provided
            if (empty($data['author_id'])) {
                $data['author_id'] = auth()->id();
            }

            // Handle homepage setting
            if (!empty($data['is_homepage'])) {
                Page::where('is_homepage', true)->update(['is_homepage' => false]);
            }

            $page = Page::create($data);

            DB::commit();

            return [
                'page' => $page->load(['author:id,first_name,last_name,email']),
                'message' => 'Page created successfully.',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function updatePage(int $id, array $data): array
    {
        DB::beginTransaction();

        try {
            $page = Page::withTrashed()->findOrFail($id);

            // Handle slug uniqueness if changed
            if (!empty($data['slug']) && $data['slug'] !== $page->slug) {
                $originalSlug = $data['slug'];
                $counter = 1;
                while (Page::where('slug', $data['slug'])->where('id', '!=', $id)->exists()) {
                    $data['slug'] = $originalSlug . '-' . $counter;
                    $counter++;
                }
            }

            // Handle homepage setting
            if (!empty($data['is_homepage']) && !$page->is_homepage) {
                Page::where('is_homepage', true)->update(['is_homepage' => false]);
            }

            $page->update($data);

            DB::commit();

            return [
                'page' => $page->load(['author:id,name,email']),
                'message' => 'Page updated successfully.',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function deletePage(int $id): bool
    {
        $page = Page::findOrFail($id);

        // Don't allow deleting homepage
        if ($page->is_homepage) {
            throw new \Exception('Cannot delete the homepage. Please set another page as homepage first.');
        }

        return $page->delete();
    }

    public function restorePage(int $id): bool
    {
        $page = Page::withTrashed()->findOrFail($id);
        return $page->restore();
    }

    public function forceDeletePage(int $id): bool
    {
        $page = Page::withTrashed()->findOrFail($id);
        return $page->forceDelete();
    }

    public function setAsHomepage(int $id): bool
    {
        DB::beginTransaction();

        try {
            // Unset current homepage
            Page::where('is_homepage', true)->update(['is_homepage' => false]);

            // Set new homepage
            $page = Page::findOrFail($id);
            $page->update(['is_homepage' => true]);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function getAvailableTemplates(): array
    {
        return Page::getAvailableTemplates();
    }

    public function getPagesForSelection(): array
    {
        return Page::published()
            ->orderBy('title')
            ->get(['id', 'title', 'slug'])
            ->toArray();
    }
}
