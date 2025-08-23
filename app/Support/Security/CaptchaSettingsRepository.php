<?php

namespace App\Support\Security;

use App\Domain\Security\Domain\Repositories\CaptchaSettingsRepository as CaptchaSettingsRepositoryContract;
use Illuminate\Contracts\Container\Container;

class CaptchaSettingsRepository
{
    public function __construct(
        private Container $app,
    ) {
    }

    /**
     * Adapter to Domain-layer repository.
     *
     * @return array<string,mixed>
     */
    public function getAll(): array
    {
        /** @var CaptchaSettingsRepositoryContract $repo */
        $repo = $this->app->make(CaptchaSettingsRepositoryContract::class);

        return $repo->getAll();
    }

    /**
     * @param array<string,mixed> $values
     */
    public function setAll(array $values): void
    {
        /** @var CaptchaSettingsRepositoryContract $repo */
        $repo = $this->app->make(CaptchaSettingsRepositoryContract::class);
        $repo->setAll($values);
    }
}
