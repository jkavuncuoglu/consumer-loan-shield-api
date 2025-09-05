<?php

namespace App\Domain\SocialPublishing\Infrastructure\Models;

use App\Domain\Content\Models\Post;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicationPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'post_id',
        'plan_json',
        'auto_share',
        'created_by',
    ];

    protected $casts = [
        'plan_json' => 'array',
        'auto_share' => 'boolean',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
