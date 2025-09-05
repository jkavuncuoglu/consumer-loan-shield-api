<?php

namespace App\Domain\Cars\Domain\ValueObjects;

class MarketValue
{
    public function __construct(
        public readonly string $provider,
        public readonly float $value,
        public readonly string $currency,
        public readonly string $timestamp
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            provider: $data['provider'],
            value: (float) $data['value'],
            currency: $data['currency'] ?? 'USD',
            timestamp: $data['timestamp']
        );
    }

    public function toArray(): array
    {
        return [
            'provider' => $this->provider,
            'value' => $this->value,
            'currency' => $this->currency,
            'timestamp' => $this->timestamp,
        ];
    }
}