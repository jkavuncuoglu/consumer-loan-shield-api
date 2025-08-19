<?php

namespace App\Domains\SocialPublishing\Enums;

enum Platform: string
{
    case X = 'x';
    case Facebook = 'facebook';
    case LinkedIn = 'linkedin';

    public function label(): string
    {
        return match ($this) {
            self::X => 'X (Twitter)',
            self::Facebook => 'Facebook',
            self::LinkedIn => 'LinkedIn',
        };
    }
}
