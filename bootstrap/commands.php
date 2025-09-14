<?php

use App\Domain\Content\Posts\Console\Commands\PublishScheduledPosts;
use App\Domain\Users\Console\Commands\UserCreate;
use App\Domain\Users\Console\Commands\UserDelete;
use App\Domain\Users\Console\Commands\UserUpdate;

return [
    PublishScheduledPosts::class,
    UserCreate::class,
    UserUpdate::class,
    UserDelete::class,
];
