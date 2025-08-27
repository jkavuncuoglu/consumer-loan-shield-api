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
        ];
    }
}
