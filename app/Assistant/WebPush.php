<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * Minimal Web Push (VAPID, RFC 8292) without a payload: the push only wakes the Studio's service
 * worker, which then fetches the current notice from /studio/api/notice. No payload means no
 * message encryption is needed, and nothing readable passes through the browser vendor's servers.
 *
 * The VAPID key pair is created once and kept in ax_meta.
 */
final class WebPush
{
    /** Public key (uncompressed P-256 point, base64url) for PushManager.subscribe(). */
    public static function publicKey(): string
    {
        return self::b64(self::rawPublic(self::privateKey()));
    }

    /** Send an empty push; returns the HTTP status (0 = network error). */
    public static function send(string $endpoint): int
    {
        $parts = parse_url($endpoint);
        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            return 0;
        }
        $key = self::privateKey();
        $header = self::b64((string) json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::b64((string) json_encode(['aud' => 'https://' . $parts['host'], 'exp' => time() + 12 * 3600, 'sub' => Env::siteUrl()], JSON_UNESCAPED_SLASHES));
        $der = '';
        openssl_sign("{$header}.{$claims}", $der, $key, OPENSSL_ALGO_SHA256);
        $jwt = "{$header}.{$claims}." . self::b64(self::derToRaw($der));

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'TTL: 86400',
                'Urgency: normal',
                'Content-Length: 0',
                'Authorization: vapid t=' . $jwt . ', k=' . self::b64(self::rawPublic($key)),
            ],
        ]);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return $code;
    }

    private static function privateKey(): \OpenSSLAsymmetricKey
    {
        $pem = Db::meta('vapid_private_pem');
        if ($pem === null) {
            $opts = ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'];
            $key = openssl_pkey_new($opts + (getenv('OPENSSL_CONF') ? [] : self::confFallback()));
            if ($key === false) {
                throw new \RuntimeException('Could not create the push key: ' . openssl_error_string());
            }
            openssl_pkey_export($key, $pem, null, getenv('OPENSSL_CONF') ? [] : self::confFallback());
            Db::meta('vapid_private_pem', $pem);
        }
        $key = openssl_pkey_get_private($pem);
        if ($key === false) {
            throw new \RuntimeException('Push key unreadable');
        }
        return $key;
    }

    /** Windows PHP builds without OPENSSL_CONF need an explicit (even empty) config file. */
    private static function confFallback(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [];
        }
        $cnf = Env::storageDir() . '/openssl.cnf';
        if (!is_file($cnf)) {
            file_put_contents($cnf, "[req]\ndistinguished_name=dn\n[dn]\n");
        }
        return ['config' => $cnf];
    }

    private static function rawPublic(\OpenSSLAsymmetricKey $key): string
    {
        $d = openssl_pkey_get_details($key);
        return "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
    }

    /** ECDSA signature: DER SEQUENCE(r, s) -> 64 raw bytes, as JWS ES256 wants. */
    private static function derToRaw(string $der): string
    {
        $pos = 2;
        if ((ord($der[1]) & 0x80) !== 0) {
            $pos += ord($der[1]) & 0x7f;
        }
        $out = '';
        for ($i = 0; $i < 2; $i++) {
            $len = ord($der[$pos + 1]);
            $int = substr($der, $pos + 2, $len);
            $out .= str_pad(ltrim($int, "\0"), 32, "\0", STR_PAD_LEFT);
            $pos += 2 + $len;
        }
        return $out;
    }

    private static function b64(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }
}
