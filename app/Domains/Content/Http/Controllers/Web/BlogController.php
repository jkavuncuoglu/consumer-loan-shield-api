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
        $posts = Post::query()
            ->where('status', PostStatus::Published)
            ->when($request->string('q')->toString(), function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('title', 'like', "%$search%")
                      ->orWhere('content', 'like', "%$search%");
                });
            })
            ->with(['category', 'tags', 'author'])
            ->latest('published_at')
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

    public function category(string $slug): Response
    {
        $category = Category::where('slug', $slug)->firstOrFail();
        $posts = Post::where('category_id', $category->id)
            ->where('status', PostStatus::Published)
            ->latest('published_at')
            ->paginate(10);
        return Inertia::render('blog/Category', [
            'category' => $category,
            'posts' => $posts,
        ]);
    }

    public function tag(string $slug): Response
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();
        $posts = Post::whereHas('tags', function ($q) use ($tag) {
            $q->where('tags.id', $tag->id);
        })->where('status', PostStatus::Published)
        ->latest('published_at')
        ->paginate(10);
        return Inertia::render('blog/Tag', [
            'tag' => $tag,
            'posts' => $posts,
        ]);
    }

    public function search(Request $request): Response
    {
        $search = $request->string('q')->toString();
        $posts = Post::query()->where('status', PostStatus::Published)
            ->when($search, function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('title', 'like', "%$search%")
                      ->orWhere('content', 'like', "%$search%");
                });
            })
            ->latest('published_at')
            ->paginate(10)
            ->withQueryString();
        return Inertia::render('blog/Search', [
            'q' => $search,
            'posts' => $posts,
        ]);
    }

    public function sitemap(): HttpResponse
    {
        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>', 200, [
            'Content-Type' => 'application/xml'
        ]);
    }

    public function feed(): HttpResponse
    {
        return response('<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"></rss>', 200, [
            'Content-Type' => 'application/rss+xml'
        ]);
    }
}
