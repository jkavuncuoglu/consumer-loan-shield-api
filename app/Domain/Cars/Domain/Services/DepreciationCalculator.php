<?php

namespace App\Domain\Cars\Domain\Services;

use App\Domain\Cars\Domain\ValueObjects\Vehicle;
use App\Domain\Cars\Domain\ValueObjects\DepreciationProjection;
use Carbon\Carbon;

class DepreciationCalculator
{
    /**
     * Simple depreciation model:
     * - Immediate 10% off new car price on month 0 (drive-off), then
     * - 1.5% per month for first 12 months, 1% per month months 13-36, 0.75% per month beyond
     * - Additional mileage penalty: every 12k miles adds extra 1% total reduction
     */
    public function calculateDepreciation(float $startValue, int $months, ?int $mileage = null): float
    {
        $value = $startValue * 0.90; // immediate off-lot drop
        
        for ($m = 1; $m <= $months; $m++) {
            if ($m <= 12) {
                $rate = 0.015;
            } elseif ($m <= 36) {
                $rate = 0.01;
            } else {
                $rate = 0.0075;
            }
            $value *= (1 - $rate);
        }
        
        if ($mileage !== null) {
            $penaltySteps = (int) floor($mileage / 12000);
            $value *= max(0.0, 1 - 0.01 * $penaltySteps);
        }

        return max(0.0, $value);
    }

    public function buildProjection(
        ?float $baseValue,
        Vehicle $vehicle,
        array $input,
        int $projectionMonths = 60
    ): DepreciationProjection {
        $purchaseDate = isset($input['purchase_date']) ? Carbon::parse($input['purchase_date']) : null;
        $now = now();

        $history = [];
        if ($purchaseDate && $baseValue !== null) {
            $pastMonths = max(0, $purchaseDate->diffInMonths($now));
            for ($i = 0; $i <= $pastMonths; $i++) {
                $value = $this->calculateDepreciation($baseValue, $i, $vehicle->mileage);
                $history[] = [
                    'month' => -$i,
                    'date' => $purchaseDate->copy()->addMonths($i)->toDateString(),
                    'estimated_value' => round($value, 2),
                ];
            }
        }

        $future = [];
        if ($baseValue !== null) {
            for ($i = 0; $i <= $projectionMonths; $i++) {
                $value = $this->calculateDepreciation($baseValue, $i, $vehicle->mileage);
                $future[] = [
                    'month' => $i,
                    'date' => $now->copy()->addMonths($i)->toDateString(),
                    'estimated_value' => round($value, 2),
                ];
            }
        }

        return DepreciationProjection::create('simple_declining', $history, $future);
    }

    public function calculateFallbackValue(array $input): ?float
    {
        $now = now();
        $purchaseDate = isset($input['purchase_date']) ? Carbon::parse($input['purchase_date']) : null;
        $base = isset($input['purchase_price']) ? (float) $input['purchase_price'] : (isset($input['msrp']) ? (float) $input['msrp'] : null);
        
        if ($base === null) {
            return null;
        }

        // Depreciate from purchase date to now using simple model
        $months = $purchaseDate ? max(0, $purchaseDate->diffInMonths($now)) : 0;

        return $this->calculateDepreciation($base, $months, $input['mileage'] ?? null);
    }
}