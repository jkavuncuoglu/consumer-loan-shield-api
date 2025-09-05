<?php

namespace App\Domain\SocialPublishing\Services;

use App\Domain\SocialPublishing\Models\SocialAccount;
use App\Domain\SocialPublishing\Models\SocialPost;

interface PlatformClient
{
    /**
     * Publish the social post using the given account.
     * Should throw an exception on failure.
     */
    public function publish(SocialAccount $account, SocialPost $post): string;
}
