<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * Google Search Console API (read-only) with a service account: the search terms people used.
 * Secrets: GSC_SERVICE_ACCOUNT = path to the service-account JSON key (outside the web root),
 *          GSC_SITE = "sc-domain:devisit.de" or "https://devisit.de/".
 * The service account's e-mail must be added as a user of the property in Search Console.
 */
final class Gsc
{
    public static function configured(): bool
    {
        $f = Env::secret('GSC_SERVICE_ACCOUNT');
        return $f !== '' && is_file($f) && Env::secret('GSC_SITE') !== '';
    }

    private static function accessToken(): string
    {
        $key = json_decode((string) file_get_contents(Env::secret('GSC_SERVICE_ACCOUNT')), true);
        if (!is_array($key) || empty($key['private_key']) || empty($key['client_email'])) {
            throw new \RuntimeException('Service account key is not valid.');
        }
        $b64 = static fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $now = time();
        $head = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = $b64(json_encode([
            'iss' => $key['client_email'], 'scope' => 'https://www.googleapis.com/auth/webmasters.readonly',
            'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600,
        ]));
        openssl_sign("{$head}.{$claim}", $sig, $key['private_key'], 'sha256WithRSAEncryption');
        $res = self::http('https://oauth2.googleapis.com/token', http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => "{$head}.{$claim}." . $b64($sig),
        ]), ['Content-Type: application/x-www-form-urlencoded']);
        if (empty($res['access_token'])) {
            throw new \RuntimeException('Search Console login failed: ' . ($res['error_description'] ?? $res['error'] ?? 'unknown'));
        }
        return $res['access_token'];
    }

    /**
     * Rows for a date range. $dimensions e.g. ['query'] or ['page'].
     * @return array<int, array{keys: string[], clicks: float, impressions: float, ctr: float, position: float}>
     */
    public static function query(string $from, string $to, array $dimensions, int $limit = 25): array
    {
        $site = rawurlencode(Env::secret('GSC_SITE'));
        $res = self::http("https://www.googleapis.com/webmasters/v3/sites/{$site}/searchAnalytics/query", json_encode([
            'startDate' => $from, 'endDate' => $to, 'dimensions' => $dimensions, 'rowLimit' => $limit,
        ]), ['Content-Type: application/json', 'Authorization: Bearer ' . self::accessToken()]);
        if (isset($res['error'])) {
            throw new \RuntimeException('Search Console: ' . ($res['error']['message'] ?? 'error'));
        }
        return $res['rows'] ?? [];
    }

    private static function http(string $url, string $body, array $headers): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60]);
        $raw = curl_exec($ch);
        curl_close($ch);
        return is_string($raw) ? (json_decode($raw, true) ?: []) : [];
    }
}
