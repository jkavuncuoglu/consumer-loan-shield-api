<?php

namespace App\Domain\Users\Infrastructure\Repositories;

use App\Domain\Users\Domain\Repositories\WaitlistRepository;
use App\Domain\Users\Infrastructure\Models\WaitlistEntryModel;

class EloquentWaitlistRepository implements WaitlistRepository
{
    public function add(string $email, array $meta = []): void
    {
        $attributes = [
            'email' => mb_strtolower(trim($email)),
        ];

        $values = [
            'source' => $meta['source'] ?? null,
            'ip' => $meta['ip'] ?? null,
            'user_agent' => $meta['user_agent'] ?? null,
        ];

        // First-or-create by email to avoid duplicates
        WaitlistEntryModel::query()->updateOrCreate($attributes, $values);
    }
}
