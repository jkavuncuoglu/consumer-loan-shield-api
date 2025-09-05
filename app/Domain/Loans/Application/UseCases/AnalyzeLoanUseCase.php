<?php

namespace App\Domain\Loans\Application\UseCases;

use App\Domain\Loans\Application\DTOs\LoanAnalysisRequest;
use App\Domain\Loans\Domain\ValueObjects\LoanTerms;
use App\Domain\Loans\Domain\ValueObjects\LoanAnalysis;
use App\Domain\Loans\Domain\Services\AmortizationCalculator;
use App\Domain\Loans\Domain\Services\DepreciationAnalyzer;

class AnalyzeLoanUseCase
{
    public function __construct(
        private readonly AmortizationCalculator $amortizationCalculator,
        private readonly DepreciationAnalyzer $depreciationAnalyzer
    ) {
    }

    public function execute(LoanAnalysisRequest $request): LoanAnalysis
    {
        $loanTerms = LoanTerms::fromArray($request->getLoanData());
        $car = $request->getCarData();
        
        // Build amortization schedule
        $amortizationSchedule = $this->amortizationCalculator->buildAmortizationSchedule(
            $loanTerms, 
            $request->kbbValue
        );
        
        $monthlyPayment = $this->amortizationCalculator->calculateMonthlyPayment($loanTerms);
        $principal = $loanTerms->getPrincipal();
        $totalDebt = $loanTerms->getTotalDebt();
        
        // Calculate initial metrics
        $initialLtv = ($request->kbbValue && $request->kbbValue > 0) 
            ? ($principal / $request->kbbValue) * 100.0 
            : null;
        
        $underwaterNow = $request->kbbValue && $request->kbbValue > 0 && $principal > $request->kbbValue;
        $underwaterNowAmount = $underwaterNow 
            ? round(max(0.0, $principal - $request->kbbValue), 2) 
            : null;
        
        // Build car value curve
        $carValues = $this->depreciationAnalyzer->calculateCarValueCurve(
            $request->kbbValue, 
            count($amortizationSchedule->schedule)
        );
        
        // Build balances array
        $balances = [round($principal, 2)];
        $balances = array_merge($balances, $amortizationSchedule->getBalances());
        
        // Calculate warnings and projections
        $monthsToPositiveEquity = $this->depreciationAnalyzer->findMonthsToPositiveEquity($balances, $carValues);
        $monthsDepreciationFaster = $this->depreciationAnalyzer->countMonthsDepreciationFaster(
            $amortizationSchedule->schedule, 
            $carValues
        );
        $monthsSavedWithExtra = $this->depreciationAnalyzer->calculateExtraPaymentSavings(
            $principal,
            $loanTerms->getMonthlyRate(),
            $loanTerms->termMonths,
            $monthlyPayment,
            $carValues,
            $monthsToPositiveEquity
        );
        
        $calculations = [
            'total_debt' => round($totalDebt, 2),
            'principal_financed' => round($principal, 2),
            'total_interest' => round($amortizationSchedule->totalInterest, 2),
            'initial_ltv_percent' => $initialLtv !== null ? round($initialLtv, 2) : null,
            'compare_to_kbb' => $request->kbbValue !== null ? (
                $principal > $request->kbbValue ? 'Over KBB' : 
                ($principal < $request->kbbValue ? 'Under KBB' : 'At KBB')
            ) : null,
            'kbb_delta' => $request->kbbValue !== null ? round($principal - $request->kbbValue, 2) : null,
        ];
        
        $graph = [
            'months' => range(0, count($balances) - 1),
            'balances' => array_map(fn ($v) => round($v, 2), $balances),
            'car_values' => !empty($carValues) ? $carValues : null,
        ];
        
        $warnings = [
            'underwater_now' => $underwaterNow,
            'ltv_now_percent' => $initialLtv !== null ? round($initialLtv, 2) : null,
            'underwater_amount_now' => $underwaterNowAmount,
            'ltv_warning_level' => $initialLtv !== null ? (
                $initialLtv > 100 ? 'critical' : ($initialLtv > 80 ? 'warning' : 'ok')
            ) : null,
            'months_to_positive_equity' => $monthsToPositiveEquity,
            'months_depreciation_faster' => $monthsDepreciationFaster,
            'extra_50_saves_months' => $monthsSavedWithExtra,
        ];
        
        $notes = [
            'non_amortizing' => $amortizationSchedule->nonAmortizing,
        ];
        
        return new LoanAnalysis(
            $car,
            $loanTerms,
            $amortizationSchedule,
            $calculations,
            $graph,
            $warnings,
            $notes
        );
    }
}