<?php

namespace App\Domain\Content\Posts\Presentation\Console\Commands;

use App\Domain\Content\Posts\Enums\PostStatus;
use App\Domain\Content\Posts\Models\Post;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PublishScheduledPosts extends Command
{
    protected $signature = 'content:publish-scheduled';

    protected $description = 'Publish posts that are scheduled and due';

    public function handle(): int
    {
        $now = CarbonImmutable::now();
        $count = 0;

        DB::transaction(function () use (&$count, $now) {
            $posts = Post::where('status', PostStatus::Scheduled)
                ->whereNotNull('scheduled_at')
                ->where('scheduled_at', '<=', $now)
                ->lockForUpdate()
                ->get();

            foreach ($posts as $post) {
                $post->status = PostStatus::Published;
                $post->published_at = $post->published_at ?: $now;
                $post->save();
                $count++;
            }
        });

        $this->info("Published {$count} scheduled post(s).");

        return self::SUCCESS;
    }
}
