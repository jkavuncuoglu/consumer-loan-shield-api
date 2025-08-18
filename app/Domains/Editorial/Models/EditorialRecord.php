<?php

namespace App\Domains\Editorial\Models;

use App\Domains\Content\Models\Post;
use App\Domains\Users\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EditorialRecord extends Model
{
    protected $table = 'editorial_meta';

    protected $fillable = [
        'post_id',
        'owner_id',
        'status',
        'due_date',
        'notes',
        'checklist_json',
    ];

    protected $casts = [
        'due_date' => 'date',
        'checklist_json' => 'array',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
