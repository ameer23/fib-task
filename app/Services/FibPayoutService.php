<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Illuminate\Support\Facades\Log;


class FibPayoutService
{
    public function __construct(
        private FibAuthService $auth
    ) {}

    private function endpoint(string $path): string
    {
        return rtrim(
                (string) config('services.fib.base_url'),
                '/'
            ) . $path;
    }

    public function create(
        int $amount,
        string $iban,
        string $description
    ): array {
        $token = $this->auth->getToken('payout');

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(20)
            ->post($this->endpoint('/protected/v1/payouts'), [
                'amount' => [
                    'amount' => $amount,
                    'currency' => 'IQD',
                ],
                'targetAccountIban' => $iban,
                'description' => $description,
            ]);


        if (!$response->successful()) {
            Log::warning('FIB payout creation rejected', [
                'http_status' => $response->status(),
                'error' => $response->json('error'),
                'error_description' => $response->json('error_description'),
            ]);

            throw new RuntimeException(
                'FIB payout creation failed with HTTP '
                . $response->status()
            );
        }


        $data = $response->json();

        if (!is_array($data) ||
            empty($data['payoutId']) ||
            !is_string($data['payoutId'])) {
            throw new RuntimeException(
                'FIB did not return a usable payout identifier.'
            );
        }

        return $data;
    }


    public function authorize(string $payoutId): void
    {
        $token = $this->auth->getToken('payout');

        $url = $this->endpoint(
            '/protected/v1/payouts/'
            . rawurlencode($payoutId)
            . '/authorize'
        );

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(20)
            ->post($url);

        if (!$response->successful()) {
            $data = $response->json();

            Log::warning('FIB payout authorization rejected', [
                'http_status' => $response->status(),
                'fib_error_code' => data_get(
                    $data,
                    'errors.0.code'
                ),
                'trace_id' => data_get($data, 'traceId'),
            ]);

            // Throws Laravel's RequestException,
            // preserving the HTTP response status.
            $response->throw();
        }
    }


    public function details(string $payoutId): array
    {
        $token = $this->auth->getToken('payout');

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(15)
            ->get(
                $this->endpoint(
                    '/protected/v1/payouts/'
                    . rawurlencode($payoutId)
                )
            );

        if (!$response->successful()) {
            throw new RuntimeException(
                'Unable to retrieve FIB payout details.'
            );
        }

        $data = $response->json();

        if (!is_array($data) ||
            !isset($data['payoutId'], $data['status'])) {
            throw new RuntimeException(
                'Invalid FIB payout details response.'
            );
        }

        return $data;
    }
}
