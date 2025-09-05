<?php

namespace App\Domain\Editorial\Infrastructure\Models;

use App\Domain\Content\Models\Post;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostLink extends Model
{
    protected $table = 'post_links';

    protected $fillable = [
        'source_post_id',
        'target_post_id',
        'anchor_text',
    ];

    public function source(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'source_post_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'target_post_id');
    }
}
