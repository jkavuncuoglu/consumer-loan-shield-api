<?php

namespace App\Domain\Users\Presentation\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class EmailController extends Controller
{
    /**
     * Request an email change.
     */
    public function requestChange(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string'],
        ]);

        if (!Hash::check($request->password, $request->user()->password)) {
            throw ValidationException::withMessages([
                'password' => ['The provided password is incorrect.'],
            ]);
        }

        // Store the pending email
        $request->user()->update([
            'pending_email' => $request->email,
        ]);

        // Generate signed URL for verification
        $verificationUrl = URL::temporarySignedRoute(
            'settings.email.verify',
            now()->addMinutes(60),
            [
                'id' => $request->user()->getKey(),
                'hash' => sha1($request->email),
            ]
        );

        // Send verification email (you would implement this)
        // Mail::to($request->email)->send(new EmailChangeVerification($verificationUrl));

        return back()->with('status', 'email-change-requested');
    }

    /**
     * Verify the email change.
     */
    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!$user->pending_email) {
            return redirect()->route('profile.edit')->with('error', 'No pending email change found.');
        }

        if (sha1($user->pending_email) !== $request->route('hash')) {
            return redirect()->route('profile.edit')->with('error', 'Invalid verification link.');
        }

        $user->update([
            'email' => $user->pending_email,
            'pending_email' => null,
            'email_verified_at' => now(),
        ]);

        return redirect()->route('profile.edit')->with('status', 'email-updated');
    }

    /**
     * Promote pending email to primary.
     */
    public function promote(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!$user->pending_email) {
            return back()->with('error', 'No pending email change found.');
        }

        $user->update([
            'email' => $user->pending_email,
            'pending_email' => null,
            'email_verified_at' => now(),
        ]);

        return back()->with('status', 'email-updated');
    }
}