<?php

namespace App\Domain\Security\Domain\Repositories;

interface CaptchaSettingsRepository
{
    /**
     * @return array<string,mixed>
     */
    public function getAll(): array;

    /**
     * @param array<string,mixed> $values
     */
    public function setAll(array $values): void;
}
