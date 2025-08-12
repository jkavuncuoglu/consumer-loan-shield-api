<?php

namespace App\Domains\Cars\ValueProviders;

use App\Domains\Cars\ValueProviders\Contracts\CarValueProvider;
use Illuminate\Support\Facades\Http;

readonly class NadaProvider implements CarValueProvider
{
    public function __construct(private ?string $apiKey = null)
    {
    }

    public function fetch(array $query): ?array
    {
        $key = $this->apiKey ?? config('services.nada.key');
        if (!$key) {
            return null;
        }

        try {
            $response = Http::timeout(6)->withHeaders([
                'Authorization' => 'Bearer ' . $key,
            ])->get('https://api.nada.com/values/placeholder', [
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
            $value = $data['value'] ?? null;
            if ($value === null) {
                return null;
            }

            return [
                'provider' => 'nada',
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
