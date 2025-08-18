<?php

namespace App\Domains\Users\Models;

use App\Domains\Users\Enums\Gender;
use Database\Factories\UserFactory as UserModelFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory;
    use Notifiable;
    use SoftDeletes;
    use Billable;
    use HasRoles;

    /**
     * Ensure the factory resolution points to our Database\\Factories\\UserFactory.
     */
    protected static function newFactory()
    {
        return UserModelFactory::new();
    }

    protected $fillable = [
        'first_name',
        'last_name',
        'username',
        'email',
        'phone',
        'password',
        'date_of_birth',
        'gender',
        'address_line1',
        'address_line2',
        'city',
        'state',
        'postal_code',
        'country',
        'two_factor_enabled',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'accepts_marketing',
        'referral_code',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'pending_email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'gender' => Gender::class,
            'date_of_birth' => 'date',
            'two_factor_enabled' => 'boolean',
            'accepts_marketing' => 'boolean',
            'two_factor_secret' => \App\Casts\EncryptedStringOptional::class,
            'two_factor_recovery_codes' => \App\Casts\EncryptedJsonOptional::class,
            'subscription_tier' => \App\Domains\Users\Enums\SubscriptionTier::class,
        ];
    }

    protected $with = ['roles'];

    public function garageVehicles()
    {
        return $this->hasMany(\App\Domains\Garage\Models\GarageVehicle::class);
    }
}
