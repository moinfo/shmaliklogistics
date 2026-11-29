<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends push notifications via the FCM HTTP v1 API using a Google
 * service-account JWT for auth — no Firebase SDK dependency.
 */
class FcmService
{
    public function sendToToken(string $token, string $title, string $body, array $data = []): void
    {
        if (trim($token) === '') {
            return;
        }

        $projectId   = config('fcm.project_id');
        $accessToken = $this->accessToken();

        if (! $projectId || ! $accessToken) {
            Log::warning('FcmService: skipping push — FCM is not configured (missing project id or credentials).');
            return;
        }

        try {
            $response = Http::withToken($accessToken)
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => [
                        'token'        => $token,
                        'notification' => ['title' => $title, 'body' => $body],
                        'data'         => array_map('strval', $data),
                        'android'      => ['priority' => 'high'],
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('FcmService: push send failed.', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('FcmService: push send threw an exception.', ['message' => $e->getMessage()]);
        }
    }

    /**
     * OAuth2 access token for the FCM API, exchanged from the service-account
     * JWT and cached just under its 1h expiry.
     */
    private function accessToken(): ?string
    {
        return Cache::remember('fcm_access_token', 3300, function () {
            $path = config('fcm.credentials_path');

            if (! $path || ! is_file($path)) {
                return null;
            }

            try {
                $credentials = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

                return $this->exchangeForAccessToken($credentials);
            } catch (Throwable $e) {
                Log::warning('FcmService: could not read/exchange service-account credentials.', ['message' => $e->getMessage()]);
                return null;
            }
        });
    }

    private function exchangeForAccessToken(array $credentials): ?string
    {
        $privateKey = openssl_pkey_get_private($credentials['private_key'] ?? '');
        if (! $privateKey || empty($credentials['client_email'])) {
            return null;
        }

        $now = time();
        $jwt = $this->buildSignedJwt($credentials['client_email'], $privateKey, $now);

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ]);

        return $response->successful() ? $response->json('access_token') : null;
    }

    private function buildSignedJwt(string $clientEmail, \OpenSSLAsymmetricKey $privateKey, int $now): string
    {
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode(json_encode([
            'iss'   => $clientEmail,
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $now,
            'exp'   => $now + 3600,
        ]));

        $signatureInput = "{$header}.{$claims}";
        openssl_sign($signatureInput, $signature, $privateKey, 'SHA256');

        return $signatureInput . '.' . $this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
