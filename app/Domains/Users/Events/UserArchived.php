<?php

namespace App\Domains\Users\Events;

use App\Domains\Users\Models\User;

class UserArchived
{
    public function __construct(public User $user)
    {
    }
}
