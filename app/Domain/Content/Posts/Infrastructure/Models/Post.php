<?php

namespace App\Domain\Content\Posts\Infrastructure\Models;

use App\Domain\Content\Posts\Enums\PostStatus;
use App\Domain\Users\Models\User;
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

        // JPEG fallback thumbnail
        $this
            ->addMediaConversion('thumb_jpg')
            ->width(368)
            ->height(232)
            ->format('jpg')
            ->sharpen(10)
            ->nonQueued();

        // Web delivery conversion with responsive images (WebP)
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

        if ($driver === 'pgsql') {
            $jsonVisits = "COALESCE((stats->>'visits')::int, 0)";
        } elseif ($driver === 'sqlite') {
            // SQLite JSON1 extension: json_extract returns text; cast to integer
            $jsonVisits = "COALESCE(CAST(json_extract(stats, '$.visits') AS INTEGER), 0)";
        } else {
            // MySQL / MariaDB
            $jsonVisits = "COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(stats, '$.visits')) AS UNSIGNED), 0)";
        }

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
        } elseif ($driver === 'sqlite') {
            DB::update(
                "update posts set stats = json_set(COALESCE(stats, '{}'), '$.visits', COALESCE(CAST(json_extract(stats, '$.visits') AS INTEGER), 0) + 1) where id = ?",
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

            $sizes = '(max-width: 1200px) 100vw, 1200px';

            $buildSrcSet = function(Media $m, string $conv): string {
                if (method_exists($m, 'getSrcset')) {
                    return (string) $m->getSrcset($conv);
                }
                $urls = $m->getResponsiveImageUrls($conv);
                if (empty($urls)) {
                    $url = $m->getUrl($conv);
                    return $url ? ($url.' 1200w') : '';
                }
                $parts = [];
                foreach ($urls as $u) {
                    $w = 0;
                    if (preg_match('/-(\\d+)x\./', $u, $mm)) {
                        $w = (int) ($mm[1] ?? 0);
                    }
                    if ($w > 0) {
                        $parts[] = $u.' '.$w.'w';
                    }
                }
                usort($parts, function($a, $b) {
                    $aw = (int) preg_replace('/^.*\\s(\\d+)w$/', '$1', $a);
                    $bw = (int) preg_replace('/^.*\\s(\\d+)w$/', '$1', $b);
                    return $aw <=> $bw;
                });
                return implode(', ', $parts);
            };

            $webpSrc = $media->getUrl('web');
            $jpgSrc = $media->getUrl('web_jpg') ?: $media->getUrl();
            $webpSrcset = $buildSrcSet($media, 'web');
            $jpgSrcset = $buildSrcSet($media, 'web_jpg');

            $alt = ucwords(str_replace(['-', '_'], ' ', pathinfo($basename, PATHINFO_FILENAME)));

            $picture = '<picture>'
                . ($webpSrc ? '<source type="image/webp" srcset="' . e($webpSrcset) . '" sizes="' . e($sizes) . '">' : '')
                . ($jpgSrc ? '<source type="image/jpeg" srcset="' . e($jpgSrcset) . '" sizes="' . e($sizes) . '">' : '')
                . '<img src="' . e($jpgSrc ?: $webpSrc) . '" alt="' . e($alt) . '" loading="lazy" decoding="async">'
                . '</picture>';

            return $picture;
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
