<?php

namespace App\Domain\SocialPublishing\Presentation\Http\Controllers\Admin;

use App\Domain\SocialPublishing\Models\SocialAccount;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SocialAccountsController extends Controller
{
    public function index(): Response
    {
        $accounts = SocialAccount::query()
            ->orderBy('platform')
            ->orderBy('account_name')
            ->get(['id', 'platform', 'account_name', 'account_handle', 'active', 'token_expires_at']);

        return Inertia::render('admin/content/social-manager/AccountConnections', [
            'accounts' => $accounts,
            'platforms' => ['x', 'facebook', 'linkedin'],
        ]);
    }

    public function connect(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'platform' => ['required', 'in:x,facebook,linkedin'],
            'account_name' => ['required', 'string', 'max:255'],
            'account_handle' => ['nullable', 'string', 'max:255'],
            'access_token' => ['nullable', 'string'],
            'refresh_token' => ['nullable', 'string'],
            'token_expires_at' => ['nullable', 'date'],
            'active' => ['nullable', 'boolean'],
        ]);

        $acc = new SocialAccount($data);
        $acc->user_id = $request->user()?->id;
        $acc->active = array_key_exists('active', $data) ? (bool) $data['active'] : true;
        $acc->save();

        return back()->with('success', 'Account connected');
    }

    public function destroy(SocialAccount $account): RedirectResponse
    {
        $account->delete();

        return back()->with('success', 'Account removed');
    }
}