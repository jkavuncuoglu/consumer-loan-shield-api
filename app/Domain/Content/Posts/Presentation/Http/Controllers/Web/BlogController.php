<?php

namespace App\Domain\Content\Posts\Presentation\Http\Controllers\Web;

use App\Domain\Content\Posts\Enums\PostStatus;
use App\Domain\Content\Posts\Models\Category;
use App\Domain\Content\Posts\Models\Post as PostModel;
use App\Facades\Post;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class BlogController extends Controller
{
    public function index(Request $request): Response
    {
        $sort = $request->string('sort')->toString();
        $search = $request->string('q')->toString();

        $data = Post::getIndexData($search, $sort);
        return Inertia::render('blog/Blog', $data);
    }

    public function show(string $path): RedirectResponse|Response
    {
        // Support nested paths like category/subcategory/slug. Try to resolve by category + slug when possible.
        $trimmed = trim($path, '/');
        $segments = $trimmed === '' ? [] : explode('/', $trimmed);
        $slug = $segments ? end($segments) : $trimmed;

        // If we have at least 2 segments, assume first is category slug and last is post slug.
        $exists = PostModel::query()
            ->where('slug', $trimmed)
            ->where('status', PostStatus::Published)
            ->exists();

        if ($exists) {
            $data = Post::getPostDetails($trimmed);
            return Inertia::render('blog/Post', $data);
        }

        $category = Category::query()
            ->where('slug', $segments[0] ?? '')
            ->first();

        if ($category) {
            return redirect("/blog?category={$category->slug}");
        }

        // Fallback to slug-only behavior
        $data = Post::getPostDetails($slug);
        return Inertia::render('blog/Post', $data);
    }

    public function categories(Request $request): Response
    {
        $sort = $request->string('sort')->toString();
        $data = Post::getCategoriesData($sort);

        return Inertia::render('blog/Categories', $data);
    }

    public function tags(Request $request): Response
    {
        $sort = $request->string('sort')->toString();
        $data = Post::getTagsData($sort);

        return Inertia::render('blog/Tags', $data);
    }

    public function category(Request $request, string $slug): Response
    {
        $sort = $request->string('sort')->toString();
        $data = Post::getCategoryData($slug, $sort);

        return Inertia::render('blog/Category', $data);
    }

    public function tag(Request $request, string $slug): Response
    {
        $sort = $request->string('sort')->toString();
        $data = Post::getTagData($slug, $sort);

        return Inertia::render('blog/Tag', $data);
    }

    public function search(Request $request): Response
    {
        $sort = $request->string('sort')->toString();
        $search = $request->string('q')->toString();
        $data = Post::getSearchData($search, $sort);

        return Inertia::render('blog/Search', $data);
    }

    public function postsFeed(Request $request)
    {
        $sort = $request->string('sort')->toString();
        $search = $request->string('q')->toString();
        $categoryIds = $request->input('category_ids', []);
        $tagIds = $request->input('tag_ids', []);
        $withFacets = $request->boolean('with_facets');

        $data = Post::getPostsFeedData($search, $sort, (array)$categoryIds, (array)$tagIds, $withFacets);

        if (!$withFacets) {
            return response()->json($data['posts']);
        }

        return response()->json($data);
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
