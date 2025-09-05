<?php

namespace App\Domain\Loans\Domain\ValueObjects;

class LoanAnalysis
{
    public function __construct(
        public readonly array $car,
        public readonly LoanTerms $loanTerms,
        public readonly AmortizationSchedule $amortizationSchedule,
        public readonly array $calculations,
        public readonly array $graph,
        public readonly array $warnings,
        public readonly array $notes
    ) {
    }

    public function toArray(): array
    {
        return [
            'car' => $this->car,
            'inputs' => $this->loanTerms->toArray(),
            'calculations' => $this->calculations,
            'amortization_schedule' => $this->amortizationSchedule->schedule,
            'graph' => $this->graph,
            'warnings' => $this->warnings,
            'notes' => $this->notes,
        ];
    }
}