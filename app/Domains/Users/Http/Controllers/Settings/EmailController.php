<?php

namespace App\Domains\Users\Http\Controllers\Settings;

use App\Domains\Users\Models\User;
use App\Domains\Users\Notifications\NewEmailVerification;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

class EmailController extends Controller
{
    public function requestChange(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique(User::class, 'email')->ignore($user->id),
                Rule::unique(User::class, 'pending_email'),
            ],
        ]);

        $pendingEmail = $validated['email'];

        // Set pending email and reset its verification status
        $user->pending_email = $pendingEmail;
        $user->pending_email_verified_at = null;
        $user->save();

        // Generate a signed verification URL for the pending email
        $verificationUrl = URL::temporarySignedRoute(
            'settings.email.verify',
            now()->addMinutes(config('auth.verification.expire', 60)),
            [
                'id' => $user->getKey(),
                'hash' => sha1(strtolower(trim($pendingEmail))),
            ],
        );

        Notification::route('mail', $pendingEmail)
            ->notify(new NewEmailVerification($user, $verificationUrl));

        return back()->with('status', 'verification-link-sent');
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = User::findOrFail($request->route('id'));

        if (! $request->hasValidSignature()) {
            abort(403, 'Invalid or expired verification link.');
        }

        if (empty($user->pending_email)) {
            return to_route('profile.edit')->with('status', 'no-pending-email');
        }

        $hash = (string) $request->route('hash');

        if (! hash_equals($hash, sha1(strtolower(trim($user->pending_email))))) {
            abort(403, 'Invalid verification hash.');
        }

        $user->pending_email_verified_at = now();
        $user->save();

        return to_route('profile.edit')->with('status', 'pending-email-verified');
    }

    public function promote(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (empty($user->pending_email) || ! $user->pending_email_verified_at) {
            return back()->withErrors(['email' => 'No verified pending email to promote.']);
        }

        if (strcasecmp($user->email, $user->pending_email) === 0) {
            // Same email, just clear pending
            $user->pending_email = null;
            $user->pending_email_verified_at = null;
            $user->save();

            return back()->with('status', 'email-unchanged');
        }

        // Switch primary email to the verified pending email
        $user->email = $user->pending_email;
        $user->email_verified_at = now();
        $user->pending_email = null;
        $user->pending_email_verified_at = null;
        $user->save();

        return back()->with('status', 'email-updated');
    }
}
