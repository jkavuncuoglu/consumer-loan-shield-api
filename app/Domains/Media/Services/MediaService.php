<?php

namespace App\Domains\Media\Services;

use App\Domains\Media\Models\MediaItem;
use GuzzleHttp\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\ImageOptimizer\OptimizerChainFactory;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaService
{
    /**
     * Upload a file (image/video) to S3 via Spatie Media Library, optimizing images when possible.
     *
     * @return array{id:int, url:string, collection:string, disk:string, mime_type:string|null, size:int}
     */
    public function upload(UploadedFile $file, ?string $title = null, string $collection = 'uploads'): array
    {
        $mime = $file->getMimeType();
        $isImage = is_string($mime) && str_starts_with($mime, 'image/');
        // Enable responsive images only for raster formats supported by GD/Spatie image
        $enableResponsive = $isImage && !in_array($mime, ['image/svg+xml', 'image/x-icon'], true);

        // Optimize in-place for images (works on local tmp path)
        if ($isImage) {
            $optimizerChain = OptimizerChainFactory::create();

            try {
                $optimizerChain->optimize($file->getPathname());
            } catch (\Throwable $e) {
                // ignore optimizer errors; continue upload
            }
        }

        $item = new MediaItem([
            'title' => $title ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'type' => $isImage ? 'image' : 'other',
            'mime_type' => $mime,
            'size' => (int) $file->getSize(),
            'disk' => config('media-library.disk_name', 's3'),
        ]);
        $item->save();

        /** @var Media $media */
        $adder = $item->addMedia($file);
        if ($enableResponsive) {
            $adder->withResponsiveImages();
        }

        $media = $adder
            ->usingName($this->buildName($title ?: $file->getClientOriginalName()))
            ->toMediaCollection($collection, config('media-library.disk_name', 'media'));

        return [
            'id' => $item->id,
            'url' => $media->getUrl(),
            'collection' => $collection,
            'disk' => $media->disk,
            'mime_type' => $media->mime_type,
            'size' => (int) $media->size,
        ];
    }

    public function details(MediaItem $item): array
    {
        // Prefer the 'uploads' collection, fallback to any media
        $media = $item->getFirstMedia('uploads') ?? $item->getFirstMedia();

        return [
            'id' => $item->id,
            'title' => $item->title,
            'type' => $item->type,
            'mime_type' => $item->mime_type,
            'size' => $item->size,
            'disk' => $item->disk,
            'url' => $media?->getUrl(),
            'file_name' => $media?->file_name,
            'name' => $media?->name,
            'meta' => $item->meta ?? [],
            'created_at' => $item->created_at?->toDateTimeString(),
            'updated_at' => $item->updated_at?->toDateTimeString(),
        ];
    }

    public function updateAttributes(MediaItem $item, array $attributes): array
    {
        $item->title = $attributes['title'] ?? $item->title;
        $meta = $item->meta ?? [];
        foreach (['alt', 'seo_title', 'seo_description', 'caption'] as $k) {
            if (array_key_exists($k, $attributes)) {
                $meta[$k] = $attributes[$k];
            }
        }
        $item->meta = $meta;
        $item->save();

        return $this->details($item);
    }

    public function rename(MediaItem $item, string $newBaseName): array
    {
        $media = $item->getFirstMedia();
        if (!$media) {
            return $this->details($item);
        }

        $disk = Storage::disk($media->disk);
        $oldPath = $media->getPathRelativeToRoot();
        $ext = pathinfo($media->file_name, PATHINFO_EXTENSION);
        $newSlug = $this->buildName($newBaseName);
        $newFileName = $newSlug . ($ext ? '.' . strtolower($ext) : '');

        // Keep same directory
        $dir = trim(str_replace($media->file_name, '', $oldPath), '/');
        $newPath = ($dir ? $dir.'/' : '') . $newFileName;

        // Move file on disk if destination differs
        if ($oldPath !== $newPath) {
            $disk->move($oldPath, $newPath);
            // Update media record
            $media->file_name = $newFileName;
            $media->name = $newSlug;
            $media->save();
        }

        return $this->details($item);
    }

    public function optimize(MediaItem $item): array
    {
        $media = $item->getFirstMedia();
        if (!$media) {
            return $this->details($item);
        }

        $disk = Storage::disk($media->disk);
        $tmp = tempnam(sys_get_temp_dir(), 'optimg_') ?: (sys_get_temp_dir().'/optimg_'.uniqid());
        // Download to temp
        $contents = $disk->get($media->getPathRelativeToRoot());
        file_put_contents($tmp, $contents);

        // Optimize
        $optimizerChain = OptimizerChainFactory::create();

        try {
            $optimizerChain->optimize($tmp);
        } catch (\Throwable $e) {
            // ignore optimizer errors
        }

        // Re-upload optimized file
        $disk->put($media->getPathRelativeToRoot(), fopen($tmp, 'rb'), [
            'visibility' => 'public',
        ]);

        // Update sizes from disk
        $size = strlen($disk->get($media->getPathRelativeToRoot()));
        $media->size = $size;
        $media->save();

        // Mirror to MediaItem
        $item->size = $size;
        $item->save();

        @unlink($tmp);

        return $this->details($item);
    }

    /**
     * Import a remote file by URL into the media library.
     *
     * @return array{id:int, url:string, collection:string, disk:string, mime_type:string|null, size:int}
     */
    public function importFromUrl(string $url, ?string $title = null, string $collection = 'uploads'): array
    {
        $parts = parse_url($url);
        if (!$parts || !isset($parts['scheme']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw new \InvalidArgumentException('Invalid URL');
        }

        $client = new Client([
            'http_errors' => false,
            'timeout' => 30,
        ]);

        $resp = $client->get($url, ['stream' => true]);
        if ($resp->getStatusCode() !== 200) {
            throw new \RuntimeException('Failed to download file');
        }

        $mime = $resp->getHeaderLine('Content-Type') ?: null;

        // derive filename
        $pathName = isset($parts['path']) ? basename($parts['path']) : 'image';
        $baseName = pathinfo($pathName, PATHINFO_FILENAME) ?: 'image';
        $extFromPath = strtolower((string) pathinfo($pathName, PATHINFO_EXTENSION));
        $extFromMime = match ($mime) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            default => $extFromPath ?: 'bin',
        };
        $slug = $this->buildName($title ?: $baseName);
        $originalName = $slug . '.' . $extFromMime;

        // Save to temp file
        $tmp = tempnam(sys_get_temp_dir(), 'imprt_') ?: (sys_get_temp_dir().'/imprt_'.uniqid());
        $body = $resp->getBody();
        $stream = fopen($tmp, 'wb');
        while (!$body->eof()) {
            fwrite($stream, $body->read(8192));
        }
        fclose($stream);

        // Wrap as UploadedFile for reuse of upload()
        $uploaded = new UploadedFile($tmp, $originalName, $mime, null, true);

        try {
            return $this->upload($uploaded, $title ?: $baseName, $collection);
        } finally {
            @unlink($tmp);
        }
    }

    public function delete(MediaItem $item): JsonResponse
    {
        if ($item) {
            try {
                $item->delete();
            } catch (\Throwable $e) {
                //
            }
        }

        return response()->json(['success' => true]);
    }

    protected function buildName(string $base): string
    {
        $slug = Str::slug(pathinfo($base, PATHINFO_FILENAME));
        $slug = $slug !== '' ? $slug : 'file';

        return substr($slug, 0, 80);
    }
}
