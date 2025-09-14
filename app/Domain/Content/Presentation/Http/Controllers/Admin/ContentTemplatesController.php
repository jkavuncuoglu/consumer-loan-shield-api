<?php

namespace App\Domain\Content\Presentation\Http\Controllers\Admin;

use App\Domain\Content\Models\ContentTemplate;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ContentTemplatesController extends Controller
{
    public function index(Request $request): Response
    {
        $query = ContentTemplate::with(['creator', 'updater'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->byType($request->get('type'));
        }

        if ($request->filled('category')) {
            $query->byCategory($request->get('category'));
        }

        if ($request->filled('status')) {
            if ($request->get('status') === 'active') {
                $query->active();
            } elseif ($request->get('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $templates = $query->paginate(15)->withQueryString();

        $categories = ContentTemplate::distinct()
            ->whereNotNull('category')
            ->pluck('category')
            ->sort()
            ->values();

        $types = [
            'page' => 'Page Template',
            'post' => 'Post Template',
            'email' => 'Email Template',
            'component' => 'Component Template',
            'layout' => 'Layout Template',
        ];

        return Inertia::render('admin/content/templates/Index', [
            'templates' => $templates,
            'categories' => $categories,
            'types' => $types,
            'filters' => $request->only(['search', 'type', 'category', 'status']),
        ]);
    }

    public function create(): Response
    {
        $types = [
            'page' => 'Page Template',
            'post' => 'Post Template',
            'email' => 'Email Template',
            'component' => 'Component Template',
            'layout' => 'Layout Template',
        ];

        $categories = ContentTemplate::distinct()
            ->whereNotNull('category')
            ->pluck('category')
            ->sort()
            ->values();

        return Inertia::render('admin/content/templates/Create', [
            'types' => $types,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:content_templates,name',
            'description' => 'nullable|string|max:1000',
            'type' => 'required|string|in:page,post,email,component,layout',
            'content' => 'required|string',
            'fields_schema' => 'nullable|array',
            'fields_schema.*.name' => 'required|string',
            'fields_schema.*.type' => 'required|string|in:text,textarea,email,url,number,select,checkbox,radio,date,datetime',
            'fields_schema.*.label' => 'required|string',
            'fields_schema.*.required' => 'boolean',
            'fields_schema.*.options' => 'nullable|array',
            'preview_image' => 'nullable|image|max:2048',
            'category' => 'nullable|string|max:100',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:50',
            'is_active' => 'boolean',
        ]);

        if ($request->hasFile('preview_image')) {
            $validated['preview_image'] = $request->file('preview_image')
                ->store('content-templates', 'public');
        }

        $validated['created_by'] = auth()->id();
        $validated['updated_by'] = auth()->id();

        ContentTemplate::create($validated);

        return redirect()
            ->route('admin.content.templates.index')
            ->with('success', 'Template created successfully.');
    }

    public function show(ContentTemplate $template): Response
    {
        $template->load(['creator', 'updater']);

        return Inertia::render('admin/content/templates/Show', [
            'template' => $template,
        ]);
    }

    public function edit(ContentTemplate $template): Response
    {
        $types = [
            'page' => 'Page Template',
            'post' => 'Post Template',
            'email' => 'Email Template',
            'component' => 'Component Template',
            'layout' => 'Layout Template',
        ];

        $categories = ContentTemplate::distinct()
            ->whereNotNull('category')
            ->pluck('category')
            ->sort()
            ->values();

        return Inertia::render('admin/content/templates/Edit', [
            'template' => $template,
            'types' => $types,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, ContentTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:content_templates,name,' . $template->id,
            'description' => 'nullable|string|max:1000',
            'type' => 'required|string|in:page,post,email,component,layout',
            'content' => 'required|string',
            'fields_schema' => 'nullable|array',
            'fields_schema.*.name' => 'required|string',
            'fields_schema.*.type' => 'required|string|in:text,textarea,email,url,number,select,checkbox,radio,date,datetime',
            'fields_schema.*.label' => 'required|string',
            'fields_schema.*.required' => 'boolean',
            'fields_schema.*.options' => 'nullable|array',
            'preview_image' => 'nullable|image|max:2048',
            'category' => 'nullable|string|max:100',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:50',
            'is_active' => 'boolean',
        ]);

        if ($request->hasFile('preview_image')) {
            // Delete old image
            if ($template->preview_image) {
                Storage::disk('public')->delete($template->preview_image);
            }

            $validated['preview_image'] = $request->file('preview_image')
                ->store('content-templates', 'public');
        }

        $validated['updated_by'] = auth()->id();

        $template->update($validated);

        return redirect()
            ->route('admin.content.templates.index')
            ->with('success', 'Template updated successfully.');
    }

    public function destroy(ContentTemplate $template): RedirectResponse
    {
        if ($template->is_system) {
            return redirect()
                ->route('admin.content.templates.index')
                ->with('error', 'System templates cannot be deleted.');
        }

        // Delete preview image
        if ($template->preview_image) {
            Storage::disk('public')->delete($template->preview_image);
        }

        $template->delete();

        return redirect()
            ->route('admin.content.templates.index')
            ->with('success', 'Template deleted successfully.');
    }

    public function duplicate(ContentTemplate $template): RedirectResponse
    {
        $newTemplate = $template->replicate();
        $newTemplate->name = $template->name . ' (Copy)';
        $newTemplate->is_system = false;
        $newTemplate->created_by = auth()->id();
        $newTemplate->updated_by = auth()->id();
        
        // Don't copy the preview image, let user upload a new one
        $newTemplate->preview_image = null;
        
        $newTemplate->save();

        return redirect()
            ->route('admin.content.templates.edit', $newTemplate)
            ->with('success', 'Template duplicated successfully.');
    }

    public function toggleActive(ContentTemplate $template): RedirectResponse
    {
        if ($template->is_system) {
            return redirect()
                ->route('admin.content.templates.index')
                ->with('error', 'System templates cannot be deactivated.');
        }

        $template->update([
            'is_active' => !$template->is_active,
            'updated_by' => auth()->id(),
        ]);

        $status = $template->is_active ? 'activated' : 'deactivated';

        return redirect()
            ->route('admin.content.templates.index')
            ->with('success', "Template {$status} successfully.");
    }

    public function preview(Request $request, ContentTemplate $template): Response
    {
        $data = $request->get('data', []);
        $renderedContent = $template->renderContent($data);

        return Inertia::render('admin/content/templates/Preview', [
            'template' => $template,
            'data' => $data,
            'renderedContent' => $renderedContent,
        ]);
    }
}