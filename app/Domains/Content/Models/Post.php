<?php

namespace App\Domains\Content\Models;

use App\Domains\Content\Enums\PostStatus;
use App\Domains\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Post extends Model
{
    use HasFactory;
    use SoftDeletes;
    use InteractsWithMedia;

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'status',
        'category_id',
        'author_id',
        'published_at',
        'scheduled_at',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'canonical_url',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'status' => PostStatus::class,
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'post_tag')->withTimestamps();
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Revision::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function registerMediaConversions(Media|null $media = null): void
    {
        // WebP thumbnail
        $this
            ->addMediaConversion('thumb')
            ->width(368)
            ->height(232)
            ->format('webp')
            ->sharpen(10)
            ->nonQueued();

        // Web delivery conversion with responsive images (WebP)
        $this
            ->addMediaConversion('web')
            ->format('webp')
            ->withResponsiveImages()
            ->nonQueued();
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            if (is_string($post->content) && $post->content !== '') {
                $post->content = static::rewriteContentToResponsive($post->content);
            }
        });
    }

    /**
     * Replace Markdown and HTML <img> tags with responsive WebP <img> using media-library.
     */
    private static function rewriteContentToResponsive(string $content): string
    {
        $rewrite = function (array $m): string {
            $url = $m[1] ?? '';
            $path = parse_url($url, PHP_URL_PATH) ?? '';
            $basename = $path !== '' ? basename($path) : '';

            if ($basename === '') {
                return $m[0];
            }

            /** @var Media|null $media */
            $media = Media::query()
                ->where('file_name', $basename)
                ->latest('id')
                ->first();

            if (!$media) {
                return $m[0];
            }

            $src = $media->getUrl('web');
            $srcset = method_exists($media, 'getSrcset') ? $media->getSrcset('web') : '';
            $sizes = '(max-width: 768px) 100vw, 768px';

            $imgTag = '<img src="' . e($src) . '"' . ($srcset ? ' srcset="' . e($srcset) . '" sizes="' . e($sizes) . '"' : '') . ' alt="">';

            return $imgTag;
        };

        // Replace Markdown image syntax
        $content = preg_replace_callback(
            '/!\[[^\]]*]\((https?:\/\/[^\s\)]+)(?:\s+"[^"]*")?\)/i',
            $rewrite,
            $content
        ) ?? $content;

        // Replace HTML <img> tags
        $content = preg_replace_callback(
            '/<img\s+[^>]*src=[\'"]([^\'"]+)[\'"][^>]*>/i',
            $rewrite,
            $content
        ) ?? $content;

        return $content;
    }
}
