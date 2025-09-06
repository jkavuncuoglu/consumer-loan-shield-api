<?php

namespace App\Console;

use App\Domain\Content\Console\Commands\PublishScheduledPosts;
use App\Console\Commands\UserUpdate;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Register the commands for the application.
     *
     * Including commands outside the default app/Console/Commands folder.
     *
     * @var array<class-string>
     */
    protected $commands = [
        PublishScheduledPosts::class,
        UserUpdate::class,
    ];

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('content:publish-scheduled')->everyMinute();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        // Commands are auto discovered and those listed in $commands are registered.
    }
}
