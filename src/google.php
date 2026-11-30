<?php
/**
 * Google APIs with a service account (no Composer): signed JWT -> access token -> REST calls.
 * Used for Google Analytics 4 (Data API) and Search Console reports shown in the admin,
 * and for submitting the sitemap. Answers are cached in the `cache` table.
 */
declare(strict_types=1);

/** Integration settings (admin -> Integratsiyalar). The service account key is stored here, never shown back. */
function integrations(): array
{
    return array_merge([
        'ga4_measurement_id' => '', 'ga4_property_id' => '', 'gsc_site' => '', 'gsc_verification' => '',
        'bing_verification' => '', 'yandex_verification' => '', 'service_account' => '',
    ], page_data('integrations'));
}

function service_account(): ?array
{
    $sa = json_decode((string)integrations()['service_account'], true);
    return is_array($sa) && !empty($sa['client_email']) && !empty($sa['private_key']) ? $sa : null;
}

function b64url(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

/** HTTP request with curl (or streams as a fallback). Returns [status, decoded body or raw string]. */
function http_json(string $method, string $url, ?array $json = null, array $headers = [], ?string $form = null): array
{
    $body = $json !== null ? json_encode($json) : $form;
    if ($json !== null) $headers[] = 'Content-Type: application/json';
    if ($form !== null) $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => $headers, CURLOPT_POSTFIELDS => $body,
        ]);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) return [0, 'Tarmoq xatosi: ' . $err];
    } else {
        $ctx = stream_context_create(['http' => ['method' => $method, 'header' => implode("\r\n", $headers), 'content' => $body ?? '', 'timeout' => 20, 'ignore_errors' => true]]);
        $raw = @file_get_contents($url, false, $ctx);
        $status = isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m) ? (int)$m[1] : 0;
        if ($raw === false) return [0, 'Tarmoq xatosi'];
    }
    $decoded = json_decode((string)$raw, true);
    return [$status, $decoded ?? $raw];
}

/** OAuth access token for the given scope (cached for 50 minutes) */
function google_token(string $scope): array
{
    $sa = service_account();
    if (!$sa) return [null, 'Service account kaliti kiritilmagan.'];
    $key = 'gtoken_' . md5($sa['client_email'] . $scope);
    if ($cached = cache_get($key)) return [$cached, null];
    $now = time();
    $header = b64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $claims = b64url(json_encode([
        'iss' => $sa['client_email'], 'scope' => $scope, 'aud' => $sa['token_uri'] ?? 'https://oauth2.googleapis.com/token',
        'iat' => $now, 'exp' => $now + 3600,
    ]));
    $pkey = openssl_pkey_get_private($sa['private_key']);
    if (!$pkey || !openssl_sign($header . '.' . $claims, $sig, $pkey, OPENSSL_ALGO_SHA256)) return [null, 'Kalitni o\'qib bo\'lmadi (private_key buzilgan).'];
    $jwt = $header . '.' . $claims . '.' . b64url($sig);
    [$status, $res] = http_json('POST', $sa['token_uri'] ?? 'https://oauth2.googleapis.com/token', null, [],
        http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt]));
    if ($status !== 200 || empty($res['access_token'])) {
        return [null, 'Google token bermadi: ' . (is_array($res) ? ($res['error_description'] ?? $res['error'] ?? 'noma\'lum xato') : (string)$res)];
    }
    cache_set($key, $res['access_token'], 3000);
    return [$res['access_token'], null];
}

function google_error(mixed $res, int $status): string
{
    $msg = is_array($res) ? ($res['error']['message'] ?? json_encode($res)) : (string)$res;
    if ($status === 403) $msg .= ' (Service account email\'iga ruxsat berilganini tekshiring.)';
    return 'Google xatosi (' . $status . '): ' . mb_substr($msg, 0, 300);
}

/** GA4 Data API runReport. Returns [rows, error]. */
function ga4_report(array $request, bool $fresh = false): array
{
    $property = preg_replace('/\D/', '', integrations()['ga4_property_id']);
    if ($property === '') return [null, 'GA4 Property ID kiritilmagan.'];
    $key = 'ga4_' . md5($property . json_encode($request));
    if (!$fresh && ($c = cache_get($key)) !== null) return [$c, null];
    [$token, $err] = google_token('https://www.googleapis.com/auth/analytics.readonly');
    if (!$token) return [null, $err];
    [$status, $res] = http_json('POST', "https://analyticsdata.googleapis.com/v1beta/properties/$property:runReport", $request, ['Authorization: Bearer ' . $token]);
    if ($status !== 200) return [null, google_error($res, $status)];
    $rows = [];
    foreach ($res['rows'] ?? [] as $r) {
        $rows[] = [
            'd' => array_map(fn($v) => $v['value'] ?? '', $r['dimensionValues'] ?? []),
            'm' => array_map(fn($v) => (float)($v['value'] ?? 0), $r['metricValues'] ?? []),
        ];
    }
    cache_set($key, $rows, 3 * 3600);
    return [$rows, null];
}

/** Search Console searchAnalytics.query. Returns [rows, error]. */
function gsc_report(array $request, bool $fresh = false): array
{
    $site = trim(integrations()['gsc_site']);
    if ($site === '') return [null, 'Search Console sayt manzili kiritilmagan.'];
    $key = 'gsc_' . md5($site . json_encode($request));
    if (!$fresh && ($c = cache_get($key)) !== null) return [$c, null];
    [$token, $err] = google_token('https://www.googleapis.com/auth/webmasters');
    if (!$token) return [null, $err];
    [$status, $res] = http_json('POST', 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode($site) . '/searchAnalytics/query', $request, ['Authorization: Bearer ' . $token]);
    if ($status !== 200) return [null, google_error($res, $status)];
    $rows = array_map(fn($r) => ['keys' => $r['keys'] ?? [], 'clicks' => (int)$r['clicks'], 'impressions' => (int)$r['impressions'], 'ctr' => (float)$r['ctr'], 'position' => (float)$r['position']], $res['rows'] ?? []);
    cache_set($key, $rows, 6 * 3600);
    return [$rows, null];
}

/** Submits /sitemap.xml to Search Console */
function gsc_submit_sitemap(): ?string
{
    $site = trim(integrations()['gsc_site']);
    if ($site === '') return 'Search Console sayt manzili kiritilmagan.';
    [$token, $err] = google_token('https://www.googleapis.com/auth/webmasters');
    if (!$token) return $err;
    $feed = site_url('/sitemap.xml');
    [$status, $res] = http_json('PUT', 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode($site) . '/sitemaps/' . rawurlencode($feed), null, ['Authorization: Bearer ' . $token, 'Content-Length: 0']);
    return $status >= 200 && $status < 300 ? null : google_error($res, $status);
}
