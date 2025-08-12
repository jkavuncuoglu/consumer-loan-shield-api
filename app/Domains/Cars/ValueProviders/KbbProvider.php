<?php

namespace App\Domains\Cars\ValueProviders;

use App\Domains\Cars\ValueProviders\Contracts\CarValueProvider;
use Illuminate\Support\Facades\Http;

readonly class KbbProvider implements CarValueProvider
{
    public function __construct(private ?string $apiKey = null)
    {
    }

    public function fetch(array $query): ?array
    {
        $key = $this->apiKey ?? config('services.kbb.key');
        if (!$key) {
            return null;
        }

        try {
            // Placeholder endpoint — real KBB API requires partner integration.
            // Implementor: replace URL and mapping when keys and docs are available.
            $response = Http::timeout(6)->withHeaders([
                'Authorization' => 'Bearer ' . $key,
            ])->get('https://api.kbb.com/v1/values/placeholder', [
                'vin' => $query['vin'] ?? null,
                'make' => $query['make'] ?? null,
                'model' => $query['model'] ?? null,
                'year' => $query['year'] ?? null,
                'trim' => $query['trim'] ?? null,
                'mileage' => $query['mileage'] ?? null,
                'zipcode' => $query['zipcode'] ?? null,
            ]);

            if (!$response->ok()) {
                return null;
            }

            $data = $response->json();
            if (!is_array($data)) {
                return null;
            }

            $value = $data['value'] ?? null; // map to real field
            if ($value === null) {
                return null;
            }

            return [
                'provider' => 'kbb',
                'value' => (float) $value,
                'currency' => $data['currency'] ?? 'USD',
                'timestamp' => now()->toIso8601String(),
                'raw' => $data,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }
}
