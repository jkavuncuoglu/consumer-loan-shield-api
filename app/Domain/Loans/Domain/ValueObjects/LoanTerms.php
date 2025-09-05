<?php

namespace App\Domain\Loans\Domain\ValueObjects;

class LoanTerms
{
    public function __construct(
        public readonly float $loanAmount,
        public readonly float $downPayment,
        public readonly float $interestRate,
        public readonly int $termMonths,
        public readonly ?float $monthlyPayment = null,
        public readonly float $tradeInValue = 0.0
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            loanAmount: (float) $data['loan_amount'],
            downPayment: (float) ($data['down_payment'] ?? 0),
            interestRate: (float) $data['interest_rate'],
            termMonths: (int) $data['loan_term_months'],
            monthlyPayment: isset($data['monthly_payment']) && $data['monthly_payment'] !== '' 
                ? (float) $data['monthly_payment'] 
                : null,
            tradeInValue: (float) ($data['trade_in_value'] ?? 0.0)
        );
    }

    public function getTotalDebt(): float
    {
        return $this->loanAmount + $this->tradeInValue - $this->downPayment;
    }

    public function getPrincipal(): float
    {
        return max(0.0, $this->getTotalDebt());
    }

    public function getMonthlyRate(): float
    {
        return ($this->interestRate / 100.0) / 12.0;
    }

    public function toArray(): array
    {
        return [
            'loan_amount' => round($this->loanAmount, 2),
            'down_payment' => round($this->downPayment, 2),
            'interest_rate' => $this->interestRate,
            'loan_term_months' => $this->termMonths,
            'monthly_payment' => $this->monthlyPayment ? round($this->monthlyPayment, 2) : null,
            'trade_in_value' => round($this->tradeInValue, 2),
        ];
    }
}