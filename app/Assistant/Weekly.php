<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * The weekly run, Mondays from 08:00 German time: per author fetch + score the radar and send
 * one question; then the website statistics to everyone linked. There is no crontab on this
 * host, so it is triggered after ordinary page requests (maybeRun) and can also be run from an
 * hPanel cron job: php database/assistant_cli.php weekly
 */
final class Weekly
{
    private const TZ = 'Europe/Berlin';

    private static function stampFile(): string
    {
        return Env::storageDir() . '/weekly-last-run';
    }

    /** Start of this week's slot (Monday 08:00 Berlin) as a Unix timestamp. */
    private static function slot(): int
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone(self::TZ));
        $monday = $now->modify('monday this week')->setTime(8, 0);
        return $monday->getTimestamp();
    }

    public static function due(): bool
    {
        $slot = self::slot();
        if (time() < $slot) {
            return false;
        }
        $last = is_file(self::stampFile()) ? (int) file_get_contents(self::stampFile()) : 0;
        return $last < $slot;
    }

    /** Cheap check after a page request; runs at most once per week (file lock). */
    public static function maybeRun(): void
    {
        if (!self::due()) {
            return;
        }
        $lock = fopen(self::stampFile() . '.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            return;
        }
        try {
            if (!self::due()) {
                return;
            }
            file_put_contents(self::stampFile(), (string) time());
            @set_time_limit(1800);
            ignore_user_abort(true);
            error_log("[assistant weekly]\n" . implode("\n", self::run()));
        } catch (\Throwable $e) {
            error_log('[assistant weekly] failed: ' . $e);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public static function run(bool $onlyFetch = false, bool $withQuestions = true, bool $withReport = true): array
    {
        $log = [];
        foreach (Author::keys() as $key) {
            Author::use($key);
            if (!Env::configured()) {
                $log[] = "{$key}: bot not configured, skipped";
                continue;
            }
            Radar::seedSources();
            $f = Radar::fetchAll();
            $log[] = "{$key}: {$f['added']} new items" . ($f['errors'] ? ' · errors: ' . implode('; ', $f['errors']) : '');
            if (Env::secret('OPENAI_API_KEY') === '') {
                $log[] = 'no OpenAI key - scoring skipped';
                continue;
            }
            try {
                while (($n = Radar::triage()) > 0) {
                    $log[] = "  scored {$n}";
                }
            } catch (\Throwable $e) {
                $log[] = '  scoring failed: ' . $e->getMessage();
            }
            if ($onlyFetch || !$withQuestions) {
                continue;
            }
            foreach (Bot::members() as $u) {
                if ($u['role'] !== 'author' || $u['paused']) {
                    continue;
                }
                try {
                    $log[] = Bot::sendRadarQuestion((int) $u['chat_id']) ? "  question sent to {$u['name']}" : '  no relevant item';
                } catch (\Throwable $e) {
                    $log[] = '  question failed: ' . $e->getMessage();
                }
            }
        }

        // Studio users: the radar question waits in the app; they get a notification (and e-mail if set).
        $studioNews = [];
        if (!$onlyFetch) {
            foreach (Author::keys() as $key) {
                Author::use($key);
                if (!Studio::inUse($key)) {
                    continue;
                }
                $lines = [];
                if ($withQuestions && !Studio::prefs($key)['paused'] && Env::secret('OPENAI_API_KEY') !== '') {
                    try {
                        $q = Radar::nextQuestion(false, 'studio');
                        if ($q) {
                            $lines[] = 'New radar question: ' . mb_strimwidth((string) $q['item']['title'], 0, 90, '…');
                        }
                    } catch (\Throwable $e) {
                        $log[] = "  studio question failed for {$key}: " . $e->getMessage();
                    }
                }
                if ($withReport) {
                    $lines[] = 'Your weekly website numbers are ready.';
                }
                $studioNews[$key] = $lines;
            }
        }

        if ($withReport && !$onlyFetch) {
            $report = Analytics::report();
            $sentTo = [];
            foreach (Author::keys() as $key) {
                Author::use($key);
                if (!Env::configured()) {
                    continue;
                }
                foreach (Bot::members() as $u) {
                    // Someone linked to both bots gets the report once.
                    if (isset($sentTo[$u['telegram_id']])) {
                        continue;
                    }
                    Telegram::send((int) $u['chat_id'], '📈 ' . $report);
                    $sentTo[$u['telegram_id']] = true;
                }
            }
            $log[] = 'statistics sent to ' . count($sentTo) . ' account(s)';
        }

        foreach ($studioNews as $key => $lines) {
            if ($lines) {
                try {
                    $log[] = "studio {$key}: " . Studio::notify($key, 'Your Monday update', implode("\n", $lines), '/studio');
                } catch (\Throwable $e) {
                    $log[] = "studio {$key}: notify failed: " . $e->getMessage();
                }
            }
        }
        Studio::cleanup();
        Analytics::cleanup();
        if (Db::meta('geo_updated') === null || Db::meta('geo_updated') < gmdate('Y-m-d', strtotime('-30 days'))) {
            try {
                $log[] = 'geo: ' . Geo::update();
            } catch (\Throwable $e) {
                $log[] = 'geo update failed: ' . $e->getMessage();
            }
        }
        return $log;
    }
}
