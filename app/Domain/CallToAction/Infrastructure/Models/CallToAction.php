<?php

namespace App\Domain\CallToAction\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CallToAction extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'call_to_actions';

    protected $fillable = [
        'title',
        'slug',
        'description',
        'type', // button|banner|inline|sidebar
        'cta_text',
        'cta_url',
        'image',
        'position', // top|middle|bottom|sidebar|custom
        'post_auto_inject',
        'categories', // json array of category slugs or ids
        'tags', // json array of tag slugs or ids
        'priority',
        'active',
        'click_count',
        'impression_count',
    ];

    protected $casts = [
        'post_auto_inject' => 'boolean',
        'active' => 'boolean',
        'priority' => 'integer',
        'categories' => 'array',
        'tags' => 'array',
        'click_count' => 'integer',
        'impression_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (CallToAction $cta) {
            if (empty($cta->slug)) {
                $cta->slug = Str::slug($cta->title);
            }
        });
    }
}
