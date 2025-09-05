<?php

namespace App\Domain\Users\Models;

use App\Domain\Users\Enums\Gender;
use Database\Factories\UserFactory as UserModelFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use SoftDeletes;
    use Billable;
    use HasRoles;

    /**
     * Spatie Permission guard to use for roles/permissions.
     */
    protected $guard_name = 'web';

    /**
     * Use archived_at for soft delete semantics.
     */
    public const DELETED_AT = 'archived_at';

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
            'subscription_tier' => \App\Domain\Users\Enums\SubscriptionTier::class,
            'archived_at' => 'datetime',
        ];
    }

    protected $with = ['roles'];

    public function garageVehicles()
    {
        return $this->hasMany(\App\Domain\Garage\Models\GarageVehicle::class);
    }

    public function isArchived(): bool
    {
        return !is_null($this->archived_at);
    }

    public function enableTwoFactor(): void
    {
        $this->two_factor_enabled = true;
        $this->save();
    }

    public function disableTwoFactor(): void
    {
        $this->two_factor_enabled = false;
        $this->save();
    }
}
