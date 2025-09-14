<?php

namespace App\Domain\Content\Pages\Models;

use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Page extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'excerpt',
        'status',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'canonical_url',
        'template',
        'is_homepage',
        'author_id',
        'published_at',
    ];

    protected $casts = [
        'is_homepage' => 'boolean',
        'published_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($page) {
            if (empty($page->slug)) {
                $page->slug = Str::slug($page->title);
            }
            
            if (empty($page->author_id)) {
                $page->author_id = auth()->id();
            }

            if ($page->status === 'published' && !$page->published_at) {
                $page->published_at = now();
            }
        });

        static::updating(function ($page) {
            if ($page->isDirty('title') && empty($page->getOriginal('slug'))) {
                $page->slug = Str::slug($page->title);
            }

            if ($page->isDirty('status') && $page->status === 'published' && !$page->published_at) {
                $page->published_at = now();
            }

            // If setting as homepage, unset other homepages
            if ($page->isDirty('is_homepage') && $page->is_homepage) {
                static::where('id', '!=', $page->id)->update(['is_homepage' => false]);
            }
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeHomepage($query)
    {
        return $query->where('is_homepage', true);
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function getMetaTitleAttribute($value)
    {
        return $value ?: $this->title;
    }

    public function getExcerptAttribute($value)
    {
        if ($value) {
            return $value;
        }

        return Str::limit(strip_tags($this->content), 160);
    }

    public function getUrlAttribute()
    {
        return route('pages.show', $this->slug);
    }

    public static function getHomepage()
    {
        return static::homepage()->published()->first();
    }

    public static function getAvailableTemplates()
    {
        return [
            'default' => 'Default Template',
            'full-width' => 'Full Width',
            'sidebar' => 'With Sidebar',
            'landing' => 'Landing Page',
            'contact' => 'Contact Page',
        ];
    }
}