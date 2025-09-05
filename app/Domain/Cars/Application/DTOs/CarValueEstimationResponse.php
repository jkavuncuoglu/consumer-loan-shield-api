<?php

namespace App\Domain\Cars\Application\DTOs;

use App\Domain\Cars\Domain\ValueObjects\Vehicle;
use App\Domain\Cars\Domain\ValueObjects\MarketValue;
use App\Domain\Cars\Domain\ValueObjects\DepreciationProjection;

class CarValueEstimationResponse
{
    public function __construct(
        public readonly Vehicle $vehicle,
        public readonly ?MarketValue $market,
        public readonly ?float $baseValue,
        public readonly DepreciationProjection $depreciation
    ) {
    }

    public function toArray(): array
    {
        return [
            'vehicle' => $this->vehicle->toArray(),
            'market' => $this->market?->toArray(),
            'base_value' => $this->baseValue !== null ? round($this->baseValue, 2) : null,
            'depreciation' => $this->depreciation->toArray(),
        ];
    }
}