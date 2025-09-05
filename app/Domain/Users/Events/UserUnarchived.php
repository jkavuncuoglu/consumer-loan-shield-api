<?php

namespace App\Domain\Users\Events;

use App\Domain\Users\Models\User;

class UserUnarchived
{
    public function __construct(public User $user)
    {
    }
}
