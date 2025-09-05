<?php

namespace App\Domain\Users\Events;

use App\Domain\Users\Models\User;

class UserArchived
{
    public function __construct(public User $user)
    {
    }
}
