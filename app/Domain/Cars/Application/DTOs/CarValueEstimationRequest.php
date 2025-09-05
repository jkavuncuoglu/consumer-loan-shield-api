<?php

namespace App\Domain\Cars\Application\DTOs;

class CarValueEstimationRequest
{
    public function __construct(
        public readonly ?string $vin = null,
        public readonly ?string $make = null,
        public readonly ?string $model = null,
        public readonly ?int $year = null,
        public readonly ?string $trim = null,
        public readonly ?int $mileage = null,
        public readonly ?string $zipcode = null,
        public readonly ?float $msrp = null,
        public readonly ?float $purchasePrice = null,
        public readonly ?string $purchaseDate = null,
        public readonly int $projectionMonths = 60
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            vin: $data['vin'] ?? null,
            make: $data['make'] ?? null,
            model: $data['model'] ?? null,
            year: isset($data['year']) ? (int) $data['year'] : null,
            trim: $data['trim'] ?? null,
            mileage: isset($data['mileage']) ? (int) $data['mileage'] : null,
            zipcode: $data['zipcode'] ?? null,
            msrp: isset($data['msrp']) ? (float) $data['msrp'] : null,
            purchasePrice: isset($data['purchase_price']) ? (float) $data['purchase_price'] : null,
            purchaseDate: $data['purchase_date'] ?? null,
            projectionMonths: (int) ($data['projection_months'] ?? 60)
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
            'msrp' => $this->msrp,
            'purchase_price' => $this->purchasePrice,
            'purchase_date' => $this->purchaseDate,
            'projection_months' => $this->projectionMonths,
        ];
    }
}