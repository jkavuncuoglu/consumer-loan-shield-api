<?php

namespace App\Domain\Cars\Domain\ValueObjects;

class Vehicle
{
    public function __construct(
        public readonly string $vin,
        public readonly string $make,
        public readonly string $model,
        public readonly ?int $year,
        public readonly string $trim,
        public readonly ?int $mileage,
        public readonly string $zipcode
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            vin: (string) ($data['vin'] ?? ''),
            make: (string) ($data['make'] ?? ''),
            model: (string) ($data['model'] ?? ''),
            year: isset($data['year']) ? (int) $data['year'] : null,
            trim: (string) ($data['trim'] ?? ''),
            mileage: isset($data['mileage']) ? (int) $data['mileage'] : null,
            zipcode: (string) ($data['zipcode'] ?? '')
        );
    }

    public function toArray(): array
    {
        return [
            'vin' => $this->vin,
            'make' => $this->make,
            'model' => $this->model,
            'year' => $this->year,
            'trim' => $this->trim,
            'mileage' => $this->mileage,
            'zipcode' => $this->zipcode,
        ];
    }
}