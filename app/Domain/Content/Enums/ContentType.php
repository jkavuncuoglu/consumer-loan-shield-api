<?php

namespace App\Domain\Content\Enums;

enum ContentType: string
{
    case Post = 'post';
    case Page = 'page';

    public function label(): string
    {
        return match ($this) {
            self::Post => 'Post',
            self::Page => 'Page',
        };
    }
}
