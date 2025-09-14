<?php

namespace App\Domain\Content\Models;

use App\Domain\Content\Enums\ContentType;
use App\Domain\Content\Posts\Models\Category;
use App\Domain\Content\Posts\Models\Revision;
use App\Domain\Content\Posts\Models\Tag;
use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Content extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'content';

    protected $fillable = [
        'type',
        'category_id',
        'author_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'status',
        'published_at',
        'scheduled_at',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'canonical_url',
        'template',
        'is_homepage',
    ];

    protected $casts = [
        'type' => ContentType::class,
        'published_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'is_homepage' => 'boolean',
    ];

    protected $dates = [
        'published_at',
        'scheduled_at',
        'deleted_at',
    ];

    // Relationships
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'content_tag', 'content_id', 'tag_id')
            ->withTimestamps();
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Revision::class, 'content_id');
    }

    // Scopes
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    public function scopePosts(Builder $query): Builder
    {
        return $query->where('type', ContentType::Post);
    }

    public function scopePages(Builder $query): Builder
    {
        return $query->where('type', ContentType::Page);
    }

    public function scopeHomepage(Builder $query): Builder
    {
        return $query->where('is_homepage', true);
    }

    // Accessors and Mutators
    public function getIsPostAttribute(): bool
    {
        return $this->type === ContentType::Post;
    }

    public function getIsPageAttribute(): bool
    {
        return $this->type === ContentType::Page;
    }

    public function getIsPublishedAttribute(): bool
    {
        return $this->status === 'published'
            && $this->published_at
            && $this->published_at <= now();
    }

    public function getIsDraftAttribute(): bool
    {
        return $this->status === 'draft';
    }

    public function getIsScheduledAttribute(): bool
    {
        return $this->status === 'published'
            && $this->published_at
            && $this->published_at > now();
    }

    // Helper methods
    public function publish(): void
    {
        $this->update([
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    public function unpublish(): void
    {
        $this->update([
            'status' => 'draft',
            'published_at' => null,
        ]);
    }

    public function schedule(\DateTime $date): void
    {
        $this->update([
            'status' => 'published',
            'published_at' => $date,
        ]);
    }

    // Route key name for URL generation
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
