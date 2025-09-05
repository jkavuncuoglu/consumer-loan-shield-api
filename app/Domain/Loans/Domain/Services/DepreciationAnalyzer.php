<?php

namespace App\Domain\Loans\Domain\Services;

class DepreciationAnalyzer
{
    public function calculateCarValueCurve(?float $kbbValue, int $months): array
    {
        if ($kbbValue === null || $kbbValue <= 0 || $months <= 0) {
            return [];
        }

        $carValues = [round($kbbValue, 2)]; // month 0
        $currentValue = $kbbValue;

        for ($i = 1; $i <= $months; $i++) {
            // Two-phase monthly depreciation: faster early (first 18 months), then slower
            $rate = $i <= 18 ? 0.015 : 0.008; // 1.5% then 0.8%
            $currentValue = max(0.0, $currentValue * (1.0 - $rate));
            $carValues[] = round($currentValue, 2);
        }

        return $carValues;
    }

    public function findMonthsToPositiveEquity(array $balances, array $carValues): ?int
    {
        if (empty($carValues)) {
            return null;
        }

        $len = min(count($carValues), count($balances));
        for ($i = 0; $i < $len; $i++) {
            if ($balances[$i] <= $carValues[$i]) {
                return $i; // i months from now
            }
        }

        return null;
    }

    public function countMonthsDepreciationFaster(array $schedule, array $carValues): int
    {
        if (empty($carValues)) {
            return 0;
        }

        $monthsDepreciationFaster = 0;
        for ($i = 1; $i < min(count($carValues), count($schedule) + 1); $i++) {
            $depr = max(0.0, $carValues[$i - 1] - $carValues[$i]);
            $principalPaid = (float) $schedule[$i - 1]['principal'];
            
            if ($depr > $principalPaid + 0.0001) {
                $monthsDepreciationFaster++;
            } else {
                break;
            }
        }

        return $monthsDepreciationFaster;
    }

    public function calculateExtraPaymentSavings(
        float $principal,
        float $monthlyRate,
        int $term,
        float $baseMonthlyPayment,
        array $carValues,
        ?int $monthsToPositiveEquity
    ): ?int {
        if (empty($carValues) || $monthsToPositiveEquity === null) {
            return null;
        }

        $extraPayment = $baseMonthlyPayment + 50.0;
        $balance = $principal;
        $monthsExtra = 0;

        for ($m = 1; $m <= $term; $m++) {
            $interest = $monthlyRate > 0 ? $balance * $monthlyRate : 0.0;
            $principalPaid = max(0.0, $extraPayment - $interest);
            
            if ($principalPaid > $balance) {
                $principalPaid = $balance;
            }
            
            $balance = $balance - $principalPaid;
            $monthsExtra = $m;
            $cvIdx = min($m, count($carValues) - 1);
            
            if ($balance <= $carValues[$cvIdx]) {
                break;
            }
            
            if ($balance <= 0.00001) {
                break;
            }
        }

        return max(0, $monthsToPositiveEquity - $monthsExtra);
    }
}