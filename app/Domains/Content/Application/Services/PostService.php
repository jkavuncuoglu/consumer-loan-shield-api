<?php

namespace App\Domains\Content\Application\Services;

use App\Domains\CallToAction\Application\Services\CtaService;
use App\Domains\CallToAction\Infrastructure\Repositories\SettingsRepository as CtaSettingsRepository;
use App\Domains\Content\Enums\PostStatus;
use App\Domains\Content\Models\Category;
use App\Domains\Content\Models\Post;
use App\Domains\Content\Models\Tag;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PostService implements PostServiceContract
{
    public function __construct(
        protected CtaService $ctaService,
        protected CtaSettingsRepository $ctaSettingsRepository,
    ) {
    }

    public function getIndexData(?string $search = null, ?string $sort = null): array
    {
        $sort = $sort ?: '';
        $baseQuery = Post::query()
            ->where('status', PostStatus::Published)
            ->when($search, function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('title', 'like', "%$search%")
                      ->orWhere('content', 'like', "%$search%");
                });
            });

        $posts = (clone $baseQuery)
            ->with(['category', 'tags', 'author'])
            ->orderBySort($sort)
            ->paginate(10)
            ->withQueryString();

        [$categoryTree, $tags] = $this->computeFacets($search);

        return [
            'posts' => $posts,
            'q' => $search,
            'sort' => $sort ?: 'newest',
            'facets' => [
                'categories' => $categoryTree,
                'tags' => $tags,
            ],
        ];
    }

    public function getPostDetails(string $slug): array
    {
        $post = Post::where('slug', $slug)
            ->where('status', PostStatus::Published)
            ->with(['category', 'tags', 'author'])
            ->firstOrFail();

        $post->incrementVisits();

        $ctaSettings = $this->ctaSettingsRepository->getAll();
        $placeholders = $this->ctaService->extractPlaceholders($post->content ?? '');
        $manualCtas = [];
        $autoByPosition = ['top' => null, 'middle' => null, 'bottom' => null];

        if (!empty($placeholders)) {
            $manual = $this->ctaService->resolvePlaceholders($placeholders);
            $manualCtas = array_map(function ($cta) {
                return [
                    'id' => $cta->id,
                    'slug' => $cta->slug,
                    'title' => $cta->title,
                    'description' => $cta->description,
                    'type' => $cta->type,
                    'cta_text' => $cta->cta_text,
                    'cta_url' => $cta->cta_url,
                    'image' => $cta->image,
                    'position' => $cta->position,
                    'priority' => $cta->priority,
                ];
            }, $manual);
        } elseif (!empty($ctaSettings['auto_inject_enabled'])) {
            $auto = $this->ctaService->autoForPost($post, (int)($ctaSettings['max_per_post'] ?? 3));
            foreach (['top','middle','bottom'] as $pos) {
                $cta = $auto[$pos] ?? null;
                $autoByPosition[$pos] = $cta ? [
                    'id' => $cta->id,
                    'slug' => $cta->slug,
                    'title' => $cta->title,
                    'description' => $cta->description,
                    'type' => $cta->type,
                    'cta_text' => $cta->cta_text,
                    'cta_url' => $cta->cta_url,
                    'image' => $cta->image,
                    'position' => $cta->position,
                    'priority' => $cta->priority,
                ] : null;
            }
        }

        $driver = DB::connection()->getDriverName();
        $jsonVisits = $driver === 'pgsql'
            ? "COALESCE((stats->>'visits')::int, 0)"
            : "COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(stats, '$.visits')) AS UNSIGNED), 0)";

        $related = Post::where('id', '<>', $post->id)
            ->where('category_id', $post->category_id)
            ->where('status', PostStatus::Published)
            ->orderByRaw($jsonVisits . ' desc')
            ->orderBy('published_at', 'desc')
            ->limit(3)
            ->with(['author'])
            ->get(['id','slug','title','excerpt','published_at','author_id','stats']);

        return [
            'post' => $post,
            'related' => $related,
            'cta' => [
                'settings' => $ctaSettings,
                'manual' => $manualCtas,
                'manualKeys' => $placeholders,
                'autoByPosition' => $autoByPosition,
            ],
        ];
    }

    public function getCategoriesData(?string $sort): array
    {
        $sort = $sort ?: '';
        $categories = Category::query()->orderBy('name')->get();
        $posts = Post::query()
            ->where('status', PostStatus::Published)
            ->with(['category', 'tags', 'author'])
            ->orderBySort($sort)
            ->paginate(10)
            ->withQueryString();

        return [
            'categories' => $categories,
            'posts' => $posts,
            'sort' => $sort ?: 'newest',
        ];
    }

    public function getTagsData(?string $sort): array
    {
        $sort = $sort ?: '';
        $tags = Tag::query()->orderBy('name')->get();
        $posts = Post::query()
            ->where('status', PostStatus::Published)
            ->with(['category', 'tags', 'author'])
            ->orderBySort($sort)
            ->paginate(10)
            ->withQueryString();

        return [
            'tags' => $tags,
            'posts' => $posts,
            'sort' => $sort ?: 'newest',
        ];
    }

    public function getCategoryData(string $slug, ?string $sort): array
    {
        $sort = $sort ?: '';
        $category = Category::where('slug', $slug)->firstOrFail();
        $posts = Post::where('category_id', $category->id)
            ->where('status', PostStatus::Published)
            ->with(['category', 'tags', 'author'])
            ->orderBySort($sort)
            ->paginate(10)
            ->withQueryString();

        return [
            'category' => $category,
            'posts' => $posts,
            'sort' => $sort ?: 'newest',
        ];
    }

    public function getTagData(string $slug, ?string $sort): array
    {
        $sort = $sort ?: '';
        $tag = Tag::where('slug', $slug)->firstOrFail();
        $posts = Post::whereHas('tags', function ($q) use ($tag) {
                $q->where('tags.id', $tag->id);
            })
            ->where('status', PostStatus::Published)
            ->with(['category', 'tags', 'author'])
            ->orderBySort($sort)
            ->paginate(10)
            ->withQueryString();

        return [
            'tag' => $tag,
            'posts' => $posts,
            'sort' => $sort ?: 'newest',
        ];
    }

    public function getSearchData(?string $search, ?string $sort): array
    {
        $sort = $sort ?: '';
        $posts = Post::query()
            ->where('status', PostStatus::Published)
            ->when($search, function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('title', 'like', "%$search%")
                      ->orWhere('content', 'like', "%$search%");
                });
            })
            ->with(['category', 'tags', 'author'])
            ->orderBySort($sort)
            ->paginate(10)
            ->withQueryString();

        return [
            'q' => $search,
            'posts' => $posts,
            'sort' => $sort ?: 'newest',
        ];
    }

    public function getPostsFeedData(?string $search, ?string $sort, array $categoryIds = [], array $tagIds = [], bool $withFacets = false): array
    {
        $sort = $sort ?: '';
        /** @var LengthAwarePaginator $posts */
        $posts = Post::query()
            ->where('status', PostStatus::Published)
            ->when($search, function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('title', 'like', "%$search%")
                      ->orWhere('content', 'like', "%$search%");
                });
            })
            ->when(is_array($categoryIds) && !empty($categoryIds), function ($q) use ($categoryIds) {
                $q->whereIn('category_id', $categoryIds);
            })
            ->when(is_array($tagIds) && !empty($tagIds), function ($q) use ($tagIds) {
                $q->whereHas('tags', function ($tq) use ($tagIds) {
                    $tq->whereIn('tags.id', $tagIds);
                });
            })
            ->with(['category', 'tags', 'author'])
            ->orderBySort($sort)
            ->paginate(10)
            ->withQueryString();

        if (!$withFacets) {
            return ['posts' => $posts];
        }

        [$categoryTree, $tags] = $this->computeFacets($search);

        return [
            'posts' => $posts,
            'facets' => [
                'categories' => $categoryTree,
                'tags' => $tags,
            ],
        ];
    }

    /**
     * @return array{0: array<int, array>, 1: \Illuminate\Support\Collection}
     */
    private function computeFacets(?string $search): array
    {
        $categoryCounts = DB::table('posts')
            ->select('category_id', DB::raw('count(*) as cnt'))
            ->whereNotNull('category_id')
            ->where('status', PostStatus::Published->value)
            ->when($search, function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('title', 'like', "%$search%")
                      ->orWhere('content', 'like', "%$search%");
                });
            })
            ->groupBy('category_id')
            ->pluck('cnt', 'category_id');

        $categories = Category::query()
            ->select(['id', 'name', 'slug', 'parent_id'])
            ->orderBy('name')
            ->get();

        $nodes = [];
        foreach ($categories as $cat) {
            $nodes[$cat->id] = [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'parent_id' => $cat->parent_id,
                'count' => (int)($categoryCounts[$cat->id] ?? 0),
                'total_count' => 0,
                'children' => [],
            ];
        }

        foreach ($nodes as $id => $_) {
            $pid = $nodes[$id]['parent_id'] ?? null;
            if ($pid && isset($nodes[$pid])) {
                $nodes[$pid]['children'][] = &$nodes[$id];
            }
        }

        $computeTotals = function (&$node) use (&$computeTotals) {
            $total = (int)$node['count'];
            foreach ($node['children'] as &$child) {
                $total += $computeTotals($child);
            }
            $node['total_count'] = $total;

            return $total;
        };

        $tree = [];
        foreach ($nodes as $id => &$node) {
            if (!$node['parent_id']) {
                $computeTotals($node);
                $tree[] = $node;
            }
        }

        $tags = Tag::query()
            ->select(['tags.id', 'tags.name', 'tags.slug'])
            ->selectRaw('COUNT(DISTINCT posts.id) as posts_count')
            ->join('post_tag', 'tags.id', '=', 'post_tag.tag_id')
            ->join('posts', 'posts.id', '=', 'post_tag.post_id')
            ->where('posts.status', PostStatus::Published->value)
            ->when($search, function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('posts.title', 'like', "%$search%")
                      ->orWhere('posts.content', 'like', "%$search%");
                });
            })
            ->groupBy('tags.id', 'tags.name', 'tags.slug')
            ->orderByDesc('posts_count')
            ->orderBy('tags.name')
            ->get();

        return [$tree, $tags];
    }
}
