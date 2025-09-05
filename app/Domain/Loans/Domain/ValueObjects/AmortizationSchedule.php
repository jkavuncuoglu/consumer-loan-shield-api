<?php

namespace App\Domain\Loans\Domain\ValueObjects;

class AmortizationSchedule
{
    public function __construct(
        public readonly array $schedule,
        public readonly float $totalInterest,
        public readonly bool $nonAmortizing = false
    ) {
    }

    public static function create(array $schedule, float $totalInterest, bool $nonAmortizing = false): self
    {
        return new self($schedule, $totalInterest, $nonAmortizing);
    }

    public function getBalances(): array
    {
        $balances = [];
        foreach ($this->schedule as $row) {
            $balances[] = (float) $row['balance'];
        }
        return $balances;
    }

    public function toArray(): array
    {
        return [
            'schedule' => $this->schedule,
            'total_interest' => round($this->totalInterest, 2),
            'non_amortizing' => $this->nonAmortizing,
        ];
    }
}