<?php

namespace App\Domains\Cars;

use App\Domains\Cars\ValueProviders\Contracts\CarValueProvider;
use App\Domains\Cars\ValueProviders\MarketCheckProvider;

class CarValueEstimatorService
{
    /** @var CarValueProvider[] */
    protected array $providers;

    public function __construct(?array $providers = null)
    {
        // Order of preference: MarketCheck only
        $this->providers = $providers ?? [
            new MarketCheckProvider(),
        ];
    }

    /**
     * Estimate current market value and provide depreciation projection.
     * Input keys: vin? make? model? year? trim? mileage? zipcode?, msrp?, purchase_price?, purchase_date?
     */
    public function estimate(array $input): array
    {
        $vehicle = [
            'vin' => (string) ($input['vin'] ?? ''),
            'make' => (string) ($input['make'] ?? ''),
            'model' => (string) ($input['model'] ?? ''),
            'year' => isset($input['year']) ? (int) $input['year'] : null,
            'trim' => (string) ($input['trim'] ?? ''),
            'mileage' => isset($input['mileage']) ? (int) $input['mileage'] : null,
            'zipcode' => (string) ($input['zipcode'] ?? ''),
        ];

        $market = $this->fetchMarketValue($vehicle);

        $baseValue = $market['value'] ?? null;
        if ($baseValue === null) {
            // fallback heuristic if no provider value and MSRP/purchase provided
            $baseValue = $this->fallbackHeuristicBaseValue($input);
        }

        $depreciation = $this->buildDepreciationProjection($baseValue, $vehicle, $input);

        return [
            'vehicle' => $vehicle,
            'market' => $market,
            'base_value' => $baseValue !== null ? round($baseValue, 2) : null,
            'depreciation' => $depreciation,
        ];
    }

    protected function fetchMarketValue(array $vehicle): ?array
    {
        foreach ($this->providers as $provider) {
            $res = $provider->fetch($vehicle);
            if ($res && isset($res['value'])) {
                return $res;
            }
        }

        return null;
    }

    protected function fallbackHeuristicBaseValue(array $input): ?float
    {
        $now = now();
        $purchaseDate = isset($input['purchase_date']) ? \Carbon\Carbon::parse($input['purchase_date']) : null;
        $base = isset($input['purchase_price']) ? (float) $input['purchase_price'] : (isset($input['msrp']) ? (float) $input['msrp'] : null);
        if ($base === null) {
            return null;
        }

        // Depreciate from purchase date to now using simple model
        $months = $purchaseDate ? max(0, $purchaseDate->diffInMonths($now)) : 0;

        return $this->depreciateValue($base, $months, $input['mileage'] ?? null);
    }

    /**
     * Build monthly depreciation projection for next N months (default 60) and past months since purchase if provided.
     */
    protected function buildDepreciationProjection(?float $baseValue, array $vehicle, array $input): array
    {
        $projectionMonths = (int) ($input['projection_months'] ?? 60);
        $purchaseDate = isset($input['purchase_date']) ? \Carbon\Carbon::parse($input['purchase_date']) : null;
        $now = now();

        $history = [];
        if ($purchaseDate && $baseValue !== null) {
            $pastMonths = max(0, $purchaseDate->diffInMonths($now));
            for ($i = 0; $i <= $pastMonths; $i++) {
                $value = $this->depreciateValue($baseValue, $i, $input['mileage'] ?? null);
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
                $value = $this->depreciateValue($baseValue, $i, $input['mileage'] ?? null);
                $future[] = [
                    'month' => $i,
                    'date' => $now->copy()->addMonths($i)->toDateString(),
                    'estimated_value' => round($value, 2),
                ];
            }
        }

        return [
            'model' => 'simple_declining',
            'history' => $history,
            'future' => $future,
            'notes' => 'This is an estimate; real-time market values may vary by condition, region, and trim.',
        ];
    }

    /**
     * Simple depreciation model:
     * - Immediate 10% off new car price on month 0 (drive-off), then
     * - 1.5% per month for first 12 months, 1% per month months 13-36, 0.75% per month beyond
     * - Additional mileage penalty: every 12k miles adds extra 1% total reduction
     */
    protected function depreciateValue(float $startValue, int $months, ?int $mileage = null): float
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
}
