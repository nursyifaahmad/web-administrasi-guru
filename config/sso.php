<?php

$parseCsv = static function (?string $raw): array {
    if ($raw === null || trim($raw) === '') {
        return [];
    }

    return array_values(array_filter(array_map(
        static fn (string $item): string => trim($item),
        explode(',', $raw)
    ), static fn (string $item): bool => $item !== ''));
};

$clientId = trim((string) env('SSO_CLIENT_ID', 'web_utama')) ?: 'web_utama';

return [
    'enabled' => (bool) env('SSO_IDP_ENABLED', false),
    'code_ttl_seconds' => max(15, (int) env('SSO_CODE_TTL', 60)),
    'signature_ttl_seconds' => max(15, (int) env('SSO_SIGNATURE_TTL', 60)),
    'single_logout' => (bool) env('SSO_SINGLE_LOGOUT', true),
    'main_site_url' => rtrim(trim((string) env('SSO_MAIN_SITE_URL', '')), '/'),

    'clients' => [
        $clientId => [
            'secret' => (string) env('SSO_SHARED_SECRET', ''),
            'allowed_redirect_uris' => $parseCsv(env('SSO_ALLOWED_REDIRECT_URIS', '')),
            'logout_uri' => trim((string) env('SSO_CLIENT_LOGOUT_URI', '')),
            'allowed_post_logout_uris' => $parseCsv(env('SSO_ALLOWED_POST_LOGOUT_URIS', '')),
        ],
    ],
];
