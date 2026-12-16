<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FibAuthService
{
    public function getToken(string $type): string
    {
        if (!in_array($type, ['payment', 'payout'], true)) {
            throw new RuntimeException('Invalid FIB service type.');
        }

        $clientId = config("services.fib.{$type}.client_id");
        $clientSecret = config("services.fib.{$type}.client_secret");

        if (!$clientId || !$clientSecret) {
            throw new RuntimeException('FIB credentials are not configured.');
        }

        $cacheKey = "fib_{$type}_access_token";

        $cachedToken = Cache::get($cacheKey);

        if ($cachedToken) {
            return $cachedToken;
        }

        $url = rtrim(config('services.fib.auth_base_url'), '/')
            . '/auth/realms/fib-online-shop/protocol/openid-connect/token';

        $response = Http::asForm()
            ->timeout(15)
            ->post($url, [
                'grant_type' => 'client_credentials',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException(
                'Unable to authenticate with FIB.'
            );
        }

        $token = $response->json('access_token');
        $expiresIn = (int) $response->json('expires_in', 60);

        if (!is_string($token) || $token === '') {
            throw new RuntimeException(
                'FIB authentication response is invalid.'
            );
        }

        // Keep a safety margin before the token expires.
        $cacheSeconds = $expiresIn - 10;

        if ($cacheSeconds > 0) {
            Cache::put($cacheKey, $token, $cacheSeconds);
        }

        return $token;
    }
}
