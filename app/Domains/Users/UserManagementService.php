<?php

namespace App\Domains\Users;

use App\Domains\Users\Events\UserArchived;
use App\Domains\Users\Events\UserUnarchived;
use App\Domains\Users\Events\UserPasswordResetRequested;
use App\Domains\Users\Events\UserTwoFactorToggled;
use App\Domains\Users\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Domains\Users\Mail\NewUserWelcome;

class UserManagementService
{
    public function createUser(string $name, string $email, ?string $role = null, ?string $tempPassword = null): User
    {
        [$first, $last] = $this->splitName($name);
        $password = $tempPassword ?: Str::password(12);

        $user = User::create([
            'first_name' => $first,
            'last_name' => $last,
            'email' => $email,
            'password' => $password, // hashed via cast
        ]);

        if ($role) {
            $user->syncRoles([$role]);
        }

        // Send welcome email
        try {
            Mail::to($user->email)->queue(new NewUserWelcome($user, $password));
        } catch (\Throwable $e) {
            Log::warning('Failed to queue welcome email', ['user_id' => $user->id, 'error' => $e->getMessage()]);
        }

        $this->logActivity('user.created', $user, ['role' => $role !== null ? $role : null]);

        return $user;
    }

    public function updateUser(User $user, array $data): User
    {
        $user->fill($data);
        $user->save();
        $this->logActivity('user.updated', $user);
        return $user;
    }

    public function archiveUser(User $user): void
    {
        if ($user->trashed()) {
            return;
        }
        $user->delete();
        Event::dispatch(new UserArchived($user));
        $this->logActivity('user.archived', $user);
    }

    public function unarchiveUser(User $user): void
    {
        if (! $user->trashed()) {
            return;
        }
        $user->restore();
        Event::dispatch(new UserUnarchived($user));
        $this->logActivity('user.unarchived', $user);
    }

    public function toggleTwoFactor(User $user, bool $enable): void
    {
        $user->two_factor_enabled = $enable;
        // Clear secrets so user must set up again on next login when enabling; also clear on disable for safety
        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->save();

        Event::dispatch(new UserTwoFactorToggled($user, $enable));
        $this->logActivity('user.2fa.toggled', $user, ['enabled' => $enable]);
    }

    public function sendPasswordReset(User $user): void
    {
        Password::sendResetLink(['email' => $user->email]);
        Event::dispatch(new UserPasswordResetRequested($user));
        $this->logActivity('user.password.reset.requested', $user);
    }

    private function splitName(string $name): array
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));
        if ($name === '') {
            return ['User', ''];
        }
        $parts = explode(' ', $name, 2);
        if (count($parts) === 1) {
            return [$parts[0], ''];
        }
        return [$parts[0], $parts[1]];
    }

    private function logActivity(string $event, User $user, array $extra = []): void
    {
        try {
            if (function_exists('activity')) {
                activity('users')
                    ->performedOn($user)
                    ->withProperties($extra)
                    ->log($event);
            } else {
                Log::info($event, array_merge(['user_id' => $user->id], $extra));
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to record activity', ['event' => $event, 'user_id' => $user->id, 'error' => $e->getMessage()]);
        }
    }
}
