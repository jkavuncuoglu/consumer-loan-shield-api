<?php

namespace App\Domain\Users\Presentation\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            $user = $request->user();
            $target = ($user && $user->can('access-admin') && $user->can('view-dashboard'))
                ? route('admin.dashboard', absolute: false)
                : route('dashboard', absolute: false);

            return redirect()->intended($target.'?verified=1');
        }

        $request->fulfill();

        $user = $request->user();
        $target = ($user && $user->can('access-admin') && $user->can('view-dashboard'))
            ? route('admin.dashboard', absolute: false)
            : route('dashboard', absolute: false);

        return redirect()->intended($target.'?verified=1');
    }
}
