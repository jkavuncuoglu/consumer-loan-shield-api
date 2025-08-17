<?php

namespace App\Domains\Media\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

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
}
