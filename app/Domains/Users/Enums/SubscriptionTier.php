<?php

namespace App\Domains\Users\Enums;

enum SubscriptionTier: string
{
    case Free = 'free';
    case Pro = 'pro';
    case Enterprise = 'enterprise';

    public function garageCapacity(): int
    {
        return match ($this) {
            self::Free => 1,
            self::Pro => 5,
            self::Enterprise => 20,
        };
    }
}
