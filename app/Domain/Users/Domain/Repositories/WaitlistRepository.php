<?php

namespace App\Domain\Users\Domain\Repositories;

interface WaitlistRepository
{
    /**
     * Add an email to the waitlist.
     *
     * @param string $email
     * @param array<string,mixed> $meta
     */
    public function add(string $email, array $meta = []): void;
}
