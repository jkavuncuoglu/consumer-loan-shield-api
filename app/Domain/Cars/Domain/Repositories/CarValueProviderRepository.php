<?php

namespace App\Domain\Cars\Domain\Repositories;

use App\Domain\Cars\Domain\ValueObjects\Vehicle;
use App\Domain\Cars\Domain\ValueObjects\MarketValue;

interface CarValueProviderRepository
{
    /**
     * Fetch market value for a vehicle from external providers
     */
    public function fetchMarketValue(Vehicle $vehicle): ?MarketValue;
}