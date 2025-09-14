<?php

namespace App\Domain\Content\Posts\Enums;

enum PostStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Approved = 'approved';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Archived = 'archived';

    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
