<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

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
            throw new RuntimeException('FIB payout creation failed.');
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

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(20)
            ->post(
                $this->endpoint(
                    '/protected/v1/payouts/'
                    . rawurlencode($payoutId)
                    . '/authorize'
                )
            );

        if (!$response->successful()) {
            throw new RuntimeException(
                'FIB payout authorization failed.'
            );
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
