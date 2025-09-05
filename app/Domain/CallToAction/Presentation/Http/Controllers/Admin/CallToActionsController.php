<?php

namespace App\Domain\CallToAction\Presentation\Http\Controllers\Admin;

use App\Domain\CallToAction\Models\CallToAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CallToActionsController extends Controller
{
    public function index(Request $request): Response
    {
        $query = CallToAction::query()->latest('id');

        if ($type = $request->string('type')->toString()) {
            $query->where('type', $type);
        }
        if ($active = $request->string('active')->toString()) {
            if ($active === '1' || $active === 'true') {
                $query->where('active', true);
            }
            if ($active === '0' || $active === 'false') {
                $query->where('active', false);
            }
        }
        if ($q = $request->string('q')->toString()) {
            $query->where(function ($w) use ($q) {
                $w->where('title', 'like', "%$q%")
                  ->orWhere('description', 'like', "%$q%");
            });
        }
        // Category and tag filters (can be id or slug)
        if (($category = $request->string('category')->toString()) !== '') {
            $query->where(function ($w) use ($category) {
                if (ctype_digit($category)) {
                    $w->whereJsonContains('categories', (int)$category);
                }
                $w->orWhereJsonContains('categories', $category);
            });
        }
        if (($tag = $request->string('tag')->toString()) !== '') {
            $query->where(function ($w) use ($tag) {
                if (ctype_digit($tag)) {
                    $w->whereJsonContains('tags', (int)$tag);
                }
                $w->orWhereJsonContains('tags', $tag);
            });
        }

        $ctas = $query->paginate(15)->withQueryString();

        return Inertia::render('admin/content/ctas/Index', [
            'ctas' => $ctas,
            'filters' => [
                'type' => $type,
                'active' => $active,
                'q' => $q,
                'category' => $category ?? null,
                'tag' => $tag ?? null,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/content/ctas/Edit', [
            'cta' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $cta = CallToAction::create($data);

        return redirect()->route('admin.content.ctas.edit', $cta)->with('success', 'CTA created');
    }

    public function edit(CallToAction $cta): Response
    {
        return Inertia::render('admin/content/ctas/Edit', [
            'cta' => $cta,
        ]);
    }

    public function update(Request $request, CallToAction $cta): RedirectResponse
    {
        $data = $this->validateData($request, $cta->id);
        $cta->fill($data)->save();

        return back()->with('success', 'CTA updated');
    }

    public function destroy(CallToAction $cta): RedirectResponse
    {
        $cta->delete();

        return redirect()->route('admin.content.ctas.index')->with('success', 'CTA deleted');
    }

    public function clone(CallToAction $cta): RedirectResponse
    {
        $copy = $cta->replicate(['slug']);
        $copy->title = $cta->title . ' (Copy)';
        $copy->slug = null; // will be generated on create (booted)
        $copy->active = false;
        $copy->push();

        return redirect()->route('admin.content.ctas.edit', $copy)->with('success', 'CTA cloned');
    }

    public function toggleActive(CallToAction $cta): RedirectResponse
    {
        $cta->active = !$cta->active;
        $cta->save();

        return back()->with('success', 'CTA ' . ($cta->active ? 'activated' : 'deactivated'));
    }

    private function validateData(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:call_to_actions,slug,' . ($id ?? 'NULL')],
            'description' => ['nullable', 'string'],
            'type' => ['required', 'in:button,banner,inline,sidebar'],
            'cta_text' => ['nullable', 'string', 'max:255'],
            'cta_url' => ['nullable', 'url', 'max:2048'],
            'image' => ['nullable', 'string', 'max:2048'],
            'position' => ['required', 'in:top,middle,bottom,sidebar,custom'],
            'post_auto_inject' => ['boolean'],
            'categories' => ['nullable'], // json array
            'tags' => ['nullable'], // json array
            'priority' => ['integer', 'min:0', 'max:1000'],
            'active' => ['boolean'],
        ]);
    }
}