<?php

namespace App\Domain\Users\Presentation\Http\Controllers\Auth;

use App\Domain\Users\Http\Requests\UserStoreRequest;
use App\Domain\Users\UserService;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly UserService $users)
    {
    }

    /**
     * Show the registration page.
     */
    public function create(): Response
    {
        return Inertia::render('auth/Register');
    }

    /**
     * Handle an incoming registration request using domain validation.
     */
    public function store(UserStoreRequest $request): RedirectResponse
    {
        $user = $this->users->create($request->validated());

        event(new Registered($user));

        Auth::login($user);

        return to_route('dashboard');
    }
}
