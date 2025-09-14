<?php

namespace App\Domain\Content\Posts\Presentation\Http\Controllers\Admin;

use App\Domain\Content\Posts\Models\Category;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoriesController extends Controller
{
    public function index(): Response
    {
        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'parent_id']);

        return Inertia::render('admin/content/categories/Index', [
            'categories' => $categories,
        ]);
    }

    public function create(): Response
    {
        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        return Inertia::render('admin/content/categories/Edit', [
            'category' => null,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'slug' => ['nullable','string','max:255'],
            'description' => ['nullable','string'],
            'meta_title' => ['nullable','string','max:255'],
            'meta_description' => ['nullable','string'],
            'meta_keywords' => ['nullable','string','max:255'],
            'canonical_url' => ['nullable','string','max:2048'],
            'parent_id' => ['nullable','exists:categories,id'],
        ]);
        if (empty($data['slug'])) {
            $data['slug'] = str(\Str::slug($data['name']))->limit(255, '');
        }
        $category = Category::create($data);

        return redirect()->route('admin.content.categories.index')->with('success', 'Category created');
    }

    public function edit(Category $category): Response
    {
        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        return Inertia::render('admin/content/categories/Edit', [
            'category' => $category,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'slug' => ['nullable','string','max:255'],
            'description' => ['nullable','string'],
            'meta_title' => ['nullable','string','max:255'],
            'meta_description' => ['nullable','string'],
            'meta_keywords' => ['nullable','string','max:255'],
            'canonical_url' => ['nullable','url'],
            'parent_id' => ['nullable','exists:categories,id'],
        ]);
        if (empty($data['slug'])) {
            $data['slug'] = str(\Str::slug($data['name']))->limit(255, '');
        }
        $category->update($data);

        return redirect()->route('admin.content.categories.index')->with('success', 'Category updated');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('admin.content.categories.index')->with('success', 'Category deleted');
    }

    public function move(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id' => ['required', 'integer', 'exists:categories,id'],
            'new_parent_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        if (isset($data['new_parent_id']) && (int) $data['new_parent_id'] === (int) $data['id']) {
            return response()->json(['message' => 'Invalid move target'], 422);
        }

        $category = Category::findOrFail($data['id']);
        $newParentId = $data['new_parent_id'] ?? null;

        // Prevent moving a category into its own descendant by walking up the parent chain
        if ($newParentId !== null) {
            $cursor = Category::find($newParentId);
            while ($cursor) {
                if ((int) $cursor->id === (int) $category->id) {
                    return response()->json(['message' => 'Cannot move a category into its own descendant'], 422);
                }
                $cursor = $cursor->parent;
            }
        }

        $category->parent_id = $newParentId;
        $category->save();

        return response()->json(['success' => true]);
    }
}
