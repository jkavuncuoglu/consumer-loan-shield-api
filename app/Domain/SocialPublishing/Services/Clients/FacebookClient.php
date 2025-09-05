<?php

namespace App\Domain\SocialPublishing\Services\Clients;

use App\Domain\SocialPublishing\Models\SocialAccount;
use App\Domain\SocialPublishing\Models\SocialPost;
use App\Domain\SocialPublishing\Services\PlatformClient;
use Illuminate\Support\Facades\Log;

class FacebookClient implements PlatformClient
{
    public function publish(SocialAccount $account, SocialPost $post): string
    {
        // Stub: integrate with Facebook Graph API here
        Log::info('Publishing to Facebook', ['account' => $account->handle(), 'post_id' => $post->id]);

        return 'fb_post_' . $post->id;
    }
}
