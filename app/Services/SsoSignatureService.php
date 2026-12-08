<?php

namespace App\Services;

class SsoSignatureService
{
    public function sign(string $payload, int $timestamp, string $secret): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
    }

    public function verify(
        string $payload,
        int|string|null $timestamp,
        ?string $signature,
        string $secret,
        int $ttlSeconds = 60
    ): bool {
        if ($secret === '' || $signature === null || $signature === '') {
            return false;
        }

        if ($timestamp === null || ! is_numeric($timestamp)) {
            return false;
        }

        $ts = (int) $timestamp;
        if (abs(time() - $ts) > max(1, $ttlSeconds)) {
            return false;
        }

        $expected = $this->sign($payload, $ts, $secret);

        return hash_equals($expected, $signature);
    }

    public function logoutPayload(string $clientId, string $postLogoutRedirectUri): string
    {
        return 'logout|'.$clientId.'|'.$postLogoutRedirectUri;
    }

    public function buildSignedLogoutUrl(
        string $targetLogoutUri,
        string $clientId,
        string $postLogoutRedirectUri,
        string $secret,
        ?int $timestamp = null
    ): string {
        $ts = $timestamp ?? time();
        $sig = $this->sign($this->logoutPayload($clientId, $postLogoutRedirectUri), $ts, $secret);

        $separator = str_contains($targetLogoutUri, '?') ? '&' : '?';

        return $targetLogoutUri.$separator.http_build_query([
            'client_id' => $clientId,
            'post_logout_redirect_uri' => $postLogoutRedirectUri,
            'ts' => $ts,
            'sig' => $sig,
        ]);
    }

    public function verifySignedLogout(
        string $clientId,
        string $postLogoutRedirectUri,
        int|string|null $timestamp,
        ?string $signature,
        string $secret,
        int $ttlSeconds = 60
    ): bool {
        return $this->verify(
            $this->logoutPayload($clientId, $postLogoutRedirectUri),
            $timestamp,
            $signature,
            $secret,
            $ttlSeconds
        );
    }
}
