<?php

namespace App\Domains\Cars\Queries;

use App\Domains\Cars\Models\CarTrims;
use App\Domains\Cars\Models\CarValueSnapshot;

class GetTrimValues
{
    /**
     * Compute aggregated pricing data for a given trim.
     * Returns keys:
     * - avg_price
     * - avg_price_low          (mapped from price_lowest; name kept per request)
     * - avg_price_lower
     * - avg_price_average
     * - avg_price_high
     * - msrp_price
     * - delta_vs_msrp
     * - estimated_value        (Car Value = Value_age × MileageFactor)
     */
    public function __invoke(CarTrims $trim): array
    {
        $usedAgg = CarValueSnapshot::query()
            ->where('trim_id', $trim->id)
            ->where('listing_type', 'used')
            ->selectRaw('
                AVG(price) as avg_price,
                AVG(price_lowest) as avg_price_lowest,
                AVG(price_lower) as avg_price_lower,
                AVG(price_average) as avg_price_average,
                AVG(price_high) as avg_price_high
            ')
            ->first();

        // Prefer the latest msrp row; fall back to summary if needed
        $msrpRow = CarValueSnapshot::query()
            ->where('trim_id', $trim->id)
            ->where('listing_type', 'msrp')
            ->latest('created_at')
            ->first();

        $summaryRow = CarValueSnapshot::query()
            ->where('trim_id', $trim->id)
            ->where('listing_type', 'summary')
            ->latest('created_at')
            ->first();

        $msrpPrice = $msrpRow->msrp_price
            ?? $summaryRow->msrp_price
            ?? null;

        $deltaVsMsrp = $summaryRow->delta_vs_msrp ?? null;

        // Ensure integers where possible
        $toInt = static function ($value) {
            return $value !== null ? (int) round((float) $value) : null;
        };

        // Estimate Value using simple model: Car Value = Value_age × MileageFactor
        // - Value_age: prefer market average (avg_price_average), then avg_price, then msrp
        // - MileageFactor: if both avg_price_lower and avg_price_average exist, use their ratio as a conservative mileage factor; otherwise 1.0
        $valueAge = $usedAgg?->avg_price_average
            ?? $usedAgg?->avg_price
            ?? $msrpPrice
            ?? null;

        $mileageFactor = 1.0;
        if (!empty($usedAgg?->avg_price_lower) && !empty($usedAgg?->avg_price_average)) {
            $avg = (float) $usedAgg->avg_price_average;
            if ($avg > 0) {
                $mileageFactor = max(0.0, min(2.0, (float) $usedAgg->avg_price_lower / $avg));
            }
        }

        $estimatedValue = null;
        if ($valueAge !== null) {
            $estimatedValue = (float) $valueAge * (float) $mileageFactor;
        }

        return [
            'avg_price' => $toInt($usedAgg?->avg_price),
            // Note: "avg_prive_low" intentionally matches the requested key;
            // it represents AVG(price_lowest).
            'avg_prive_low' => $toInt($usedAgg?->avg_price_lowest),
            'avg_price_lower' => $toInt($usedAgg?->avg_price_lower),
            'avg_price_average' => $toInt($usedAgg?->avg_price_average),
            'avg_price_high' => $toInt($usedAgg?->avg_price_high),
            'msrp_price' => $toInt($msrpPrice),
            'delta_vs_msrp' => $toInt($deltaVsMsrp),
            'estimated_value' => $toInt($estimatedValue),
        ];
    }
}
