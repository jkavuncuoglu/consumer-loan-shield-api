<?php

namespace App\Domain\SocialPublishing\Infrastructure\Models;

use App\Domain\Content\Models\Post;
use App\Domain\SocialPublishing\Enums\Platform;
use App\Domain\SocialPublishing\Enums\SocialStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialPost extends Model
{
    use HasFactory;

    protected $fillable = [
        'post_id',
        'account_id',
        'platform',
        'caption',
        'link_url',
        'image_path',
        'scheduled_at',
        'published_at',
        'status',
        'failure_reason',
        'utm_json',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'platform' => Platform::class,
        'status' => SocialStatus::class,
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
        'utm_json' => 'array',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class, 'account_id');
    }
}
