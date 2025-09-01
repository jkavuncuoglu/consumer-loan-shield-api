<?php

namespace App\Domains\Content\Models;

use App\Domains\Content\Enums\PostStatus;
use App\Domains\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Post extends Model implements HasMedia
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
        'stats' => 'array',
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

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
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

    public function getVisitsAttribute(): int
    {
        $stats = $this->stats ?? [];

        return (int)($stats['visits'] ?? 0);
    }

    public function scopeOrderBySort($query, ?string $sort = null)
    {
        $sort = $sort ?: 'newest';
        $driver = DB::connection()->getDriverName();
        $jsonVisits = $driver === 'pgsql'
            ? "COALESCE((stats->>'visits')::int, 0)"
            : "COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(stats, '$.visits')) AS UNSIGNED), 0)";

        return match ($sort) {
            'oldest' => $query->orderBy('published_at', 'asc'),
            'title_az' => $query->orderBy('title', 'asc'),
            'title_za' => $query->orderBy('title', 'desc'),
            'most_read' => $query->orderByRaw($jsonVisits . ' desc')->orderBy('published_at', 'desc'),
            default => $query->orderBy('published_at', 'desc'), // newest
        };
    }

    public function incrementVisits(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            DB::update(
                "update posts set stats = jsonb_set(COALESCE(stats, '{}'::jsonb), '{visits}', to_jsonb(COALESCE((stats->>'visits')::int,0)+1), true) where id = ?",
                [$this->id],
            );
        } else {
            // MySQL / MariaDB
            DB::update(
                "update posts set stats = JSON_SET(COALESCE(stats, JSON_OBJECT()), '$.visits', COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(stats, '$.visits')) AS UNSIGNED), 0) + 1) where id = ?",
                [$this->id],
            );
        }
        // Sync in-memory value (optional)
        $this->refresh();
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
            $content,
        ) ?? $content;

        // Replace HTML <img> tags
        $content = preg_replace_callback(
            '/<img\s+[^>]*src=[\'"]([^\'"]+)[\'"][^>]*>/i',
            $rewrite,
            $content,
        ) ?? $content;

        return $content;
    }
}
