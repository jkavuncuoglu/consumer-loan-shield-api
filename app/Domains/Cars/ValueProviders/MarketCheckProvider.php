<?php

namespace App\Domains\Cars\ValueProviders;

use App\Domains\Cars\ValueProviders\Contracts\CarValueProvider;
use Illuminate\Support\Facades\Http;

/**
 * MarketCheck API provider for vehicle market value.
 * Docs: https://marketcheck.com/developers (exact endpoints may vary by plan)
 */
readonly class MarketCheckProvider implements CarValueProvider
{
    public function __construct(
        private ?string $apiKey = null,
        private ?string $apiSecret = null,
        private ?string $baseUrl = null,
    ) {
    }

    public function fetch(array $query): ?array
    {
        $key = $this->apiKey ?? config('services.marketcheck.key') ?? env('MARKETCHECK_API_KEY');
        $secret = $this->apiSecret ?? config('services.marketcheck.secret') ?? env('MARKETCHECK_API_SECRET');
        $baseUrl = $this->baseUrl ?? config('services.marketcheck.base_url', 'https://marketcheck-prod.apigee.net/v2');

        if (!$key) {
            return null;
        }

        try {
            // Attempt valuation using VIN if available; otherwise by year/make/model/trim/mileage
            $endpoint = $query['vin'] ? '/valuation/car/price' : '/search/price/estimate';
            $params = [];
            if (!empty($query['vin'])) {
                $params['vin'] = $query['vin'];
            } else {
                if (!empty($query['year'])) {
                    $params['year'] = (int) $query['year'];
                }
                if (!empty($query['make'])) {
                    $params['make'] = (string) $query['make'];
                }
                if (!empty($query['model'])) {
                    $params['model'] = (string) $query['model'];
                }
                if (!empty($query['trim'])) {
                    $params['trim'] = (string) $query['trim'];
                }
                if (!empty($query['mileage'])) {
                    $params['miles'] = (int) $query['mileage'];
                }
                if (!empty($query['zipcode'])) {
                    $params['zip'] = (string) $query['zipcode'];
                }
            }

            $response = Http::timeout(8)
                ->withHeaders([
                    'x-api-key' => $key,
                    // some plans use Authorization header or key query param; we include secret if available
                    'Authorization' => $secret ? ('Bearer ' . $secret) : null,
                ])
                ->acceptJson()
                ->get(rtrim($baseUrl, '/') . $endpoint, array_filter($params, fn ($v) => $v !== null && $v !== ''));

            if (!$response->ok()) {
                return null;
            }

            $data = $response->json();
            if (!is_array($data)) {
                return null;
            }

            // Heuristic mapping: try common fields that MarketCheck returns for price/value
            $value = $data['price']
                ?? $data['avg_price']
                ?? $data['mean_price']
                ?? ($data['valuation']['price'] ?? null)
                ?? ($data['stats']['price']['mean'] ?? null);

            if ($value === null) {
                return null;
            }

            return [
                'provider' => 'marketcheck',
                'value' => (float) $value,
                'currency' => 'USD',
                'timestamp' => now()->toIso8601String(),
                'raw' => $data,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }
}
