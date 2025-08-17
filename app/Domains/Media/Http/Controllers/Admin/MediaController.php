<?php

namespace App\Domains\Media\Http\Controllers\Admin;

use App\Domains\Media\Models\MediaItem;
use App\Domains\Media\Services\MediaService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MediaController extends Controller
{
    public function __construct(private readonly MediaService $media) {}

    public function index(Request $request): Response
    {
        $query = MediaItem::query()->with('media')->latest();
        $items = $query->paginate(24)->through(function (MediaItem $item) {
            // Try the 'uploads' collection first, then fallback to any media
            $first = $item->getFirstMedia('uploads') ?? $item->getFirstMedia();
            return [
                'id' => $item->id,
                'title' => $item->title,
                'type' => $item->type,
                'mime_type' => $item->mime_type,
                'size' => $item->size,
                'url' => $first?->getUrl(),
                'created_at' => $item->created_at?->toDateTimeString(),
            ];
        });

        return Inertia::render('admin/media/Index', [
            'items' => $items,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:20480'], // 20MB
        ]);

        $file = $request->file('file');
        $this->media->upload($file, $request->string('title')->toString() ?: null, 'uploads');

        return back()->with('success', 'Media uploaded');
    }

    public function show(MediaItem $media): JsonResponse
    {
        return response()->json($this->media->details($media));
    }

    public function update(Request $request, MediaItem $media): JsonResponse
    {
        $data = $request->validate([
            'title' => ['nullable','string','max:255'],
            'alt' => ['nullable','string','max:500'],
            'seo_title' => ['nullable','string','max:255'],
            'seo_description' => ['nullable','string','max:1000'],
            'caption' => ['nullable','string','max:1000'],
        ]);

        $result = $this->media->updateAttributes($media, $data);

        return response()->json($result);
    }

    public function rename(Request $request, MediaItem $media): JsonResponse
    {
        $data = $request->validate([
            'file_name' => ['required','string','max:255'],
        ]);

        $result = $this->media->rename($media, $data['file_name']);

        return response()->json($result);
    }

    public function optimize(MediaItem $media): JsonResponse
    {
        $result = $this->media->optimize($media);
        return response()->json($result);
    }

    public function destroy(Request $request, MediaItem $media): JsonResponse|RedirectResponse
    {
        $result = $this->media->delete($media);

        if ($request->expectsJson() || $request->ajax()) {
            return $result instanceof JsonResponse ? $result : response()->json(['success' => true]);
        }

        return back()->with('success', 'Media deleted');
    }
}
