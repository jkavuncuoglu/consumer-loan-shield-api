<?php

namespace App\Domains\SocialPublishing\Services\Clients;

use App\Domains\SocialPublishing\Models\SocialAccount;
use App\Domains\SocialPublishing\Models\SocialPost;
use App\Domains\SocialPublishing\Services\PlatformClient;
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
