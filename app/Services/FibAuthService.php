<?php

namespace App\Services;

use App\Exceptions\FibAuthenticationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FibAuthService
{
    public function getToken(string $type): string
    {
        if (!in_array($type, ['payment', 'payout'], true)) {
            throw new FibAuthenticationException(
                'Invalid FIB service type.'
            );
        }

        $clientId = config("services.fib.{$type}.client_id");
        $clientSecret = config("services.fib.{$type}.client_secret");

        if (!$clientId || !$clientSecret) {
            throw new FibAuthenticationException(
                'FIB credentials are not configured.'
            );
        }

        $baseUrl = rtrim(
            (string) config('services.fib.auth_base_url'),
            '/'
        );

        if ($baseUrl === '') {
            throw new FibAuthenticationException(
                'FIB authentication URL is missing.'
            );
        }

        // Different environments and clients must
        // never accidentally share cached tokens.
        $cacheKey = 'fib_token_' . $type . '_'
            . hash('sha256', $baseUrl . '|' . $clientId);

        $cachedToken = Cache::get($cacheKey);

        if (is_string($cachedToken) && $cachedToken !== '') {
            return $cachedToken;
        }

        $url = $baseUrl
            . '/auth/realms/fib-online-shop/protocol/openid-connect/token';

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(15)
                ->post($url, [
                    'grant_type' => 'client_credentials',
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                ]);
        } catch (ConnectionException $e) {
            throw new FibAuthenticationException(
                'Cannot reach the FIB authentication server.',
                0,
                $e
            );
        }

        if (!$response->successful()) {
            throw new FibAuthenticationException(
                'FIB authentication rejected the request (HTTP '
                . $response->status() . ').'
            );
        }

        $token = $response->json('access_token');
        $expiresIn = (int) $response->json('expires_in', 60);

        if (!is_string($token) || $token === '') {
            throw new FibAuthenticationException(
                'Invalid authentication response from FIB.'
            );
        }

        // Cache for slightly less than the token lifetime.
        $cacheSeconds = max(0, $expiresIn - 10);

        if ($cacheSeconds > 0) {
            Cache::put($cacheKey, $token, $cacheSeconds);
        }

        return $token;
    }
}
