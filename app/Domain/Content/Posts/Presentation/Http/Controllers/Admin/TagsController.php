<?php

namespace App\Domain\Content\Posts\Presentation\Http\Controllers\Admin;

use App\Domain\Content\Posts\Models\Tag;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TagsController extends Controller
{
    public function index(): Response
    {
        $tags = Tag::query()->orderBy('name')->paginate(15);

        return Inertia::render('admin/content/tags/Index', [
            'tags' => $tags,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/content/tags/Edit', [
            'tag' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'slug' => ['nullable','string','max:255'],
            'description' => ['nullable','string'],
        ]);
        if (empty($data['slug'])) {
            $data['slug'] = str(\Str::slug($data['name']))->limit(255, '');
        }
        $tag = Tag::create($data);

        return redirect()->route('admin.content.tags.edit', $tag)->with('success', 'Tag created');
    }

    public function edit(Tag $tag): Response
    {
        return Inertia::render('admin/content/tags/Edit', [
            'tag' => $tag,
        ]);
    }

    public function update(Request $request, Tag $tag): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'slug' => ['nullable','string','max:255'],
            'description' => ['nullable','string'],
        ]);
        if (empty($data['slug'])) {
            $data['slug'] = str(\Str::slug($data['name']))->limit(255, '');
        }
        $tag->update($data);

        return back()->with('success', 'Tag updated');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $tag->delete();

        return redirect()->route('admin.content.tags.index')->with('success', 'Tag deleted');
    }
}
