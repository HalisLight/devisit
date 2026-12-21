<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * IP -> country, offline. Built from the free "IP to Country Lite" database by DB-IP
 * (https://db-ip.com, CC BY 4.0) into two sorted binary files with fixed-size records:
 *   v4: 4-byte start address + 2-byte country (6 bytes)
 *   v6: 16-byte start address + 2-byte country (18 bytes)
 * Lookup is a binary search with fseek, so nothing is loaded into memory.
 */
final class Geo
{
    private static function dir(): string
    {
        $d = Env::storageDir() . '/geo';
        if (!is_dir($d)) {
            @mkdir($d, 0775, true);
        }
        return $d;
    }

    public static function country(string $ip): ?string
    {
        $bin = @inet_pton($ip);
        if ($bin === false) {
            return null;
        }
        // IPv4-mapped IPv6 (::ffff:a.b.c.d) -> IPv4
        if (strlen($bin) === 16 && str_starts_with($bin, str_repeat("\0", 10) . "\xff\xff")) {
            $bin = substr($bin, 12);
        }
        $file = self::dir() . (strlen($bin) === 4 ? '/v4.bin' : '/v6.bin');
        $size = strlen($bin) + 2;
        $fh = @fopen($file, 'rb');
        if (!$fh) {
            return null;
        }
        $n = intdiv((int) filesize($file), $size);
        $lo = 0;
        $hi = $n - 1;
        $found = null;
        while ($lo <= $hi) {
            $mid = intdiv($lo + $hi, 2);
            fseek($fh, $mid * $size);
            $rec = fread($fh, $size);
            if (strcmp(substr($rec, 0, strlen($bin)), $bin) <= 0) {
                $found = substr($rec, -2);
                $lo = $mid + 1;
            } else {
                $hi = $mid - 1;
            }
        }
        fclose($fh);
        return ($found && $found !== 'ZZ') ? $found : null;
    }

    /** Download this month's DB-IP lite CSV and rebuild the lookup files (CLI, monthly). */
    public static function update(): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'dbip');
        $url = null;
        foreach ([0, 1] as $back) {
            $month = gmdate('Y-m', strtotime("first day of -{$back} month"));
            $try = "https://download.db-ip.com/free/dbip-country-lite-{$month}.csv.gz";
            $ch = curl_init($try);
            $fh = fopen($tmp, 'wb');
            curl_setopt_array($ch, [CURLOPT_FILE => $fh, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 300]);
            curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            fclose($fh);
            if ($code === 200 && filesize($tmp) > 1000000) {
                $url = $try;
                break;
            }
        }
        if (!$url) {
            @unlink($tmp);
            throw new \RuntimeException('DB-IP download failed');
        }
        $v4 = [];
        $v6 = [];
        $gz = gzopen($tmp, 'rb');
        while (($row = fgetcsv($gz, 0, ',', '"', '\\')) !== false) {
            if (count($row) < 3) {
                continue;
            }
            $start = @inet_pton($row[0]);
            if ($start === false) {
                continue;
            }
            $cc = strtoupper(substr($row[2], 0, 2));
            if (strlen($start) === 4) {
                $v4[] = $start . $cc;
            } else {
                $v6[] = $start . $cc;
            }
        }
        gzclose($gz);
        @unlink($tmp);
        sort($v4, SORT_STRING);
        sort($v6, SORT_STRING);
        file_put_contents(self::dir() . '/v4.bin.tmp', implode('', $v4));
        file_put_contents(self::dir() . '/v6.bin.tmp', implode('', $v6));
        rename(self::dir() . '/v4.bin.tmp', self::dir() . '/v4.bin');
        rename(self::dir() . '/v6.bin.tmp', self::dir() . '/v6.bin');
        Db::meta('geo_updated', gmdate('Y-m-d'));
        return basename($url) . ': ' . count($v4) . ' IPv4 and ' . count($v6) . ' IPv6 ranges';
    }

    public static function name(string $cc): string
    {
        if (class_exists(\Locale::class)) {
            $n = \Locale::getDisplayRegion('-' . $cc, 'de');
            if ($n && $n !== $cc) {
                return $n;
            }
        }
        return $cc;
    }

    public static function flag(string $cc): string
    {
        if (!preg_match('/^[A-Z]{2}$/', $cc)) {
            return '';
        }
        return mb_chr(0x1F1E6 + ord($cc[0]) - 65) . mb_chr(0x1F1E6 + ord($cc[1]) - 65);
    }
}
