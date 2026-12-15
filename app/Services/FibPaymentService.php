<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class FibPaymentService
{
    public function __construct(
        private FibAuthService $auth
    ) {}

    public function createPayment(
        int $amount,
        string $description
    ): array {
        if ($amount <= 0) {
            throw new RuntimeException('Invalid payment amount.');
        }

        $token = $this->auth->getToken('payment');

        $url = rtrim(config('services.fib.base_url'), '/')
            . '/protected/v1/payments';

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(20)
            ->post($url, [
                'monetaryValue' => [
                    'amount' => (string) $amount,
                    'currency' => 'IQD',
                ],
                'description' => mb_substr($description, 0, 50),
                'category' => 'ECOMMERCE',
            ]);

        if (!$response->successful()) {
            throw new RuntimeException(
                'FIB payment creation failed.'
            );
        }

        $data = $response->json();

        if (
            !is_array($data) ||
            empty($data['paymentId']) ||
            empty($data['qrCode']) ||
            empty($data['readableCode'])
        ) {
            throw new RuntimeException(
                'Unexpected FIB payment response.'
            );
        }

        return $data;
    }

    public function getPaymentStatus(string $paymentId): array
    {
        $token = $this->auth->getToken('payment');

        $url = rtrim(config('services.fib.base_url'), '/')
            . '/protected/v1/payments/'
            . rawurlencode($paymentId)
            . '/status';

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(15)
            ->get($url);

        if (!$response->successful()) {
            throw new RuntimeException(
                'Unable to retrieve FIB payment status.'
            );
        }

        $data = $response->json();

        if (
            !is_array($data) ||
            !isset($data['paymentId'], $data['status'])
        ) {
            throw new RuntimeException(
                'Unexpected FIB status response.'
            );
        }

        return $data;
    }
}
