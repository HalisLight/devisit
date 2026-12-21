<?php
declare(strict_types=1);

namespace App\Assistant;

use App\Core\Request;

/**
 * Cookieless page statistics for the weekly Telegram report.
 *
 * Privacy: no cookies, no IP addresses stored. A visitor is a 16-character hash of
 * (weekly random salt + IP + browser), the salt is deleted after the week, so visitors
 * cannot be recognised across weeks or traced back. Country comes from an offline lookup.
 */
final class Analytics
{
    private const BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|embedly|quora link|whatsapp|telegram|preview|monitor|uptime|curl|wget|python|httpclient|java\/|go-http|headless|lighthouse|pagespeed|semrush|ahrefs|mj12|dataforseo|petal|bytespider|gptbot|claude|perplexity|ccbot|scrapy|axios|node-fetch|okhttp|feed|rss/i';

    /** Called at the end of every request (shutdown). Counts only real HTML page views. */
    public static function track(): void
    {
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || http_response_code() !== 200) {
                return;
            }
            foreach (headers_list() as $h) {
                if (stripos($h, 'content-type:') === 0 && stripos($h, 'text/html') === false) {
                    return;
                }
            }
            $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
            if ($ua === '' || preg_match(self::BOTS, $ua) || !empty($_SESSION['_auth_user_id']) || !empty($_SERVER['HTTP_PURPOSE']) || ($_SERVER['HTTP_SEC_PURPOSE'] ?? '') === 'prefetch') {
                return;
            }
            $path = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
            if (preg_match('#^/(admin|assistant|studio)(/|$)|\.(xml|txt|json|php)$#', $path) || isset($_GET['preview'])) {
                return;
            }
            $path = $path === '' ? '/' : (rtrim($path, '/') ?: '/');
            $ip = Request::ip();
            $week = gmdate('o-\WW');
            $salt = Db::meta("salt_{$week}") ?? Db::meta("salt_{$week}", bin2hex(random_bytes(16)));
            $ref = parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST) ?: null;
            if ($ref && preg_match('/(^|\.)devisit\.de$/', $ref)) {
                $ref = null;
            }
            Db::insert('ax_pageviews', [
                'ts' => Db::now(),
                'path' => mb_substr($path, 0, 255),
                'locale' => 'de',
                'country' => Geo::country($ip),
                'referrer' => $ref ? mb_substr(preg_replace('/^www\./', '', $ref), 0, 120) : null,
                'visitor' => substr(hash('sha256', $salt . $ip . $ua), 0, 16),
                'mobile' => preg_match('/Mobile|Android|iPhone|iPad/i', $ua) ? 1 : 0,
            ]);
        } catch (\Throwable $e) {
            error_log('[assistant] analytics: ' . $e->getMessage());
        }
    }

    /** Drop salts of past weeks and page views older than 13 months. */
    public static function cleanup(): void
    {
        Db::run("DELETE FROM ax_meta WHERE k LIKE 'salt_%' AND k <> :k", ['k' => 'salt_' . gmdate('o-\WW')]);
        Db::run('DELETE FROM ax_pageviews WHERE ts < :t', ['t' => gmdate('Y-m-d H:i:s', strtotime('-13 months'))]);
    }

    private static function stats(string $from, string $to): array
    {
        $p = ['f' => $from, 't' => $to];
        return [
            'views' => (int) Db::value('SELECT COUNT(*) FROM ax_pageviews WHERE ts >= :f AND ts < :t', $p),
            'visitors' => (int) Db::value('SELECT COUNT(DISTINCT visitor) FROM ax_pageviews WHERE ts >= :f AND ts < :t', $p),
        ];
    }

    private static function delta(int $now, int $before): string
    {
        if ($before === 0) {
            return '';
        }
        $d = (int) round(($now - $before) / $before * 100);
        return ' (' . ($d >= 0 ? '+' : '') . $d . ' % vs. previous week)';
    }

    public static function pageLabel(string $path): string
    {
        if (preg_match('#^()/aktuelles/(.+)$#', $path, $m)) {
            $title = Db::value('SELECT title FROM posts WHERE slug = :s AND locale = :l', ['s' => $m[2], 'l' => $m[1] ? 'ar' : 'de']);
            if ($title) {
                return ($m[1] ? 'AR: ' : '') . mb_strimwidth((string) $title, 0, 60, '…');
            }
        }
        return $path;
    }

    /**
     * Weekly report text. Default: the last 7 full days (Mon-Sun when sent on Monday).
     * Order as requested: totals, top 10 pages, countries, search terms.
     */
    public static function report(?int $endTs = null): string
    {
        $end = $endTs ?? strtotime('today UTC');
        $from = gmdate('Y-m-d H:i:s', $end - 7 * 86400);
        $to = gmdate('Y-m-d H:i:s', $end);
        $prev = self::stats(gmdate('Y-m-d H:i:s', $end - 14 * 86400), $from);
        $cur = self::stats($from, $to);
        $p = ['f' => $from, 't' => $to];
        $rolling = $endTs !== null && $endTs % 86400 !== 0;
        $range = $rolling ? 'last 7 days until ' . gmdate('d M Y, H:i', $end) . ' UTC' : 'week ' . gmdate('d M', $end - 7 * 86400) . ' – ' . gmdate('d M Y', $end - 86400);

        // Month to date (calendar month of the report's last day), shown as one line above each section.
        $mStart = strtotime(gmdate('Y-m-01', $end - 1) . ' 00:00:00 UTC');
        $m = ['f' => gmdate('Y-m-d H:i:s', $mStart), 't' => $to];
        $mLabel = gmdate('F', $mStart) . ' so far';
        $month = self::stats($m['f'], $m['t']);

        $lines = ["DeVisIT website, {$range}", ''];
        $lines[] = "{$mLabel}: {$month['visitors']} visitors · {$month['views']} page views";
        $lines[] = 'Visitors: ' . $cur['visitors'] . self::delta($cur['visitors'], $prev['visitors']);
        $lines[] = 'Page views: ' . $cur['views'] . self::delta($cur['views'], $prev['views']);
        if ($cur['visitors'] > 0) {
            $mobile = (int) Db::value('SELECT COUNT(DISTINCT visitor) FROM ax_pageviews WHERE ts >= :f AND ts < :t AND mobile = 1', $p);
            $ar = (int) Db::value("SELECT COUNT(*) FROM ax_pageviews WHERE ts >= :f AND ts < :t AND locale = 'ar'", $p);
            $lines[] = 'Pages per visitor: ' . number_format($cur['views'] / $cur['visitors'], 1);
            $lines[] = 'On mobile: ' . round($mobile / $cur['visitors'] * 100) . ' %';
            $refs = Db::all('SELECT referrer, COUNT(DISTINCT visitor) n FROM ax_pageviews WHERE ts >= :f AND ts < :t AND referrer IS NOT NULL GROUP BY referrer ORDER BY n DESC LIMIT 5', $p);
            if ($refs) {
                $lines[] = 'Came from: ' . implode(', ', array_map(static fn ($r) => "{$r['referrer']} ({$r['n']})", $refs));
            }
        }

        $lines[] = '';
        $mPages = (int) Db::value('SELECT COUNT(DISTINCT path) FROM ax_pageviews WHERE ts >= :f AND ts < :t', $m);
        $lines[] = "{$mLabel}: {$mPages} different pages viewed, {$month['views']} views";
        $lines[] = 'Top 10 pages (visitors · views)';
        $pages = Db::all('SELECT path, COUNT(DISTINCT visitor) v, COUNT(*) n FROM ax_pageviews WHERE ts >= :f AND ts < :t GROUP BY path ORDER BY v DESC, n DESC LIMIT 10', $p);
        foreach ($pages as $i => $r) {
            $lines[] = ($i + 1) . '. ' . self::pageLabel($r['path']) . " · {$r['v']} · {$r['n']}";
        }
        if (!$pages) {
            $lines[] = '(no visits recorded yet)';
        }

        $lines[] = '';
        $mCountries = (int) Db::value('SELECT COUNT(DISTINCT country) FROM ax_pageviews WHERE ts >= :f AND ts < :t AND country IS NOT NULL', $m);
        $lines[] = "{$mLabel}: visitors from {$mCountries} countries";
        $lines[] = 'Countries (visitors)';
        $countries = Db::all('SELECT country, COUNT(DISTINCT visitor) v FROM ax_pageviews WHERE ts >= :f AND ts < :t GROUP BY country ORDER BY v DESC', $p);
        $shown = 0;
        $rest = 0;
        foreach ($countries as $r) {
            if ($shown >= 15 || !$r['country']) {
                $rest += (int) $r['v'];
                continue;
            }
            $lines[] = Geo::flag($r['country']) . ' ' . Geo::name($r['country']) . ": {$r['v']}";
            $shown++;
        }
        if ($rest > 0) {
            $lines[] = "Other / unknown: {$rest}";
        }
        if (!$countries) {
            $lines[] = '(none yet)';
        }

        $lines[] = '';
        $engineSql = "(referrer LIKE '%google.%' OR referrer LIKE '%bing.%' OR referrer LIKE '%duckduckgo.%' OR referrer LIKE '%yahoo.%' OR referrer LIKE '%ecosia.%' OR referrer LIKE '%yandex.%' OR referrer LIKE '%baidu.%' OR referrer LIKE '%perplexity.%' OR referrer LIKE '%chatgpt.%')";
        $mSearch = (int) Db::value("SELECT COUNT(DISTINCT visitor) FROM ax_pageviews WHERE ts >= :f AND ts < :t AND {$engineSql}", $m);
        $monthLine = "{$mLabel}: {$mSearch} visitors from search engines";
        if (Gsc::configured()) {
            try {
                $gEndM = min($end - 86400, strtotime('-3 days UTC'));
                if ($gEndM >= $mStart) {
                    $tot = Gsc::query(gmdate('Y-m-d', $mStart), gmdate('Y-m-d', $gEndM), [], 1)[0] ?? null;
                    if ($tot) {
                        $monthLine = "{$mLabel}: " . (int) $tot['clicks'] . ' clicks · ' . (int) $tot['impressions'] . ' impressions from Google';
                    }
                }
            } catch (\Throwable) {
                // keep the referrer-based line
            }
        }
        $lines[] = $monthLine;
        $lines[] = 'Search terms (clicks · impressions · position)';
        if (!Gsc::configured()) {
            // Without Search Console: Google does not pass search terms to websites, so show the search engines visitors came from.
            $engines = Db::all("SELECT referrer, COUNT(DISTINCT visitor) v FROM ax_pageviews WHERE ts >= :f AND ts < :t AND {$engineSql} GROUP BY referrer ORDER BY v DESC", $p);
            foreach ($engines as $r) {
                $lines[] = "From {$r['referrer']}: {$r['v']} visitors";
            }
            $lines[] = $engines ? '(Search engines do not pass the terms; they appear here once Search Console is connected.)' : '(No visitors from search engines this week. Terms appear once Search Console is connected.)';
        } else {
            // Search Console data lags about 2-3 days: use the latest complete 7 days.
            $gEnd = min($end - 86400, strtotime('-3 days UTC'));
            try {
                $rows = Gsc::query(gmdate('Y-m-d', $gEnd - 6 * 86400), gmdate('Y-m-d', $gEnd), ['query'], 15);
                foreach ($rows as $i => $r) {
                    $lines[] = ($i + 1) . '. ' . $r['keys'][0] . ' · ' . (int) $r['clicks'] . ' · ' . (int) $r['impressions'] . ' · ' . number_format((float) $r['position'], 1);
                }
                if (!$rows) {
                    $lines[] = '(no search impressions in this period)';
                }
                $lines[] = '(Search Console: ' . gmdate('d M', $gEnd - 6 * 86400) . ' – ' . gmdate('d M', $gEnd) . ')';
            } catch (\Throwable $e) {
                $lines[] = '(Search Console error: ' . $e->getMessage() . ')';
            }
        }
        $lines[] = '';
        $lines[] = 'Cookieless statistics, no IP addresses stored. Country data: IP Geolocation by DB-IP (db-ip.com).';
        return implode("\n", $lines);
    }

    /**
     * The same figures as the weekly report, as data for the Studio's charts.
     * $days: 7 or 30, ending now. Includes the previous period for comparison and month to date.
     */
    public static function data(int $days = 7): array
    {
        $days = in_array($days, [7, 30, 90], true) ? $days : 7;
        $end = time();
        $from = gmdate('Y-m-d H:i:s', $end - $days * 86400);
        $to = gmdate('Y-m-d H:i:s', $end);
        $p = ['f' => $from, 't' => $to];
        $cur = self::stats($from, $to);
        $prev = self::stats(gmdate('Y-m-d H:i:s', $end - 2 * $days * 86400), $from);
        $mStart = strtotime(gmdate('Y-m-01') . ' 00:00:00 UTC');
        $month = self::stats(gmdate('Y-m-d H:i:s', $mStart), $to);

        $daily = [];
        $startDay = strtotime(gmdate('Y-m-d', $end - ($days - 1) * 86400) . ' 00:00:00 UTC');
        for ($d = $startDay; $d <= $end; $d += 86400) {
            $daily[gmdate('Y-m-d', $d)] = ['day' => gmdate('Y-m-d', $d), 'visitors' => 0, 'views' => 0];
        }
        $dayExpr = Db::isSqlite() ? 'substr(ts, 1, 10)' : 'DATE(ts)';
        foreach (Db::all("SELECT {$dayExpr} d, COUNT(DISTINCT visitor) v, COUNT(*) n FROM ax_pageviews WHERE ts >= :f AND ts < :t GROUP BY {$dayExpr}", ['f' => gmdate('Y-m-d H:i:s', $startDay), 't' => $to]) as $r) {
            if (isset($daily[(string) $r['d']])) {
                $daily[(string) $r['d']]['visitors'] = (int) $r['v'];
                $daily[(string) $r['d']]['views'] = (int) $r['n'];
            }
        }

        $pages = array_map(static fn ($r) => ['path' => $r['path'], 'label' => self::pageLabel((string) $r['path']), 'visitors' => (int) $r['v'], 'views' => (int) $r['n']],
            Db::all('SELECT path, COUNT(DISTINCT visitor) v, COUNT(*) n FROM ax_pageviews WHERE ts >= :f AND ts < :t GROUP BY path ORDER BY v DESC, n DESC LIMIT 10', $p));
        $countries = array_map(static fn ($r) => ['code' => $r['country'], 'name' => $r['country'] ? Geo::name((string) $r['country']) : 'Unknown', 'flag' => $r['country'] ? Geo::flag((string) $r['country']) : '', 'visitors' => (int) $r['v']],
            Db::all('SELECT country, COUNT(DISTINCT visitor) v FROM ax_pageviews WHERE ts >= :f AND ts < :t GROUP BY country ORDER BY v DESC LIMIT 15', $p));
        $refs = array_map(static fn ($r) => ['source' => $r['referrer'], 'visitors' => (int) $r['n']],
            Db::all('SELECT referrer, COUNT(DISTINCT visitor) n FROM ax_pageviews WHERE ts >= :f AND ts < :t AND referrer IS NOT NULL GROUP BY referrer ORDER BY n DESC LIMIT 8', $p));
        $mobile = $cur['visitors'] ? (int) round((int) Db::value('SELECT COUNT(DISTINCT visitor) FROM ax_pageviews WHERE ts >= :f AND ts < :t AND mobile = 1', $p) / $cur['visitors'] * 100) : 0;
        $arabic = $cur['views'] ? (int) round((int) Db::value("SELECT COUNT(*) FROM ax_pageviews WHERE ts >= :f AND ts < :t AND locale = 'ar'", $p) / $cur['views'] * 100) : 0;

        $queries = null;
        if (Gsc::configured()) {
            try {
                $gEnd = strtotime('-3 days UTC');
                $queries = array_map(static fn ($r) => ['query' => $r['keys'][0], 'clicks' => (int) $r['clicks'], 'impressions' => (int) $r['impressions'], 'position' => round((float) $r['position'], 1)],
                    Gsc::query(gmdate('Y-m-d', $gEnd - ($days - 1) * 86400), gmdate('Y-m-d', $gEnd), ['query'], 15));
            } catch (\Throwable) {
                $queries = null;
            }
        }

        return [
            'days' => $days, 'from' => $from, 'to' => $to,
            'visitors' => $cur['visitors'], 'views' => $cur['views'],
            'prevVisitors' => $prev['visitors'], 'prevViews' => $prev['views'],
            'month' => ['label' => gmdate('F', $mStart), 'visitors' => $month['visitors'], 'views' => $month['views']],
            'mobilePct' => $mobile, 'arabicPct' => $arabic,
            'daily' => array_values($daily), 'pages' => $pages, 'countries' => $countries, 'referrers' => $refs,
            'searchConsole' => Gsc::configured(), 'queries' => $queries,
        ];
    }
}
