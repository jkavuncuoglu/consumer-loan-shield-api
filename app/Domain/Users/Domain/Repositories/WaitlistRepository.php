<?php

namespace App\Domain\Users\Domain\Repositories;

interface WaitlistRepository
{
    /**
     * Add an email to the waitlist.
     *
     * @param array<string,mixed> $meta
     */
    public function add(string $email, array $meta = []): void;
}
