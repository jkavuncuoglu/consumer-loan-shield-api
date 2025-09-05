<?php

namespace App\Domain\Media\Presentation\Http\Controllers\Admin;

use App\Domain\Media\Services\MediaService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ImageUploadController extends Controller
{
    public function __construct(private readonly MediaService $media)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'max:10240', 'mimetypes:image/jpeg,image/png,image/webp,image/gif,image/svg+xml,image/avif'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('image');
        $result = $this->media->upload($file, $request->string('name')->toString() ?: null, 'images');

        return response()->json([
            'url' => $result['url'],
            'id' => $result['id'],
            'disk' => $result['disk'],
        ], 201);
    }
}