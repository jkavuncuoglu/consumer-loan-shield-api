<?php

namespace App\Domains\SocialPublishing\Services;

use App\Domains\SocialPublishing\Models\SocialAccount;
use App\Domains\SocialPublishing\Models\SocialPost;

interface PlatformClient
{
    /**
     * Publish the social post using the given account.
     * Should throw an exception on failure.
     */
    public function publish(SocialAccount $account, SocialPost $post): string;
}
