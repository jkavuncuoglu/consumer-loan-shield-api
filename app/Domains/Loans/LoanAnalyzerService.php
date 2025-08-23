<?php

namespace App\Domains\Loans;

class LoanAnalyzerService
{
    /**
     * Analyze loan inputs and return totals, amortization schedule, and LTV over time.
     *
     * Input keys:
     * - car_make, car_model, car_year, car_trim, mileage (optional)
     * - loan_amount (principal before DP), down_payment, interest_rate (APR %), term_months
     * - monthly_payment (optional), trade_in_value (can be negative to indicate negative equity)
     * - kbb_value (optional)
     */
    public function analyze(array $input): array
    {
        $car = [
            'make' => (string) ($input['car_make'] ?? ''),
            'model' => (string) ($input['car_model'] ?? ''),
            'year' => (int) ($input['car_year'] ?? 0),
            'trim' => (string) ($input['car_trim'] ?? ''),
            'mileage' => isset($input['mileage']) ? (int) $input['mileage'] : null,
        ];

        $loanAmount = (float) $input['loan_amount'];
        $down = (float) ($input['down_payment'] ?? 0);
        $aprPercent = (float) $input['interest_rate'];
        $term = (int) $input['loan_term_months'];
        $monthlyPaymentInput = isset($input['monthly_payment']) && $input['monthly_payment'] !== ''
            ? (float) $input['monthly_payment']
            : null;
        $tradeIn = (float) ($input['trade_in_value'] ?? 0.0); // negative means negative equity rolled in
        $kbb = isset($input['kbb_value']) && $input['kbb_value'] !== '' ? (float) $input['kbb_value'] : null;

        // Total debt = Loan amount + rolled-in negative equity - down payment
        $totalDebt = $loanAmount + $tradeIn - $down;
        // Starting principal (what you actually finance)
        $principal = max(0.0, $totalDebt);

        $r = ($aprPercent / 100.0) / 12.0; // monthly rate

        // If monthly payment not provided, compute standard amortized payment
        $monthlyPayment = $monthlyPaymentInput;
        if ($monthlyPayment === null) {
            if ($r > 0) {
                $monthlyPayment = $principal * ($r * pow(1 + $r, $term)) / (pow(1 + $r, $term) - 1);
            } else {
                $monthlyPayment = $term > 0 ? $principal / $term : 0.0;
            }
        }

        // Build amortization schedule
        $balance = $principal;
        $schedule = [];
        $totalInterest = 0.0;
        $nonAmortizing = false;
        for ($m = 1; $m <= $term; $m++) {
            $interest = $r > 0 ? $balance * $r : 0.0;
            $principalPaid = $monthlyPayment - $interest;
            if ($principalPaid <= 0) {
                // Payment too low to cover interest -> non-amortizing, stop here to avoid infinite loop
                $principalPaid = 0.0;
                $monthly = max($monthlyPayment, $interest);
                $nonAmortizing = true;
                $balanceAfter = $balance; // balloon grows or stays; we freeze schedule here
            } else {
                if ($principalPaid > $balance) {
                    $principalPaid = $balance;
                    $monthly = $interest + $principalPaid; // last payment may be smaller
                } else {
                    $monthly = $monthlyPayment;
                }
                $balanceAfter = $balance - $principalPaid;
            }
            $totalInterest += $interest;

            $ltv = null;
            if ($kbb && $kbb > 0) {
                // This is only initial LTV reference; per-month LTV uses car value curve below if available
                $ltv = ($balanceAfter / $kbb) * 100.0;
            }

            $schedule[] = [
                'month' => $m,
                'payment' => round($monthly, 2),
                'interest' => round($interest, 2),
                'principal' => round($principalPaid, 2),
                'balance' => round($balanceAfter, 2),
                'ltv' => $ltv !== null ? round($ltv, 2) : null,
            ];

            if ($nonAmortizing) {
                break;
            }
            $balance = $balanceAfter;
            if ($balance <= 0.00001) {
                // Early payoff
                break;
            }
        }

        // Build car value curve based on simple depreciation model if KBB provided
        $carValues = [];
        $months = count($schedule);
        if ($kbb !== null && $kbb > 0 && $months > 0) {
            $carValues[] = round($kbb, 2); // month 0 (now)
            $currentValue = (float) $kbb;
            for ($i = 1; $i <= $months; $i++) {
                // Two-phase monthly depreciation: faster early (first 18 months), then slower
                $rate = $i <= 18 ? 0.015 : 0.008; // 1.5% then 0.8%
                $currentValue = max(0.0, $currentValue * (1.0 - $rate));
                $carValues[] = round($currentValue, 2);
            }
        }

        // Compute comparisons over time
        $balances = [round($principal, 2)];
        foreach ($schedule as $row) {
            $balances[] = (float) $row['balance'];
        }

        $monthsToPositiveEquity = null;
        $underwaterNowAmount = null;
        $initialLtv = ($kbb && $kbb > 0) ? ($principal / $kbb) * 100.0 : null;
        $underwaterNow = false;
        if ($kbb && $kbb > 0) {
            $underwaterNowAmount = round(max(0.0, $principal - $kbb), 2);
            $underwaterNow = $principal > $kbb;
        }

        if (!empty($carValues)) {
            $len = min(count($carValues), count($balances));
            for ($i = 0; $i < $len; $i++) {
                if ($balances[$i] <= $carValues[$i]) {
                    $monthsToPositiveEquity = $i; // i months from now
                    break;
                }
            }
        }

        // Determine months where depreciation exceeds principal paid (early warning)
        $monthsDepreciationFaster = 0;
        if (!empty($carValues)) {
            for ($i = 1; $i < min(count($carValues), count($schedule) + 1); $i++) {
                $depr = max(0.0, $carValues[$i - 1] - $carValues[$i]);
                $principalPaid = (float) $schedule[$i - 1]['principal'];
                if ($depr > $principalPaid + 0.0001) {
                    $monthsDepreciationFaster++;
                } else {
                    break;
                }
            }
        }

        // Extra $50/month scenario impact on months to positive equity
        $monthsSavedWithExtra = null;
        if (!empty($carValues)) {
            $extraPayment = $monthlyPayment + 50.0;
            $bal = $principal;
            $monthsExtra = 0;
            for ($m = 1; $m <= $term; $m++) {
                $interest = $r > 0 ? $bal * $r : 0.0;
                $principalPaid = max(0.0, $extraPayment - $interest);
                if ($principalPaid > $bal) {
                    $principalPaid = $bal;
                }
                $bal = $bal - $principalPaid;
                $monthsExtra = $m;
                $cvIdx = min($m, count($carValues) - 1);
                if ($bal <= $carValues[$cvIdx]) {
                    break;
                }
                if ($bal <= 0.00001) {
                    break;
                }
            }
            if ($monthsToPositiveEquity !== null) {
                $monthsSavedWithExtra = max(0, $monthsToPositiveEquity - $monthsExtra);
            }
        }

        $result = [
            'car' => $car,
            'inputs' => [
                'loan_amount' => round($loanAmount, 2),
                'down_payment' => round($down, 2),
                'interest_rate' => $aprPercent,
                'loan_term_months' => $term,
                'monthly_payment' => round($monthlyPayment, 2),
                'trade_in_value' => round($tradeIn, 2),
                'kbb_value' => $kbb !== null ? round($kbb, 2) : null,
            ],
            'calculations' => [
                'total_debt' => round($totalDebt, 2),
                'principal_financed' => round($principal, 2),
                'total_interest' => round($totalInterest, 2),
                'initial_ltv_percent' => $initialLtv !== null ? round($initialLtv, 2) : null,
                'compare_to_kbb' => $kbb !== null ? (
                    $principal > $kbb ? 'Over KBB' : ($principal < $kbb ? 'Under KBB' : 'At KBB')
                ) : null,
                'kbb_delta' => $kbb !== null ? round($principal - $kbb, 2) : null,
            ],
            'amortization_schedule' => $schedule,
            'graph' => [
                // month 0..N
                'months' => range(0, count($balances) - 1),
                'balances' => array_map(fn ($v) => round($v, 2), $balances),
                'car_values' => !empty($carValues) ? $carValues : null,
            ],
            'warnings' => [
                'underwater_now' => $underwaterNow,
                'ltv_now_percent' => $initialLtv !== null ? round($initialLtv, 2) : null,
                'underwater_amount_now' => $underwaterNowAmount,
                'ltv_warning_level' => $initialLtv !== null ? ($initialLtv > 100 ? 'critical' : ($initialLtv > 80 ? 'warning' : 'ok')) : null,
                'months_to_positive_equity' => $monthsToPositiveEquity,
                'months_depreciation_faster' => $monthsDepreciationFaster,
                'extra_50_saves_months' => $monthsSavedWithExtra,
            ],
            'notes' => [
                'non_amortizing' => $nonAmortizing,
            ],
        ];

        return $result;
    }
}
