<?php

namespace App\Domains\Content\Http\Controllers\Admin;

use App\Domains\Content\Models\Category;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoriesController extends Controller
{
    public function index(): Response
    {
        $categories = Category::query()->orderBy('name')->paginate(15);
        return Inertia::render('admin/content/categories/Index', [
            'categories' => $categories,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/content/categories/Edit', [
            'category' => null,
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
            'canonical_url' => ['nullable','url'],
            'parent_id' => ['nullable','exists:categories,id'],
        ]);
        if (empty($data['slug'])) {
            $data['slug'] = str(\Str::slug($data['name']))->limit(255, '');
        }
        $category = Category::create($data);
        return redirect()->route('admin.content.categories.edit', $category)->with('success', 'Category created');
    }

    public function edit(Category $category): Response
    {
        return Inertia::render('admin/content/categories/Edit', [
            'category' => $category,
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
        return back()->with('success', 'Category updated');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();
        return redirect()->route('admin.content.categories.index')->with('success', 'Category deleted');
    }
}
