<?php

namespace App\Domain\Loans\Domain\Services;

use App\Domain\Loans\Domain\ValueObjects\LoanTerms;
use App\Domain\Loans\Domain\ValueObjects\AmortizationSchedule;

class AmortizationCalculator
{
    public function calculateMonthlyPayment(LoanTerms $loanTerms): float
    {
        if ($loanTerms->monthlyPayment !== null) {
            return $loanTerms->monthlyPayment;
        }

        $principal = $loanTerms->getPrincipal();
        $r = $loanTerms->getMonthlyRate();
        $term = $loanTerms->termMonths;

        if ($r > 0) {
            return $principal * ($r * pow(1 + $r, $term)) / (pow(1 + $r, $term) - 1);
        }

        return $term > 0 ? $principal / $term : 0.0;
    }

    public function buildAmortizationSchedule(LoanTerms $loanTerms, ?float $kbbValue = null): AmortizationSchedule
    {
        $principal = $loanTerms->getPrincipal();
        $r = $loanTerms->getMonthlyRate();
        $term = $loanTerms->termMonths;
        $monthlyPayment = $this->calculateMonthlyPayment($loanTerms);

        $balance = $principal;
        $schedule = [];
        $totalInterest = 0.0;
        $nonAmortizing = false;

        for ($m = 1; $m <= $term; $m++) {
            $interest = $r > 0 ? $balance * $r : 0.0;
            $principalPaid = $monthlyPayment - $interest;

            if ($principalPaid <= 0) {
                // Payment too low to cover interest -> non-amortizing
                $principalPaid = 0.0;
                $monthly = max($monthlyPayment, $interest);
                $nonAmortizing = true;
                $balanceAfter = $balance;
            } else {
                if ($principalPaid > $balance) {
                    $principalPaid = $balance;
                    $monthly = $interest + $principalPaid;
                } else {
                    $monthly = $monthlyPayment;
                }
                $balanceAfter = $balance - $principalPaid;
            }

            $totalInterest += $interest;

            $ltv = null;
            if ($kbbValue && $kbbValue > 0) {
                $ltv = ($balanceAfter / $kbbValue) * 100.0;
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
                break;
            }
        }

        return AmortizationSchedule::create($schedule, $totalInterest, $nonAmortizing);
    }
}