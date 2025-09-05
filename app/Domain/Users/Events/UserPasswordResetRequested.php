<?php

namespace App\Domain\Users\Events;

use App\Domain\Users\Models\User;

class UserPasswordResetRequested
{
    public function __construct(public User $user)
    {
    }
}
