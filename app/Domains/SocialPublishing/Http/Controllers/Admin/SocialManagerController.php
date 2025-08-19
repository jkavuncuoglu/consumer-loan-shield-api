<?php

namespace App\Domains\SocialPublishing\Http\Controllers\Admin;

use App\Domains\SocialPublishing\Models\SocialAccount;
use App\Domains\SocialPublishing\Models\SocialPost;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class SocialManagerController extends Controller
{
    public function calendar(): Response
    {
        $platforms = ['x', 'facebook', 'linkedin'];
        $accounts = SocialAccount::query()
            ->where('active', true)
            ->orderBy('platform')
            ->orderBy('account_name')
            ->get(['id', 'platform', 'account_name', 'account_handle']);

        return Inertia::render('admin/content/social-manager/SocialCalendar', [
            'platforms' => $platforms,
            'accounts' => $accounts,
        ]);
    }

    public function queue(): Response
    {
        $platforms = ['x', 'facebook', 'linkedin'];
        $accounts = SocialAccount::query()
            ->where('active', true)
            ->orderBy('platform')
            ->orderBy('account_name')
            ->get(['id', 'platform', 'account_name', 'account_handle']);

        return Inertia::render('admin/content/social-manager/SocialQueue', [
            'platforms' => $platforms,
            'accounts' => $accounts,
        ]);
    }
}
