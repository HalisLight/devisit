<?php
declare(strict_types=1);

/**
 * Editorial assistant command line.
 *
 *   php database/assistant_cli.php link <author> [author|admin]  one-time start link (14 days)
 *   php database/assistant_cli.php webhook <author|all>           register webhook, commands, bot texts
 *   php database/assistant_cli.php guide <author>                 private onboarding page URL
 *   php database/assistant_cli.php weekly                         full weekly run now (radar, questions, statistics)
 *   php database/assistant_cli.php fetch                          radar fetch + scoring only, nothing sent
 *   php database/assistant_cli.php report                         print the statistics report
 *   php database/assistant_cli.php geo-update                     rebuild the IP-to-country lookup
 *   php database/assistant_cli.php seo-import <Queries.csv>       build keyword clusters from a Search Console export
 *   php database/assistant_cli.php draft <author>                 example: suggest topics and write a first draft, prints the preview link
 *   php database/assistant_cli.php users                          linked Telegram accounts
 *   php database/assistant_cli.php studio-invite <author> [author|admin]  Studio access link (10 devices, 30 days)
 *   php database/assistant_cli.php studio-guide <author>          private Studio guide page URL
 *   php database/assistant_cli.php studio-devices                 signed-in Studio devices
 *
 * Author: nhiem (Dr. Nhiem Lu)
 */

require __DIR__ . '/../bootstrap.php';

use App\Assistant\Analytics;
use App\Assistant\Author;
use App\Assistant\Bot;
use App\Assistant\Env;
use App\Assistant\Geo;
use App\Assistant\Seo;
use App\Assistant\Studio;
use App\Assistant\Telegram;
use App\Assistant\Weekly;
use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$config = require __DIR__ . '/../config/config.php';
Env::boot($config, Database::connect($config));
@set_time_limit(0);

$cmd = $argv[1] ?? '';
$arg = $argv[2] ?? '';
$authors = static fn (string $a): array => $a === 'all' || $a === '' ? Author::keys() : [$a];

switch ($cmd) {
    case 'studio-invite':
        Author::use($arg);
        echo Env::siteUrl() . '/studio/join/' . Studio::createInvite($arg, ($argv[3] ?? 'author') === 'admin' ? 'admin' : 'author') . "\n";
        break;

    case 'studio-guide':
        Author::use($arg);
        echo Env::siteUrl() . '/studio/guide/' . Env::secret('ASSISTANT_GUIDE_TOKEN') . "/{$arg}\n";
        break;

    case 'studio-devices':
        foreach (Author::keys() as $key) {
            foreach (Studio::devices($key) as $d) {
                echo "{$key}\t{$d['label']}\t{$d['role']}\tlast {$d['last_seen_at']}\n";
            }
        }
        break;

    case 'link':
        Author::use($arg);
        $code = Bot::createLinkCode(($argv[3] ?? 'author') === 'admin' ? 'admin' : 'author');
        echo 'https://t.me/' . Author::secret('TELEGRAM_BOT_USERNAME') . "?start={$code}\n";
        break;

    case 'webhook':
        foreach ($authors($arg) as $key) {
            $a = Author::use($key);
            if (!Env::configured()) {
                echo "{$key}: not configured\n";
                continue;
            }
            $url = Env::siteUrl() . "/assistant/telegram/{$key}";
            $r = Telegram::call('setWebhook', ['url' => $url, 'secret_token' => Author::secret('TELEGRAM_WEBHOOK_SECRET'), 'allowed_updates' => ['message', 'callback_query'], 'drop_pending_updates' => true, 'max_connections' => 10]);
            Telegram::call('setMyCommands', ['commands' => Bot::commands()]);
            Telegram::call('setMyDescription', ['description' => "Editorial assistant for {$a['name']}'s articles on devisit.de. Private: only connected accounts get an answer."]);
            Telegram::call('setMyShortDescription', ['short_description' => "{$a['name']} · DeVisIT Insights"]);
            echo "{$key}: " . (!empty($r['ok']) ? "webhook set to {$url}" : 'failed: ' . ($r['description'] ?? '?')) . "\n";
        }
        break;

    case 'guide':
        foreach ($authors($arg) as $key) {
            echo "{$key}: " . Env::siteUrl() . '/assistant/guide/' . Env::secret('ASSISTANT_GUIDE_TOKEN') . "/{$key}\n";
        }
        break;

    case 'weekly':
        echo implode("\n", Weekly::run()) . "\n";
        file_put_contents(Env::storageDir() . '/weekly-last-run', (string) time());
        break;

    case 'fetch':
        echo implode("\n", Weekly::run(true)) . "\n";
        break;

    case 'report':
        echo Analytics::report() . "\n";
        break;

    case 'geo-update':
        echo Geo::update() . "\n";
        break;

    case 'seo-import':
        Author::use('nhiem');
        echo Seo::import($arg) . " clusters\n";
        break;

    case 'draft':
        Author::use($arg);
        $topics = \App\Assistant\Pipeline::suggestTopics();
        $d = \App\Assistant\Pipeline::writeDraft((int) $topics[0]['id']);
        echo "{$d['title']}\n" . Env::siteUrl() . "/assistant/preview/{$d['preview_token']}\n";
        break;

    case 'users':
        foreach (Author::keys() as $key) {
            Author::use($key);
            foreach (Bot::members() as $u) {
                echo "{$key}: {$u['name']} ({$u['role']})" . ($u['paused'] ? ' paused' : '') . "\n";
            }
        }
        break;

    default:
        $doc = (string) file_get_contents(__FILE__);
        preg_match('#/\*\*(.*?)\*/#s', $doc, $m);
        echo preg_replace('/^\s*\* ?/m', '', $m[1] ?? '') . "\n";
}
