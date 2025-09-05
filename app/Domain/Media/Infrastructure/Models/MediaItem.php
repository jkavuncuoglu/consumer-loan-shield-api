<?php

namespace App\Domain\Media\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaItem extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $table = 'media_items';

    protected $fillable = [
        'title',
        'type',
        'mime_type',
        'size',
        'disk',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function registerMediaCollections(): void
    {
        $this
            ->addMediaCollection('uploads')
            ->useDisk(config('media-library.disk_name', 'media'))
            ->withResponsiveImages();
    }

    public function registerMediaConversions(Media|null $media = null): void
    {
        // Thumbnail conversion (WebP)
        $this
            ->addMediaConversion('thumb')
            ->width(368)
            ->height(232)
            ->format('webp')
            ->sharpen(10)
            ->nonQueued();

        // JPEG fallback thumbnail
        $this
            ->addMediaConversion('thumb_jpg')
            ->width(368)
            ->height(232)
            ->format('jpg')
            ->sharpen(10)
            ->nonQueued();

        // Main web delivery conversion (WebP) with responsive images
        $this
            ->addMediaConversion('web')
            ->format('webp')
            ->withResponsiveImages()
            ->nonQueued();

        // Fallback JPEG delivery with responsive images
        $this
            ->addMediaConversion('web_jpg')
            ->format('jpg')
            ->withResponsiveImages()
            ->nonQueued();
    }
}
