<?php

namespace App\Domain\Content\Posts\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommentBlacklist extends Model
{
    use HasFactory;

    protected $table = 'comment_blacklist';

    protected $fillable = [
        'keyword',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];
}
