<?php

namespace App\Domains\Users\Console\Commands;

use App\Domains\Users\Jobs\SendUserVerificationEmailJob;
use App\Domains\Users\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class CreateUser extends Command
{
    protected $signature = 'users:create
        {--first-name= : First name}
        {--last-name= : Last name}
        {--email= : Email address}
        {--username= : Username}
        {--phone= : Phone number}
        {--role= : Role to assign (superadmin|admin|subscriber|guest)}
        {--password= : Set password now (leave empty to force reset)}
        {--verify-now : Mark email as verified immediately (skip email)}';

    protected $description = 'Create a user with optional immediate verification or send a confirmation email that redirects to password reset.';

    public function handle(): int
    {
        $firstName = $this->option('first-name') ?: $this->ask('First name');
        $lastName = $this->option('last-name') ?: $this->ask('Last name');
        $email = $this->option('email') ?: $this->ask('Email');
        $username = $this->option('username') ?: $this->ask('Username');
        $phone = $this->option('phone') ?: $this->anticipate('Phone (optional)', []);
        $role = $this->option('role');
        $password = $this->option('password');
        $verifyNow = (bool) $this->option('verify-now');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Invalid email address.');

            return self::INVALID;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('A user with this email already exists.');

            return self::FAILURE;
        }

        if (User::query()->where('username', $username)->exists()) {
            $this->error('A user with this username already exists.');

            return self::FAILURE;
        }

        if ($role && ! Role::where('name', $role)->exists()) {
            $this->warn("Role '{$role}' does not exist. Skipping role assignment.");
            $role = null;
        }

        if (! $password) {
            // generate a temporary random password so the record is valid; the user will set a new one via reset
            $password = Str::password();
        }

        $user = new User();
        $user->first_name = $firstName;
        $user->last_name = $lastName;
        $user->username = $username;
        $user->email = $email;
        $user->phone = $phone;
        $user->password = Hash::make($password);

        if ($verifyNow) {
            $user->email_verified_at = now();
        }

        $user->save();

        if ($role) {
            $user->syncRoles([$role]);
        }

        if (! $verifyNow) {
            // Queue a confirmation email which, for CLI-created users, will redirect to reset password after verification
            SendUserVerificationEmailJob::dispatch($user->id, true);
            $this->info('Confirmation email queued.');
        } else {
            $this->info('User marked as verified.');
        }

        $this->line("User #{$user->id} created: {$user->first_name} {$user->last_name} <{$user->email}>");
        $this->line('Role: '.($role ?: 'none'));
        $this->line('Note: If you did not set a password explicitly, the user will be forced to reset it via the emailed link.');

        return self::SUCCESS;
    }
}
