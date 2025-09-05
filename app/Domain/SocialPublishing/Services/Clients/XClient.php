<?php

namespace App\Domain\SocialPublishing\Services\Clients;

use App\Domain\SocialPublishing\Models\SocialAccount;
use App\Domain\SocialPublishing\Models\SocialPost;
use App\Domain\SocialPublishing\Services\PlatformClient;
use Illuminate\Support\Facades\Log;

class XClient implements PlatformClient
{
    public function publish(SocialAccount $account, SocialPost $post): string
    {
        // Stub: integrate with X API here
        Log::info('Publishing to X', ['account' => $account->handle(), 'post_id' => $post->id]);

        return 'x_post_' . $post->id;
    }
}
