<?php

namespace App\Domain\Cars\Infrastructure\Repositories;

use App\Domain\Cars\Domain\Repositories\CarValueProviderRepository;
use App\Domain\Cars\Domain\ValueObjects\Vehicle;
use App\Domain\Cars\Domain\ValueObjects\MarketValue;
use App\Domain\Cars\ValueProviders\Contracts\CarValueProvider;
use App\Domain\Cars\ValueProviders\MarketCheckProvider;

class ExternalCarValueProviderRepository implements CarValueProviderRepository
{
    /** @var CarValueProvider[] */
    protected array $providers;

    public function __construct(?array $providers = null)
    {
        // Order of preference: MarketCheck only for now
        $this->providers = $providers ?? [
            new MarketCheckProvider(),
        ];
    }

    public function fetchMarketValue(Vehicle $vehicle): ?MarketValue
    {
        foreach ($this->providers as $provider) {
            $result = $provider->fetch($vehicle->toArray());
            if ($result && isset($result['value'])) {
                return MarketValue::fromArray($result);
            }
        }

        return null;
    }
}