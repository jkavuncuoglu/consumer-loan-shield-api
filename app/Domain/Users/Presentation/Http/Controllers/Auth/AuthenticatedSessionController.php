<?php

namespace App\Domain\Users\Presentation\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Show the login page.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // If the user has 2FA enabled and a configured secret, require secondary verification.
        $user = $request->user();
        if ($user && (bool) $user->two_factor_enabled && !empty($user->two_factor_secret)) {
            // Store pending login info in session and log out the partial session
            $request->session()->put('two_factor:id', $user->id);
            $request->session()->put('two_factor:remember', (bool) $request->boolean('remember'));

            // Logout current session so user isn't authenticated yet
            Auth::guard('web')->logout();

            // Regenerate session to prevent fixation, keep only our 2FA data
            $request->session()->regenerate();

            return redirect()->route('two-factor.login');
        }

        $request->session()->regenerate();

        // If 2FA is enabled but not configured, direct user to setup page after login
        if ($user && (bool) $user->two_factor_enabled && empty($user->two_factor_secret)) {
            return redirect()->route('two-factor.edit');
        }

        $target = ($user && $user->can('access-admin') && $user->can('view-dashboard'))
            ? route('admin.dashboard', absolute: false)
            : route('dashboard', absolute: false);

        return redirect()->intended($target);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
