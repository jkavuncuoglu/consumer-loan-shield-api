<?php

namespace App\Domain\Users\Application\UseCases;

use App\Domain\Users\Domain\Repositories\WaitlistRepository;

class AddEmailToWaitlist
{
    public function __construct(
        private readonly WaitlistRepository $waitlists,
    ) {
    }

    /**
     * @param array<string,mixed> $meta
     */
    public function handle(string $email, array $meta = []): void
    {
        $this->waitlists->add($email, $meta);
    }
}
