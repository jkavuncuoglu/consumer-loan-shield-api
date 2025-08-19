<?php

namespace App\Domains\Users\Events;

use App\Domains\Users\Models\User;

class UserPasswordResetRequested
{
    public function __construct(public User $user)
    {
    }
}
