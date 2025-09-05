<?php

namespace App\Domain\Editorial\Infrastructure\Models;

use App\Domain\Content\Models\Post;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reference extends Model
{
    protected $table = 'editorial_references';

    protected $fillable = [
        'post_id',
        'title',
        'url',
        'description',
        'rel',
        'archived_at',
    ];

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
