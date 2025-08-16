<?php

namespace App\Domains\Content\Http\Controllers\Admin;

use App\Domains\Content\Enums\PostStatus;
use App\Domains\Content\Models\Category;
use App\Domains\Content\Models\Post;
use App\Domains\Content\Models\Tag;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PostsController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Post::query()->with(['category', 'tags', 'author'])->latest('published_at')->latest();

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

        $posts = $query->paginate(10)->withQueryString();

        return Inertia::render('admin/content/posts/Index', [
            'posts' => $posts,
            'filters' => [
                'status' => $status,
                'category_id' => $category,
                'q' => $search,
            ],
            'statuses' => PostStatus::values(),
            'categories' => Category::select('id','name')->orderBy('name')->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/content/posts/Edit', [
            'post' => null,
            'statuses' => PostStatus::values(),
            'categories' => Category::with(['children' => function ($q) {
                    $q->select('id','name','parent_id')->orderBy('name');
                }])
                ->whereNull('parent_id')
                ->select('id','name')
                ->orderBy('name')
                ->get(),
            'tags' => Tag::select('id','name')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required','string','max:255'],
            'slug' => ['nullable','string','max:255'],
            'excerpt' => ['nullable','string','max:500'],
            'content' => ['nullable','string'],
            'status' => ['required','in:'.implode(',', PostStatus::values())],
            'category_id' => ['nullable','exists:categories,id'],
            'tags' => ['array'],
            'tags.*' => ['integer','exists:tags,id'],
            'scheduled_at' => ['nullable','date'],
            'published_at' => ['nullable','date'],
        ]);

        $data['author_id'] = $request->user()->id;
        if (empty($data['slug'])) {
            $data['slug'] = str(\Str::slug($data['title']))->limit(255, '');
        }

        $post = Post::create($data);
        $post->tags()->sync($data['tags'] ?? []);

        return redirect()->route('admin.content.posts.edit', $post)->with('success', 'Post created');
    }

    public function edit(Post $post): Response
    {
        $post->load('tags');
        return Inertia::render('admin/content/posts/Edit', [
            'post' => $post,
            'statuses' => PostStatus::values(),
            'categories' => Category::with(['children' => function ($q) {
                    $q->select('id','name','parent_id')->orderBy('name');
                }])
                ->whereNull('parent_id')
                ->select('id','name')
                ->orderBy('name')
                ->get(),
            'tags' => Tag::select('id','name')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required','string','max:255'],
            'slug' => ['nullable','string','max:255'],
            'excerpt' => ['nullable','string','max:500'],
            'content' => ['nullable','string'],
            'status' => ['required','in:'.implode(',', PostStatus::values())],
            'category_id' => ['nullable','exists:categories,id'],
            'tags' => ['array'],
            'tags.*' => ['integer','exists:tags,id'],
            'scheduled_at' => ['nullable','date'],
            'published_at' => ['nullable','date'],
        ]);

        if (empty($data['slug'])) {
            $data['slug'] = str(\Str::slug($data['title']))->limit(255, '');
        }

        $post->update($data);
        $post->tags()->sync($data['tags'] ?? []);

        return back()->with('success', 'Post updated');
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
        return back()->with('success', 'Post restored');
    }
}
