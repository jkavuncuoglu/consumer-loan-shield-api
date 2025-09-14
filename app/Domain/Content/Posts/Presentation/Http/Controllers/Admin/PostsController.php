<?php

namespace App\Domain\Content\Posts\Presentation\Http\Controllers\Admin;

use App\Domain\Content\Posts\Enums\PostStatus;
use App\Domain\Content\Posts\Models\Category;
use App\Domain\Content\Posts\Models\Post;
use App\Domain\Content\Posts\Models\Revision;
use App\Domain\Content\Posts\Models\Tag;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PostsController extends Controller
{
    public function index(Request $request): Response
    {
        $baseQuery = Post::query()->with(['category', 'tags', 'author']);

        // Apply filters
        $applyFilters = function ($query) use ($request) {
            if ($status = $request->string('status')->toString()) {
                $query->where('status', $status);
            }
            if ($category = $request->integer('category_id')) {
                $query->where('category_id', $category);
            }
            if ($search = $request->string('q')->toString()) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%$search%")
                        ->orWhere('content', 'like', "%$search%");
                });
            }
        };

        // Active (non-deleted)
        $activeQuery = (clone $baseQuery)->latest('published_at')->latest();
        $applyFilters($activeQuery);
        $posts = $activeQuery->paginate(10)->withQueryString();

        // Archived (soft-deleted)
        $archivedQuery = (clone $baseQuery)->onlyTrashed()->latest('deleted_at')->latest();
        $applyFilters($archivedQuery);
        $archived = $archivedQuery->paginate(10)->withQueryString();

        // For filters prop values
        $status = $request->string('status')->toString();
        $category = $request->integer('category_id');
        $search = $request->string('q')->toString();

        return Inertia::render('admin/content/posts/Index', [
            'posts' => $posts, // active posts (backward compatible)
            'archived' => $archived,
            'filters' => [
                'status' => $status,
                'category_id' => $category,
                'q' => $search,
            ],
            'statuses' => PostStatus::values(),
            'categories' => Category::select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/content/posts/Edit', [
            'post' => null,
            'statuses' => PostStatus::values(),
            'categories' => Category::with(['children' => function ($q) {
                $q->select('id', 'name', 'parent_id')->orderBy('name');
            }])
                ->whereNull('parent_id')
                ->select('id', 'name')
                ->orderBy('name')
                ->get(),
            'tags' => Tag::select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string'],
            'status' => ['required', 'in:' . implode(',', PostStatus::values())],
            'category_id' => ['nullable', 'exists:categories,id'],
            'tags' => ['array'],
            'tags.*' => ['integer', 'exists:tags,id'],
            'scheduled_at' => ['nullable', 'date'],
            'published_at' => ['nullable', 'date'],

            // SEO/meta fields
            'canonical_url' => ['nullable', 'string', 'max:2048'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'meta_keywords' => ['nullable', 'string', 'max:1000'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:1000'],
            'og_image_url' => ['nullable', 'string', 'max:2048'],
            'twitter_card' => ['nullable', 'string', 'max:50'],
            'twitter_title' => ['nullable', 'string', 'max:255'],
            'twitter_description' => ['nullable', 'string', 'max:1000'],
            'twitter_image_url' => ['nullable', 'string', 'max:2048'],

            // Additional
            'primary_image' => ['nullable', 'string', 'max:2048'],
            'schema' => ['nullable', 'string'],
        ]);

        // Author
        $data['author_id'] = $request->user()->id;

        // Always compose full slug as [category/subcategory]/[title_slug]
        $pathSegments = [];
        if (!empty($data['category_id'])) {
            $cat = Category::select('id', 'name', 'parent_id')->find($data['category_id']);
            if ($cat) {
                if ($cat->parent_id) {
                    $parent = Category::select('id', 'name', 'parent_id')->find($cat->parent_id);
                    if ($parent) {
                        $pathSegments[] = Str::slug($parent->name);
                    }
                }
                $pathSegments[] = Str::slug($cat->name);
            }
        }
        // Use provided slug as title segment if present (last path segment), otherwise derive from title
        $provided = (string)($data['slug'] ?? '');
        $lastSegment = $provided !== '' ? collect(explode('/', $provided))->filter()->last() : '';
        $titleSegment = Str::slug($lastSegment !== '' ? $lastSegment : (string)$data['title']);
        $data['slug'] = str(implode('/', array_filter([...$pathSegments, $titleSegment])))->limit(255, '');

        // Primary image fallback
        if (empty($data['primary_image'])) {
            $data['primary_image'] = $data['og_image_url'] ?? $data['twitter_image_url'] ?? null;
        }

        // Extract tags from payload
        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        // Persist all fields without forceFill
        $post = new Post();
        foreach ($data as $key => $value) {
            $post->{$key} = $value;
        }
        $post->save();

        // Sync tags
        $post->tags()->sync($tags);

        return redirect()->route('admin.content.posts.edit', $post)->with('success', 'Post created');
    }

    public function edit(Post $post): Response
    {
        $post->load('tags');

        return Inertia::render('admin/content/posts/Edit', [
            'post' => $post,
            'statuses' => PostStatus::values(),
            'categories' => Category::with(['children' => function ($q) {
                $q->select('id', 'name', 'parent_id')->orderBy('name');
            }])
                ->whereNull('parent_id')
                ->select('id', 'name')
                ->orderBy('name')
                ->get(),
            'tags' => Tag::select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string'],
            'status' => ['required', 'in:' . implode(',', PostStatus::values())],
            'category_id' => ['nullable', 'exists:categories,id'],
            'tags' => ['array'],
            'tags.*' => ['integer', 'exists:tags,id'],
            'scheduled_at' => ['nullable', 'date'],
            'published_at' => ['nullable', 'date'],

            // SEO/meta fields
            'canonical_url' => ['nullable', 'string', 'max:2048'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'meta_keywords' => ['nullable', 'string', 'max:1000'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:1000'],
            'og_image_url' => ['nullable', 'string', 'max:2048'],
            'twitter_card' => ['nullable', 'string', 'max:255'],
            'twitter_title' => ['nullable', 'string', 'max:255'],
            'twitter_description' => ['nullable', 'string', 'max:1000'],
            'twitter_image_url' => ['nullable', 'string', 'max:2048'],

            // Additional
            'primary_image' => ['nullable', 'string', 'max:2048'],
            'schema' => ['nullable', 'string'],
        ]);

        // Always compose full slug as [category/subcategory]/[title_slug]
        $pathSegments = [];
        if (!empty($data['category_id'])) {
            $cat = Category::select('id', 'name', 'parent_id')->find($data['category_id']);
            if ($cat) {
                if ($cat->parent_id) {
                    $parent = Category::select('id', 'name', 'parent_id')->find($cat->parent_id);
                    if ($parent) {
                        $pathSegments[] = Str::slug($parent->name);
                    }
                }
                $pathSegments[] = Str::slug($cat->name);
            }
        }
        $provided = (string)($data['slug'] ?? '');
        $lastSegment = $provided !== '' ? collect(explode('/', $provided))->filter()->last() : '';
        $titleSegment = Str::slug($lastSegment !== '' ? $lastSegment : (string)$data['title']);
        $data['slug'] = str(implode('/', array_filter([...$pathSegments, $titleSegment])))->limit(255, '');

        // Avoid mass-assigning tags on the model
        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        // Primary image fallback
        if (empty($data['primary_image'])) {
            $data['primary_image'] = $data['og_image_url'] ?? $data['twitter_image_url'] ?? null;
        }

        $post_revision = $post;

        // Persist post without forceFill
        foreach ($data as $key => $value) {
            $post->{$key} = $value;
        }
        $post->save();
        $post->tags()->sync($tags);

        Revision::create([
            'post_id' => $post_revision['id'],
            'user_id' => $request->user()->id,
            'title' => $post_revision['title'],
            'content' => $post_revision['content'],
            'meta' => $post_revision,
        ]);

        return back()->with('success', 'Post updated');
    }

    /**
     * Return a summary of revisions for a post (latest + count).
     */
    public function revisionsSummary(Post $post): JsonResponse
    {
        $last = DB::table('revisions')
            ->where('post_id', $post->id)
            ->orderByDesc('created_at')
            ->select('id', 'created_at')
            ->first();

        $count = DB::table('revisions')
            ->where('post_id', $post->id)
            ->count();

        return response()->json([
            'last' => $last,
            'count' => $count,
        ]);
    }

    /**
     * Return all revisions for a post with the current post prepended as the latest item.
     * Does not overwrite or duplicate existing results.
     */
    public function revisions(Post $post): JsonResponse
    {
        $items = Revision::query()
            ->where('post_id', $post->id)
            ->orderBy('created_at', 'asc')
            ->get()
            ->toArray();

        return response()->json($items);
    }

    /**
     * Restore a post to the given revision using the revision's meta snapshot.
     */
    public function restoreRevision(Request $request, Post $post, Revision $revision): RedirectResponse|JsonResponse
    {
        abort_unless($revision->post_id === $post->id, 404);

        // The meta column is expected to contain the full post snapshot as an array/JSON
        $meta = $revision->meta;
        if (is_string($meta)) {
            $decoded = json_decode($meta, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $meta = $decoded;
            }
        }
        if (!is_array($meta)) {
            return response()->json(['message' => 'Invalid revision meta payload.'], 422);
        }

        // Whitelist fields to restore
        $restorable = [
            'title',
            'slug',
            'excerpt',
            'content',
            'status',
            'category_id',
            'scheduled_at',
            'published_at',
            'primary_image',
            'canonical_url',
            'meta_description',
            'og_title',
            'og_description',
            'og_image_url',
            'twitter_card',
            'twitter_title',
            'twitter_description',
            'twitter_image_url',
            'schema',
        ];

        $payload = [];
        foreach ($restorable as $key) {
            if (array_key_exists($key, $meta)) {
                $payload[$key] = $meta[$key];
            }
        }

        // Persist changes
        $post->update($payload);

        // Optionally, create a new revision capturing the state we just restored to
        Revision::create([
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'title' => $post->title,
            'content' => $post->content,
            'meta' => $post->toArray(),
        ]);

        // Respond appropriately to XHR or standard form submits
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['message' => 'Post restored to selected revision.']);
        }

        return back()->with('success', 'Post restored to selected revision.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();

        return redirect()->route('admin.content.posts.index')->with('success', 'Post deleted');
    }

    public function restore($post): RedirectResponse
    {
        $model = Post::withTrashed()->findOrFail($post);
        $model->restore();
        // Upon restore, set status back to draft per requirements
        $model->status = PostStatus::Draft;
        $model->save();

        return back()->with('success', 'Post restored');
    }

    public function forceDestroy($post): RedirectResponse
    {
        $model = Post::withTrashed()->findOrFail($post);
        $model->forceDelete();

        return redirect()->route('admin.content.posts.index')->with('success', 'Post permanently deleted');
    }
}
