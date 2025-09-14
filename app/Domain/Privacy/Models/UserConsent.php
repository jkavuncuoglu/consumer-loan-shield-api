<?php

namespace App\Domain\Privacy\Models;

use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UserConsent extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'consent_type',
        'consent_given',
        'consent_data',
        'ip_address',
        'user_agent',
        'privacy_policy_version',
        'cookie_policy_version',
    ];

    protected $casts = [
        'consent_given' => 'boolean',
        'consent_data' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('consent_type', $type);
    }

    public function scopeGiven($query)
    {
        return $query->where('consent_given', true);
    }

    public function scopeWithdrawn($query)
    {
        return $query->where('consent_given', false);
    }
}
