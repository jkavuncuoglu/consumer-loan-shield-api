<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserUpdate extends Command
{
    protected $signature = 'user:update {user : ID or email} '
        . '{--first_name=} {--last_name=} {--email=} {--phone=} {--date_of_birth=} {--gender=} '
        . '{--address_line1=} {--address_line2=} {--city=} {--state=} {--postal_code=} {--country=} {--role=} '
        . '{--disable-api-token} {--disable-2fa}';

    protected $description = 'Update a user\'s profile info, change/add email, or disable API token / 2FA';

    public function handle(): int
    {
        $identifier = $this->argument('user');
        /** @var User|null $user */
        $user = is_numeric($identifier)
            ? User::withTrashed()->find($identifier)
            : User::withTrashed()->where('email', $identifier)->orWhere('username', $identifier)->first();

        if (!$user) {
            $this->error('User not found');
            return self::FAILURE;
        }

        $changes = [];

        $fields = [
            'first_name', 'last_name', 'email', 'phone', 'date_of_birth', 'gender',
            'address_line1', 'address_line2', 'city', 'state', 'postal_code', 'country',
        ];

        foreach ($fields as $field) {
            $val = $this->option($field);
            if ($val !== null) {
                $changes[$field] = $val;
                $user->{$field} = $val;
            }
        }

        // Role update (expects role id or name depending on app setup)
        if (($roleOpt = $this->option('role')) !== null) {
            // Try to sync via spatie/laravel-permission if present
            if (method_exists($user, 'syncRoles')) {
                // If numeric assume role id; otherwise treat as name
                try {
                    if (is_numeric($roleOpt)) {
                        // Find role model by id if available
                        $roleModel = class_exists('Spatie\\Permission\\Models\\Role') ? \Spatie\Permission\Models\Role::find($roleOpt) : null;
                        if ($roleModel) {
                            $user->syncRoles([$roleModel]);
                            $changes['role'] = $roleModel->name;
                        } else {
                            $this->warn('Role id not found or spatie role model missing; syncing by id skipped');
                        }
                    } else {
                        $user->syncRoles([$roleOpt]);
                        $changes['role'] = (string) $roleOpt;
                    }
                } catch (\Throwable $e) {
                    $this->warn('Failed to update role: ' . $e->getMessage());
                }
            } else {
                $this->warn('User model does not support roles (syncRoles missing)');
            }
        }

        // Disable Personal Access Tokens (Sanctum)
        if ($this->option('disable-api-token')) {
            try {
                if (method_exists($user, 'tokens')) {
                    $deleted = $user->tokens()->delete();
                    $changes['api_tokens_revoked'] = $deleted;
                } else {
                    $this->warn('User model has no tokens() relationship; skipping token revocation');
                }
            } catch (\Throwable $e) {
                $this->warn('Failed to revoke tokens: ' . $e->getMessage());
            }
        }

        // Disable 2FA
        if ($this->option('disable-2fa')) {
            // Common columns: two_factor_secret, two_factor_recovery_codes, two_factor_confirmed_at
            $user->two_factor_secret = null;
            $user->two_factor_recovery_codes = null;
            if (property_exists($user, 'two_factor_confirmed_at') || \Schema::hasColumn($user->getTable(), 'two_factor_confirmed_at')) {
                $user->two_factor_confirmed_at = null;
            }
            $changes['two_factor_disabled'] = true;
        }

        if (!empty($changes)) {
            $user->save();
        }

        $this->info('Updated user #' . $user->id);
        foreach ($changes as $k => $v) {
            $this->line(" - {$k}: " . (is_scalar($v) ? $v : json_encode($v)));
        }
        if (empty($changes)) {
            $this->comment('No changes provided. Nothing to update.');
        }

        return self::SUCCESS;
    }
}
