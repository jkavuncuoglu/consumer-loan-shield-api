<?php

namespace App\Domains\SocialPublishing\Enums;

enum SocialStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Publishing = 'publishing';
    case Published = 'published';
    case Failed = 'failed';
    case Canceled = 'canceled';
}
