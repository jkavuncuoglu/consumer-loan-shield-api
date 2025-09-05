<?php

namespace App\Domain\Cars\Domain\ValueObjects;

class DepreciationProjection
{
    public function __construct(
        public readonly string $model,
        public readonly array $history,
        public readonly array $future,
        public readonly string $notes
    ) {
    }

    public static function create(
        string $model,
        array $history,
        array $future,
        string $notes = 'This is an estimate; real-time market values may vary by condition, region, and trim.'
    ): self {
        return new self($model, $history, $future, $notes);
    }

    public function toArray(): array
    {
        return [
            'model' => $this->model,
            'history' => $this->history,
            'future' => $this->future,
            'notes' => $this->notes,
        ];
    }
}