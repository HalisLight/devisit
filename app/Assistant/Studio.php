<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * The Studio: the same editorial assistant as the Telegram bots, as an installable web app
 * (PWA) at /studio. Everything stays on devisit.de; only the AI calls leave the server.
 *
 * Sign-in without passwords: a one-time invite link (14 days) or a short pairing code from a
 * device that is already signed in (or from the bot, /studio). A session is a random token in an
 * httpOnly cookie; the database stores only its SHA-256.
 */
final class Studio
{
    public const COOKIE = 'mx_studio';
    private const SESSION_DAYS = 360;
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private static ?array $session = null;

    // ---------- sessions ----------

    /** The signed-in session for this request (selects its author), or null. */
    public static function session(): ?array
    {
        if (self::$session !== null) {
            return self::$session;
        }
        $token = (string) ($_COOKIE[self::COOKIE] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{30,}$/', $token)) {
            return null;
        }
        $s = Db::one('SELECT * FROM ax_studio_sessions WHERE token_hash = :h AND revoked = 0', ['h' => hash('sha256', $token)]);
        if (!$s || !Author::get((string) $s['author'])) {
            return null;
        }
        if (strtotime((string) $s['last_seen_at'] . ' UTC') < time() - 3600) {
            Db::update('ax_studio_sessions', ['last_seen_at' => Db::now()], 'id = :id', ['id' => (int) $s['id']]);
        }
        Author::use((string) $s['author']);
        return self::$session = $s;
    }

    /** Start a session for this browser and set the cookie. */
    public static function signIn(string $author, string $role): void
    {
        $token = Db::token(32);
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        Db::insert('ax_studio_sessions', [
            'author' => $author, 'role' => $role, 'token_hash' => hash('sha256', $token), 'label' => self::deviceLabel($ua),
            'created_at' => Db::now(), 'last_seen_at' => Db::now(), 'revoked' => 0,
        ]);
        setcookie(self::COOKIE, $token, [
            'expires' => time() + self::SESSION_DAYS * 86400, 'path' => '/studio',
            'secure' => !str_starts_with(Env::siteUrl(), 'http://'), 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }

    public static function signOut(): void
    {
        $s = self::session();
        if ($s) {
            Db::update('ax_studio_sessions', ['revoked' => 1], 'id = :id', ['id' => (int) $s['id']]);
        }
        setcookie(self::COOKIE, '', ['expires' => time() - 3600, 'path' => '/studio', 'httponly' => true, 'samesite' => 'Lax']);
    }

    public static function devices(string $author): array
    {
        return Db::all('SELECT id, label, role, created_at, last_seen_at FROM ax_studio_sessions WHERE author = :a AND revoked = 0 ORDER BY last_seen_at DESC', ['a' => $author]);
    }

    public static function revokeDevice(string $author, int $id): bool
    {
        $row = Db::one('SELECT id FROM ax_studio_sessions WHERE id = :id AND author = :a AND revoked = 0', ['id' => $id, 'a' => $author]);
        if (!$row) {
            return false;
        }
        Db::update('ax_studio_sessions', ['revoked' => 1], 'id = :id', ['id' => $id]);
        Db::run('DELETE FROM ax_push_subs WHERE session_id = :id', ['id' => $id]);
        return true;
    }

    private static function deviceLabel(string $ua): string
    {
        $os = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Mac OS X') => 'Mac',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Device',
        };
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'browser',
        };
        return "{$os} · {$browser}";
    }

    // ---------- invite links and pairing codes ----------

    /** One-time invite link token (opened once, then it signs that browser in). */
    /** An access link signs in up to this many devices (phone, tablet, laptop …) until it expires. */
    public const INVITE_USES = 10;

    public static function createInvite(string $author, string $role = 'author', int $days = 30): string
    {
        $token = Db::token(18);
        Db::insert('ax_studio_codes', ['code_hash' => hash('sha256', $token), 'author' => $author, 'role' => $role, 'kind' => 'invite', 'expires_at' => gmdate('Y-m-d H:i:s', time() + $days * 86400), 'used_at' => null]);
        return $token;
    }

    /** Short code to sign in another device or the installed app, valid 30 minutes. */
    public static function createPairCode(string $author, string $role): string
    {
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
        }
        Db::insert('ax_studio_codes', ['code_hash' => hash('sha256', $code), 'author' => $author, 'role' => $role, 'kind' => 'pair', 'expires_at' => gmdate('Y-m-d H:i:s', time() + 1800), 'used_at' => null]);
        return substr($code, 0, 4) . '-' . substr($code, 4);
    }

    /** Valid invite with uses left (without using one), for the join page. */
    public static function peekInvite(string $token): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{20,}$/', $token)) {
            return null;
        }
        return Db::one("SELECT * FROM ax_studio_codes WHERE code_hash = :h AND kind = 'invite' AND uses < :u AND expires_at > :n", ['h' => hash('sha256', $token), 'u' => self::INVITE_USES, 'n' => Db::now()]);
    }

    /** Use up an invite or pairing code. Returns the row it unlocked, or null. */
    public static function redeem(string $codeOrToken, string $kind): ?array
    {
        $value = $kind === 'pair' ? strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $codeOrToken)) : $codeOrToken;
        if ($kind === 'pair' && !self::pairAllowed()) {
            return null;
        }
        $h = hash('sha256', $value);
        if ($kind === 'invite') {
            // Several devices per link: count the uses instead of closing it after the first.
            $row = Db::one("SELECT * FROM ax_studio_codes WHERE code_hash = :h AND kind = 'invite' AND uses < :u AND expires_at > :n", ['h' => $h, 'u' => self::INVITE_USES, 'n' => Db::now()]);
            if ($row) {
                Db::run('UPDATE ax_studio_codes SET uses = uses + 1, used_at = :n WHERE code_hash = :h AND uses < :u', ['n' => Db::now(), 'h' => $h, 'u' => self::INVITE_USES]);
            }
            return $row;
        }
        $row = Db::one('SELECT * FROM ax_studio_codes WHERE code_hash = :h AND kind = :k AND used_at IS NULL AND expires_at > :n', ['h' => $h, 'k' => $kind, 'n' => Db::now()]);
        if (!$row) {
            if ($kind === 'pair') {
                self::pairFailed();
            }
            return null;
        }
        Db::run('UPDATE ax_studio_codes SET used_at = :n WHERE code_hash = :h AND used_at IS NULL', ['n' => Db::now(), 'h' => $h]);
        return $row;
    }

    /** At most 30 wrong pairing codes per hour site-wide: guessing 8 characters stays hopeless. */
    private static function pairAllowed(): bool
    {
        return (int) (Db::meta('studio_pairfail_' . gmdate('YmdH')) ?? 0) < 30;
    }

    private static function pairFailed(): void
    {
        $k = 'studio_pairfail_' . gmdate('YmdH');
        Db::meta($k, (string) ((int) (Db::meta($k) ?? 0) + 1));
        usleep(400000);
    }

    // ---------- preferences and notices ----------

    public static function prefs(string $author): array
    {
        $p = Db::one('SELECT * FROM ax_studio_prefs WHERE author = :a', ['a' => $author]);
        return $p ?: ['author' => $author, 'paused' => 0, 'email' => null, 'notice_title' => null, 'notice_body' => null, 'notice_url' => null, 'notice_at' => null];
    }

    public static function savePrefs(string $author, array $values): array
    {
        $cur = self::prefs($author);
        $row = array_merge($cur, array_intersect_key($values, array_flip(['paused', 'email', 'notice_title', 'notice_body', 'notice_url', 'notice_at'])));
        $row['updated_at'] = Db::now();
        unset($row['author']);
        if (Db::value('SELECT author FROM ax_studio_prefs WHERE author = :a', ['a' => $author]) === null) {
            Db::insert('ax_studio_prefs', ['author' => $author] + $row);
        } else {
            Db::update('ax_studio_prefs', $row, 'author = :a', ['a' => $author]);
        }
        return self::prefs($author);
    }

    /** Does this author use the Studio (an active device)? */
    public static function inUse(string $author): bool
    {
        return (bool) Db::value('SELECT COUNT(*) FROM ax_studio_sessions WHERE author = :a AND revoked = 0', ['a' => $author]);
    }

    /**
     * Tell the author something new is waiting: stored as the notice the service worker shows,
     * pushed to every subscribed device, and mailed if an address is set.
     * @return string what was done, for the log
     */
    public static function notify(string $author, string $title, string $body, string $path = '/studio'): string
    {
        self::savePrefs($author, ['notice_title' => $title, 'notice_body' => $body, 'notice_url' => $path, 'notice_at' => Db::now()]);
        $pushed = 0;
        foreach (Db::all('SELECT * FROM ax_push_subs WHERE author = :a', ['a' => $author]) as $sub) {
            $code = WebPush::send((string) $sub['endpoint']);
            if ($code === 404 || $code === 410) {
                Db::run('DELETE FROM ax_push_subs WHERE id = :id', ['id' => (int) $sub['id']]);
            } elseif ($code >= 200 && $code < 300) {
                $pushed++;
            }
        }
        $mailed = 0;
        $email = (string) (self::prefs($author)['email'] ?? '');
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $a = Author::get($author);
            $url = Env::siteUrl() . $path;
            $host = (string) parse_url(Env::siteUrl(), PHP_URL_HOST);
            $headers = implode("\r\n", [
                'From: DeVisIT Studio <no-reply@' . $host . '>',
                'Content-Type: text/plain; charset=UTF-8',
                'MIME-Version: 1.0',
            ]);
            $text = "Hello {$a['first']},\n\n{$body}\n\nOpen your Studio: {$url}\n\n(You get this e-mail because you entered this address in your Studio settings. Remove it there to stop these e-mails.)";
            $mailed = @mail($email, '=?UTF-8?B?' . base64_encode($title) . '?=', $text, $headers) ? 1 : 0;
        }
        return "notice stored, {$pushed} push, {$mailed} e-mail";
    }

    // ---------- background jobs ----------

    public static function startJob(string $author, string $kind, string $label): int
    {
        return Db::insert('ax_jobs', ['author' => $author, 'kind' => $kind, 'label' => $label, 'status' => 'running', 'result' => null, 'error' => null, 'created_at' => Db::now(), 'finished_at' => null]);
    }

    public static function finishJob(int $id, ?array $result, ?string $error = null): void
    {
        Db::update('ax_jobs', [
            'status' => $error === null ? 'done' : 'error', 'result' => $result === null ? null : json_encode($result, JSON_UNESCAPED_UNICODE),
            'error' => $error === null ? null : mb_substr($error, 0, 500), 'finished_at' => Db::now(),
        ], 'id = :id', ['id' => $id]);
    }

    public static function job(string $author, int $id): ?array
    {
        $j = Db::one('SELECT * FROM ax_jobs WHERE id = :id AND author = :a', ['id' => $id, 'a' => $author]);
        if (!$j) {
            return null;
        }
        // A job that never finished (server restarted mid-way) is reported as failed after 8 minutes.
        if ($j['status'] === 'running' && strtotime((string) $j['created_at'] . ' UTC') < time() - 480) {
            self::finishJob($id, null, 'This took too long and was stopped. Please try again.');
            $j = Db::one('SELECT * FROM ax_jobs WHERE id = :id', ['id' => $id]);
        }
        return [
            'id' => (int) $j['id'], 'kind' => $j['kind'], 'label' => $j['label'], 'status' => $j['status'],
            'result' => $j['result'] !== null ? json_decode((string) $j['result'], true) : null, 'error' => $j['error'],
            'startedAt' => $j['created_at'],
        ];
    }

    public static function runningJobs(string $author): array
    {
        $ids = Db::all("SELECT id FROM ax_jobs WHERE author = :a AND (status = 'running' OR (finished_at >= :t)) ORDER BY id DESC LIMIT 5", ['a' => $author, 't' => gmdate('Y-m-d H:i:s', time() - 120)]);
        return array_values(array_filter(array_map(static fn ($r) => self::job($author, (int) $r['id']), $ids), static fn ($j) => $j && $j['status'] === 'running'));
    }

    public static function cleanup(): void
    {
        Db::run('DELETE FROM ax_jobs WHERE created_at < :t', ['t' => gmdate('Y-m-d H:i:s', time() - 14 * 86400)]);
        Db::run('DELETE FROM ax_studio_codes WHERE expires_at < :t', ['t' => gmdate('Y-m-d H:i:s', time() - 86400)]);
        Db::run("DELETE FROM ax_meta WHERE k LIKE 'studio_pairfail_%' AND k <> :k", ['k' => 'studio_pairfail_' . gmdate('YmdH')]);
    }
}
