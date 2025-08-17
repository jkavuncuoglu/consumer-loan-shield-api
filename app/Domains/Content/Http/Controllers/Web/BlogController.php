<?php

namespace App\Domains\Content\Http\Controllers\Web;

use App\Domains\Content\Enums\PostStatus;
use App\Domains\Content\Models\Category;
use App\Domains\Content\Models\Post;
use App\Domains\Content\Models\Tag;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class BlogController extends Controller
{
    public function index(Request $request): Response
    {
        $sort = $request->string('sort')->toString();

        $posts = Post::query()
            ->where('status', PostStatus::Published)
            ->when($request->string('q')->toString(), function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('title', 'like', "%$search%")
                      ->orWhere('content', 'like', "%$search%");
                });
            })
            ->with(['category', 'tags', 'author'])
            ->orderBySort($sort)
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('blog/Home', [
            'posts' => $posts,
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

        $related = Post::where('id', '<>', $post->id)
            ->where('category_id', $post->category_id)
            ->where('status', PostStatus::Published)
            ->latest('published_at')
            ->limit(3)
            ->get();

        return Inertia::render('blog/Post', [
            'post' => $post,
            'related' => $related,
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

        return response()->json($posts);
    }

    public function sitemap(): HttpResponse
    {
        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>', 200, [
            'Content-Type' => 'application/xml'
        ]);
    }

    public function feedXml(): HttpResponse
    {
        return response('<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"></rss>', 200, [
            'Content-Type' => 'application/rss+xml'
        ]);
    }
}
