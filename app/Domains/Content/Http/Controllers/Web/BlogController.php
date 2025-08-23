<?php

namespace App\Domains\Content\Http\Controllers\Web;

use App\Domains\CallToAction\Application\Services\CtaService;
use App\Domains\CallToAction\Infrastructure\Repositories\SettingsRepository as CtaSettingsRepository;
use App\Domains\Content\Enums\PostStatus;
use App\Domains\Content\Models\Category;
use App\Domains\Content\Models\Post;
use App\Domains\Content\Models\Tag;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BlogController extends Controller
{
    public function index(Request $request): Response
    {
        $sort = $request->string('sort')->toString();
        $search = $request->string('q')->toString();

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

        // Facets: categories (hierarchical) and tags (by count desc) based on current search filter
        // Category counts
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
        $byParent = [];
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
            $byParent[$cat->parent_id ?? 0][] = $cat->id;
        }
        // Build children links
        foreach ($nodes as $id => $_) {
            $pid = $nodes[$id]['parent_id'] ?? null;
            if ($pid && isset($nodes[$pid])) {
                $nodes[$pid]['children'][] = &$nodes[$id];
            }
        }
        // Compute totals via post-order traversal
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

        // Tags with counts based on current search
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

        return Inertia::render('blog/Blog', [
            'posts' => $posts,
            'q' => $search,
            'sort' => $sort ?: 'newest',
            'facets' => [
                'categories' => $tree,
                'tags' => $tags,
            ],
        ]);
    }

    public function show(string $slug): Response
    {
        $post = Post::where('slug', $slug)
            ->where('status', PostStatus::Published)
            ->with(['category', 'tags', 'author'])
            ->firstOrFail();

        // Track visit
        $post->incrementVisits();

        // CTA logic
        $ctaService = app(CtaService::class);
        $ctaSettings = app(CtaSettingsRepository::class)->getAll();
        $placeholders = $ctaService->extractPlaceholders($post->content ?? '');
        $manualCtas = [];
        $autoByPosition = ['top' => null, 'middle' => null, 'bottom' => null];
        if (!empty($placeholders)) {
            $manual = $ctaService->resolvePlaceholders($placeholders);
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
            $auto = $ctaService->autoForPost($post, (int)($ctaSettings['max_per_post'] ?? 3));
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

        // Top 3 related posts in the same category ordered by visits (desc)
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

        return Inertia::render('blog/Post', [
            'post' => $post,
            'related' => $related,
            'cta' => [
                'settings' => $ctaSettings,
                'manual' => $manualCtas,
                'manualKeys' => $placeholders,
                'autoByPosition' => $autoByPosition,
            ],
        ]);
    }

    public function categories(Request $request): Response
    {
        $sort = $request->string('sort')->toString();
        $categories = Category::query()->orderBy('name')->get();

        // initial posts without filters
        $posts = Post::query()
            ->where('status', PostStatus::Published)
            ->with(['category', 'tags', 'author'])
            ->orderBySort($sort)
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('blog/Categories', [
            'categories' => $categories,
            'posts' => $posts,
            'sort' => $sort ?: 'newest',
        ]);
    }

    public function tags(Request $request): Response
    {
        $sort = $request->string('sort')->toString();
        $tags = Tag::query()->orderBy('name')->get();

        $posts = Post::query()
            ->where('status', PostStatus::Published)
            ->with(['category', 'tags', 'author'])
            ->orderBySort($sort)
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('blog/Tags', [
            'tags' => $tags,
            'posts' => $posts,
            'sort' => $sort ?: 'newest',
        ]);
    }

    public function category(Request $request, string $slug): Response
    {
        $sort = $request->string('sort')->toString();
        $category = Category::where('slug', $slug)->firstOrFail();
        $posts = Post::where('category_id', $category->id)
            ->where('status', PostStatus::Published)
            ->with(['category', 'tags', 'author'])
            ->orderBySort($sort)
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('blog/Category', [
            'category' => $category,
            'posts' => $posts,
            'sort' => $sort ?: 'newest',
        ]);
    }

    public function tag(Request $request, string $slug): Response
    {
        $sort = $request->string('sort')->toString();
        $tag = Tag::where('slug', $slug)->firstOrFail();
        $posts = Post::whereHas('tags', function ($q) use ($tag) {
            $q->where('tags.id', $tag->id);
        })
        ->where('status', PostStatus::Published)
        ->with(['category', 'tags', 'author'])
        ->orderBySort($sort)
        ->paginate(10)
        ->withQueryString();

        return Inertia::render('blog/Tag', [
            'tag' => $tag,
            'posts' => $posts,
            'sort' => $sort ?: 'newest',
        ]);
    }

    public function search(Request $request): Response
    {
        $sort = $request->string('sort')->toString();
        $search = $request->string('q')->toString();
        $posts = Post::query()->where('status', PostStatus::Published)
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

        return Inertia::render('blog/Search', [
            'q' => $search,
            'posts' => $posts,
            'sort' => $sort ?: 'newest',
        ]);
    }

    public function postsFeed(Request $request)
    {
        $sort = $request->string('sort')->toString();
        $search = $request->string('q')->toString();
        $categoryIds = $request->input('category_ids', []);
        $tagIds = $request->input('tag_ids', []);
        $withFacets = $request->boolean('with_facets');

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
            return response()->json($posts);
        }

        // Compute facets based on search only (not category/tag filters), per requirements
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

        return response()->json([
            'posts' => $posts,
            'facets' => [
                'categories' => $tree,
                'tags' => $tags,
            ],
        ]);
    }

    public function sitemap(): HttpResponse
    {
        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>', 200, [
            'Content-Type' => 'application/xml',
        ]);
    }

    public function feedXml(): HttpResponse
    {
        return response('<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"></rss>', 200, [
            'Content-Type' => 'application/rss+xml',
        ]);
    }
}
