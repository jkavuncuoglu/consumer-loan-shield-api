<?php

namespace App\Domain\Content\Posts\Presentation\Http\Controllers\Api;

use App\Domain\Content\Posts\Enums\PostStatus;
use App\Domain\Content\Posts\Models\Category;
use App\Domain\Content\Posts\Models\Post;
use App\Domain\Content\Posts\Models\Revision;
use App\Domain\Content\Posts\Models\Tag;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PostsController extends Controller
{
    /**
     * Create a new post.
     */
    public function store(Request $request): JsonResponse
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

        // Compose slug as [category/subcategory]/[title_slug]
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

        // Primary image fallback
        if (empty($data['primary_image'])) {
            $data['primary_image'] = $data['og_image_url'] ?? $data['twitter_image_url'] ?? null;
        }

        // Extract tags from payload
        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        // Persist without mass-assignment bypasses
        $post = new Post();
        foreach ($data as $key => $value) {
            $post->{$key} = $value;
        }
        $post->save();

        // Sync tags
        $post->tags()->sync($tags);

        $post->load(['category:id,name', 'tags:id,name', 'author:id,name']);

        return response()->json([
            'message' => 'Post created',
            'post' => $post,
        ], 201);
    }

    /**
     * Update a post.
     */
    public function update(Request $request, Post $post): JsonResponse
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

        // Compose slug as [category/subcategory]/[title_slug]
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

        // Extract tags (avoid mass-assigning)
        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        // Primary image fallback
        if (empty($data['primary_image'])) {
            $data['primary_image'] = $data['og_image_url'] ?? $data['twitter_image_url'] ?? null;
        }

        // Keep a snapshot for revision
        $postRevision = $post->replicate();

        // Persist post
        foreach ($data as $key => $value) {
            $post->{$key} = $value;
        }
        $post->save();
        $post->tags()->sync($tags);

        // Create a revision (same behavior as admin)
        Revision::create([
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'title' => $postRevision->title,
            'content' => $postRevision->content,
            'meta' => $postRevision->toArray(),
        ]);

        $post->load(['category:id,name', 'tags:id,name', 'author:id,name']);

        return response()->json([
            'message' => 'Post updated',
            'post' => $post,
        ], 200);
    }

    /**
     * Soft-delete a post.
     */
    public function destroy(Post $post): JsonResponse
    {
        $post->delete();

        return response()->json(null, 204);
    }
}
