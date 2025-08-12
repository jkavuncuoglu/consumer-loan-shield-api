<?php

namespace App\Domains\Cars\ValueProviders\Contracts;

interface CarValueProvider
{
    /**
     * Attempt to fetch a market value for a vehicle.
     * Input keys may include: vin, make, model, year, trim, mileage, zipcode
     * Should return associative array with keys: provider, value (float), currency (string), timestamp (ISO8601)
     * or null if not available.
     */
    public function fetch(array $query): ?array;
}
