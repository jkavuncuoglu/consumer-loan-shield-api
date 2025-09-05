<?php

namespace App\Domain\Loans\Application\DTOs;

class LoanAnalysisRequest
{
    public function __construct(
        public readonly string $carMake,
        public readonly string $carModel,
        public readonly int $carYear,
        public readonly string $carTrim,
        public readonly ?int $mileage,
        public readonly float $loanAmount,
        public readonly float $downPayment,
        public readonly float $interestRate,
        public readonly int $loanTermMonths,
        public readonly ?float $monthlyPayment,
        public readonly float $tradeInValue,
        public readonly ?float $kbbValue
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            carMake: (string) ($data['car_make'] ?? ''),
            carModel: (string) ($data['car_model'] ?? ''),
            carYear: (int) ($data['car_year'] ?? 0),
            carTrim: (string) ($data['car_trim'] ?? ''),
            mileage: isset($data['mileage']) ? (int) $data['mileage'] : null,
            loanAmount: (float) $data['loan_amount'],
            downPayment: (float) ($data['down_payment'] ?? 0),
            interestRate: (float) $data['interest_rate'],
            loanTermMonths: (int) $data['loan_term_months'],
            monthlyPayment: isset($data['monthly_payment']) && $data['monthly_payment'] !== ''
                ? (float) $data['monthly_payment']
                : null,
            tradeInValue: (float) ($data['trade_in_value'] ?? 0.0),
            kbbValue: isset($data['kbb_value']) && $data['kbb_value'] !== '' 
                ? (float) $data['kbb_value'] 
                : null
        );
    }

    public function getCarData(): array
    {
        return [
            'make' => $this->carMake,
            'model' => $this->carModel,
            'year' => $this->carYear,
            'trim' => $this->carTrim,
            'mileage' => $this->mileage,
        ];
    }

    public function getLoanData(): array
    {
        return [
            'loan_amount' => $this->loanAmount,
            'down_payment' => $this->downPayment,
            'interest_rate' => $this->interestRate,
            'loan_term_months' => $this->loanTermMonths,
            'monthly_payment' => $this->monthlyPayment,
            'trade_in_value' => $this->tradeInValue,
        ];
    }
}