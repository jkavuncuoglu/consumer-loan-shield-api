<?php

namespace App\Domain\Content\Posts\Presentation\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageUploadController extends Controller
{
    public function store(Request $request): Response
    {
        // Accept common image extensions and mimetypes; increase max to 10MB
        $request->validate([
            'image' => [
                'required',
                'file',
                'max:10240', // 10MB
                // Validate by extension and mimetype to be more permissive across browsers
                'mimes:jpg,jpeg,png,webp,gif,svg,avif',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif,image/svg+xml,image/avif',
            ],
        ]);

        if (!$request->hasFile('image')) {
            return response([
                'message' => 'No image file was uploaded.',
            ], 422);
        }

        $file = $request->file('image');
        if (!$file || !$file->isValid()) {
            return response([
                'message' => 'Uploaded image is invalid.',
            ], 422);
        }

        $dir = 'uploads/content/images/'.date('Y/m');

        // Build an SEO-friendly filename: <slug>-<shortid>.<ext>
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $originalBase = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'image';
        $requestedBase = (string) $request->input('name', $originalBase);
        $slug = Str::slug($requestedBase, '-');

        // Fallback if slugging produced an empty string
        if ($slug === '') {
            $slug = 'image';
        }

        // Keep slug reasonably short and append a short unique token
        $slug = substr($slug, 0, 60);
        $shortId = substr((string) Str::uuid(), 0, 8);

        $filename = "{$slug}-{$shortId}.{$ext}";

        $diskName = config('media-library.disk_name', 's3');
        $primaryDisk = Storage::disk($diskName);
        $path = null;
        $url = null;
        $usedDisk = $diskName;

        try {
            // 1) Try putFileAs with driver-agnostic options
            $path = $primaryDisk->putFileAs($dir, $file, $filename, [
                'visibility' => 'public',
                'mimetype' => $file->getMimeType() ?: 'application/octet-stream',
                'cacheControl' => 'public, max-age=31536000',
            ]);

            // 2) If empty key, try streaming with put
            if (empty($path)) {
                $path = $dir.'/'.$filename;
                $stream = fopen($file->getRealPath(), 'rb');
                $ok = $primaryDisk->put($path, $stream, [
                    'visibility' => 'public',
                    'mimetype' => $file->getMimeType() ?: 'application/octet-stream',
                    'cacheControl' => 'public, max-age=31536000',
                ]);
                if (is_resource($stream)) {
                    fclose($stream);
                }
                if ($ok !== true) {
                    $path = null;
                }
            }

            // 3) If still failing, fallback to local public disk
            if (empty($path)) {
                $public = Storage::disk('public');
                $usedDisk = 'public';
                $path = $public->putFileAs($dir, $file, $filename, [
                    'visibility' => 'public',
                ]);

                if (empty($path)) {
                    return response([
                        'message' => 'Failed to store image (both object storage and local fallback failed). Check disk configuration and permissions.',
                    ], 500);
                }

                $url = $public->url($path);
            } else {
                $url = $primaryDisk->url($path);
            }
        } catch (\Throwable $e) {
            return response([
                'message' => 'Failed to store image to storage.',
                'error' => $e->getMessage(),
            ], 500);
        }

        return response([
            'url' => $url,
            'path' => $path,
            'disk' => $usedDisk,
        ], 201);
    }
}
