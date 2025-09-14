<?php

namespace App\Domain\Users\Console\Commands;

use App\Domain\Users\Models\User;
use Illuminate\Console\Command;

class UserDelete extends Command
{
    protected $signature = 'user:delete
                            {user : The user ID or email}
                            {--hard : Permanently delete the user instead of soft-deleting}';

    protected $description = 'Soft delete a user or permanently delete with --hard';

    public function handle(): int
    {
        $identifier = $this->argument('user');

        $user = is_numeric($identifier)
            ? User::withTrashed()->find($identifier)
            : User::withTrashed()->where('email', $identifier)->first();

        if (! $user) {
            $this->error('User not found by ID/email: ' . $identifier);
            return self::FAILURE;
        }

        $label = sprintf('#%s <%s>', $user->id, $user->email);

        if ($this->option('hard')) {
            if (! $this->confirm("Permanently delete user {$label}? This cannot be undone.", true)) {
                $this->info('Aborted.');
                return self::SUCCESS;
            }

            try {
                $user->forceDelete();
                $this->info("User {$label} permanently deleted.");
                return self::SUCCESS;
            } catch (\Throwable $e) {
                $this->error('Failed to permanently delete: ' . $e->getMessage());
                return self::FAILURE;
            }
        }

        if ($user->trashed()) {
            $this->warn("User {$label} is already archived (soft deleted).");
            return self::SUCCESS;
        }

        try {
            $user->delete();
            $this->info("User {$label} archived (soft deleted).");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Failed to soft delete: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
