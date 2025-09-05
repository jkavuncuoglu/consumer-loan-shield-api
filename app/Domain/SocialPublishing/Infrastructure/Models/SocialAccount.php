<?php

namespace App\Domain\SocialPublishing\Infrastructure\Models;

use App\Domain\SocialPublishing\Enums\Platform;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocialAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'platform',
        'account_name',
        'account_handle',
        'external_id',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'active',
    ];

    protected $casts = [
        'platform' => Platform::class,
        'token_expires_at' => 'datetime',
        'active' => 'boolean',
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
    ];

    public function posts(): HasMany
    {
        return $this->hasMany(SocialPost::class, 'account_id');
    }

    public function isExpired(): bool
    {
        return $this->token_expires_at !== null && now()->greaterThanOrEqualTo($this->token_expires_at);
    }

    protected function handle(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->account_handle ?: $this->account_name,
        );
    }
}
