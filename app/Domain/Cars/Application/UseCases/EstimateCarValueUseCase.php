<?php

namespace App\Domain\Cars\Application\UseCases;

use App\Domain\Cars\Application\DTOs\CarValueEstimationRequest;
use App\Domain\Cars\Application\DTOs\CarValueEstimationResponse;
use App\Domain\Cars\Domain\ValueObjects\Vehicle;
use App\Domain\Cars\Domain\Repositories\CarValueProviderRepository;
use App\Domain\Cars\Domain\Services\DepreciationCalculator;

class EstimateCarValueUseCase
{
    public function __construct(
        private readonly CarValueProviderRepository $carValueProviderRepository,
        private readonly DepreciationCalculator $depreciationCalculator
    ) {
    }

    public function execute(CarValueEstimationRequest $request): CarValueEstimationResponse
    {
        $vehicle = Vehicle::fromArray($request->toArray());
        
        // Fetch market value from external providers
        $market = $this->carValueProviderRepository->fetchMarketValue($vehicle);
        
        // Determine base value
        $baseValue = $market?->value;
        if ($baseValue === null) {
            // Use fallback heuristic if no provider value and MSRP/purchase provided
            $baseValue = $this->depreciationCalculator->calculateFallbackValue($request->toArray());
        }
        
        // Build depreciation projection
        $depreciation = $this->depreciationCalculator->buildProjection(
            $baseValue,
            $vehicle,
            $request->toArray(),
            $request->projectionMonths
        );
        
        return new CarValueEstimationResponse($vehicle, $market, $baseValue, $depreciation);
    }
}