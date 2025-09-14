<?php

namespace App\Domain\Media\Presentation\Http\Controllers\Admin;

use App\Domain\Media\Models\MediaItem;
use App\Domain\Media\Services\MediaService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MediaController extends Controller
{
    public function __construct(private readonly MediaService $mediaService)
    {
    }

    public function index(Request $request): Response
    {
        $query = MediaItem::with(['creator', 'updater'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('original_name', 'like', "%{$search}%")
                  ->orWhere('alt_text', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('mime_type', 'like', $request->get('type') . '/%');
        }

        if ($request->filled('folder')) {
            $query->where('folder', $request->get('folder'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->get('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->get('date_to'));
        }

        $media = $query->paginate(24)->withQueryString();

        $folders = MediaItem::distinct()
            ->whereNotNull('folder')
            ->pluck('folder')
            ->sort()
            ->values();

        $stats = [
            'total_files' => MediaItem::count(),
            'total_size' => MediaItem::sum('size'),
            'images' => MediaItem::where('mime_type', 'like', 'image/%')->count(),
            'documents' => MediaItem::where('mime_type', 'like', 'application/%')->count(),
            'videos' => MediaItem::where('mime_type', 'like', 'video/%')->count(),
            'audio' => MediaItem::where('mime_type', 'like', 'audio/%')->count(),
        ];

        return Inertia::render('admin/media/Index', [
            'media' => $media,
            'folders' => $folders,
            'stats' => $stats,
            'filters' => $request->only(['search', 'type', 'folder', 'date_from', 'date_to']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'files' => 'required|array|max:10',
            'files.*' => 'required|file|max:51200', // 50MB max
            'folder' => 'nullable|string|max:255',
            'alt_text' => 'nullable|string|max:255',
        ]);

        $results = [];
        $folder = $request->get('folder', 'uploads');

        foreach ($request->file('files') as $file) {
            try {
                $result = $this->mediaService->upload($file, null, $folder);
                
                // Update alt text if provided
                if ($request->filled('alt_text')) {
                    MediaItem::where('id', $result['id'])
                        ->update(['alt_text' => $request->get('alt_text')]);
                }

                $results[] = $result;
            } catch (\Exception $e) {
                return response()->json([
                    'error' => 'Failed to upload file: ' . $file->getClientOriginalName(),
                    'message' => $e->getMessage()
                ], 422);
            }
        }

        return response()->json([
            'message' => 'Files uploaded successfully',
            'files' => $results
        ], 201);
    }

    public function show(MediaItem $media): Response
    {
        $media->load(['creator', 'updater']);

        return Inertia::render('admin/media/Show', [
            'media' => $media,
        ]);
    }

    public function update(Request $request, MediaItem $media): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'alt_text' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'folder' => 'nullable|string|max:255',
        ]);

        $validated['updated_by'] = auth()->id();

        $media->update($validated);

        return redirect()
            ->route('admin.media.index')
            ->with('success', 'Media item updated successfully.');
    }

    public function destroy(MediaItem $media): RedirectResponse
    {
        try {
            // Delete the physical file
            Storage::disk($media->disk)->delete($media->path);
            
            // Delete the database record
            $media->delete();

            return redirect()
                ->route('admin.media.index')
                ->with('success', 'Media item deleted successfully.');
        } catch (\Exception $e) {
            return redirect()
                ->route('admin.media.index')
                ->with('error', 'Failed to delete media item.');
        }
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:media_items,id',
        ]);

        $deleted = 0;
        $errors = [];

        foreach ($request->get('ids') as $id) {
            try {
                $media = MediaItem::findOrFail($id);
                Storage::disk($media->disk)->delete($media->path);
                $media->delete();
                $deleted++;
            } catch (\Exception $e) {
                $errors[] = "Failed to delete media item ID: {$id}";
            }
        }

        return response()->json([
            'message' => "{$deleted} items deleted successfully",
            'errors' => $errors,
        ]);
    }

    public function bulkMove(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:media_items,id',
            'folder' => 'required|string|max:255',
        ]);

        $moved = 0;
        $folder = $request->get('folder');

        MediaItem::whereIn('id', $request->get('ids'))
            ->update([
                'folder' => $folder,
                'updated_by' => auth()->id(),
                'updated_at' => now(),
            ]);

        $moved = count($request->get('ids'));

        return response()->json([
            'message' => "{$moved} items moved to '{$folder}' successfully",
        ]);
    }

    public function createFolder(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|regex:/^[a-zA-Z0-9\-_\s]+$/',
        ]);

        $folderName = $request->get('name');

        // Check if folder already exists
        if (MediaItem::where('folder', $folderName)->exists()) {
            return response()->json([
                'error' => 'Folder already exists',
            ], 422);
        }

        return response()->json([
            'message' => 'Folder name is available',
            'folder' => $folderName,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string|min:2',
            'type' => 'nullable|string|in:image,document,video,audio',
            'limit' => 'nullable|integer|min:1|max:50',
        ]);

        $query = MediaItem::query();

        $searchTerm = $request->get('query');
        $query->where(function ($q) use ($searchTerm) {
            $q->where('name', 'like', "%{$searchTerm}%")
              ->orWhere('original_name', 'like', "%{$searchTerm}%")
              ->orWhere('alt_text', 'like', "%{$searchTerm}%");
        });

        if ($request->filled('type')) {
            $type = $request->get('type');
            $query->where('mime_type', 'like', "{$type}/%");
        }

        $limit = $request->get('limit', 20);
        $results = $query->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'results' => $results,
            'total' => $results->count(),
        ]);
    }

    public function optimize(MediaItem $media): JsonResponse
    {
        try {
            if (!str_starts_with($media->mime_type, 'image/')) {
                return response()->json([
                    'error' => 'Only images can be optimized',
                ], 422);
            }

            $result = $this->mediaService->optimizeImage($media);

            return response()->json([
                'message' => 'Image optimized successfully',
                'original_size' => $result['original_size'],
                'optimized_size' => $result['optimized_size'],
                'savings' => $result['savings'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to optimize image',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function generateThumbnail(Request $request, MediaItem $media): JsonResponse
    {
        $request->validate([
            'width' => 'required|integer|min:50|max:2000',
            'height' => 'required|integer|min:50|max:2000',
            'quality' => 'nullable|integer|min:1|max:100',
        ]);

        try {
            if (!str_starts_with($media->mime_type, 'image/')) {
                return response()->json([
                    'error' => 'Only images can have thumbnails generated',
                ], 422);
            }

            $result = $this->mediaService->generateThumbnail(
                $media,
                $request->get('width'),
                $request->get('height'),
                $request->get('quality', 85)
            );

            return response()->json([
                'message' => 'Thumbnail generated successfully',
                'thumbnail_url' => $result['url'],
                'thumbnail_path' => $result['path'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to generate thumbnail',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}