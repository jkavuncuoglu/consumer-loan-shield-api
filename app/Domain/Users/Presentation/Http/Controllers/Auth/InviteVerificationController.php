<?php

namespace App\Domain\Users\Presentation\Http\Controllers\Auth;

use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class InviteVerificationController extends Controller
{
    public function __invoke(Request $request, $id, $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            abort(403);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        // If force_reset requested, generate a reset token and redirect to reset form
        if ((int) $request->query('force_reset', 0) === 1) {
            $token = Password::broker()->createToken($user);

            return redirect()->route('password.reset', ['token' => $token, 'email' => $user->email]);
        }

        return redirect()->route('dashboard');
    }
}
