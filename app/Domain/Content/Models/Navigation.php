<?php

namespace App\Domain\Content\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Navigation extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'url',
        'type',
        'target',
        'parent_id',
        'sort_order',
        'is_active',
        'menu_location',
        'css_class',
        'icon',
        'page_id',
        'post_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Navigation::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Navigation::class, 'parent_id')->orderBy('sort_order');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Content\Pages\Models\Page::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Content\Posts\Models\Post::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByLocation($query, string $location)
    {
        return $query->where('menu_location', $location);
    }

    public function scopeRootItems($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    public function getFullUrlAttribute(): string
    {
        if ($this->type === 'page' && $this->page) {
            return route('pages.show', $this->page->slug);
        }

        if ($this->type === 'post' && $this->post) {
            return route('blog.show', $this->post->slug);
        }

        if ($this->type === 'external') {
            return $this->url;
        }

        return $this->url ?: '#';
    }

    public function hasChildren(): bool
    {
        return $this->children()->exists();
    }
}