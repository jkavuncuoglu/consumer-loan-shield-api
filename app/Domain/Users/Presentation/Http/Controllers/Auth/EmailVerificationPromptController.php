<?php

namespace App\Domain\Users\Presentation\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationPromptController extends Controller
{
    /**
     * Show the email verification prompt page.
     */
    public function __invoke(Request $request): RedirectResponse|Response
    {
        return $request->user()->hasVerifiedEmail()
                    ? (function() use ($request) {
                        $user = $request->user();
                        $target = ($user && $user->can('access-admin') && $user->can('view-dashboard'))
                            ? route('admin.dashboard', absolute: false)
                            : route('dashboard', absolute: false);
                        return redirect()->intended($target);
                    })()
                    : Inertia::render('auth/VerifyEmail', ['status' => $request->session()->get('status')]);
    }
}
