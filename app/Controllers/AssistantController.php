<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Assistant\Author;
use App\Assistant\Bot;
use App\Assistant\Db;
use App\Assistant\Env;
use App\Core\Response;
use App\Core\Url;
use App\Core\View;
use App\Models\Setting;
use App\Seo\SeoResolver;
use App\Services\SiteContext;
use PDO;

/**
 * Telegram editorial assistant: webhook per author bot, secret-link draft previews and the
 * private onboarding guide. None of these pages are indexed.
 */
final class AssistantController
{
    public function __construct(private PDO $pdo, private array $config)
    {
        Env::boot($config, $pdo);
    }

    /** POST /assistant/telegram/<author>: answer Telegram at once, then do the (slow) work. */
    public function webhook(string $authorKey): void
    {
        if (!Author::get($authorKey)) {
            Response::text('Not found', 'text/plain; charset=utf-8', 404);
        }
        Author::use($authorKey);
        if (!Env::configured()) {
            Response::text('Bot not configured', 'text/plain; charset=utf-8', 503);
        }
        $given = (string) ($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
        if (!hash_equals(Author::secret('TELEGRAM_WEBHOOK_SECRET'), $given)) {
            Response::text('Forbidden', 'text/plain; charset=utf-8', 403);
        }
        $update = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($update) || !isset($update['update_id'])) {
            Response::json(['ok' => true]);
        }
        // Telegram retries if we are slow: handle every update once.
        $p = ['a' => $authorKey, 'u' => (int) $update['update_id']];
        if (Db::value('SELECT update_id FROM ax_updates WHERE author = :a AND update_id = :u', $p) !== null) {
            Response::json(['ok' => true]);
        }
        Db::insert('ax_updates', ['author' => $authorKey, 'update_id' => (int) $update['update_id'], 'created_at' => Db::now()]);

        self::respondAndContinue('{"ok":true}');
        @set_time_limit(900);
        try {
            Bot::handle($update);
        } catch (\Throwable $e) {
            error_log('[assistant] ' . $e);
        }
        if (random_int(1, 200) === 1) {
            Db::run('DELETE FROM ax_updates WHERE created_at < :t', ['t' => gmdate('Y-m-d H:i:s', time() - 7 * 86400)]);
        }
        exit;
    }

    /** Send the response now and keep running (LiteSpeed / FPM), so drafts can take minutes. */
    public static function respondAndContinue(string $body): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        ignore_user_abort(true);
        http_response_code(200);
        header('Content-Type: application/json');
        header('Content-Length: ' . strlen($body));
        header('Connection: close');
        echo $body;
        if (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        } elseif (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } else {
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            flush();
        }
    }

    /** GET /assistant/preview/<token>: a draft or briefing rendered like the real article. */
    public function preview(string $token): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: private, no-store');
        $d = preg_match('/^[A-Za-z0-9_-]{20,}$/', $token) ? Db::one('SELECT * FROM ax_drafts WHERE preview_token = :t', ['t' => $token]) : null;
        if (!$d) {
            Response::notFound('de');
        }
        $author = Author::get((string) $d['author']);
        $siteSettings = (new Setting($this->pdo))->allForLocale('de');
        $siteDefaults = ['site_name' => 'DeVisIT', 'base_url' => $this->config['app_url'], 'default_seo' => $siteSettings['default_seo'] ?? []];
        $seo = SeoResolver::resolve(['title' => $d['title'], 'excerpt' => $d['excerpt'] ?? ''], null, $siteDefaults, '/assistant/preview/' . $token);
        $seo['robots'] = 'noindex,nofollow';
        $seo['hreflang_en'] = null;
        $seo['hreflang_ar'] = null;

        $status = ['open' => 'Draft, not published', 'published' => 'Published', 'superseded' => 'Replaced by a newer version', 'discarded' => 'Discarded', 'publishing' => 'Being published'][$d['status']] ?? $d['status'];
        // Reading column with comfortable side margins, also on phones.
        $body = '<style>.ax-col{max-width:820px;margin:0 auto;padding:28px clamp(20px,5vw,40px)}.ax-li{background:var(--sand);border:1px solid var(--line);border-radius:12px;padding:22px clamp(18px,4vw,28px)}.ax-li pre{white-space:pre-wrap;font:inherit;margin:0 0 16px}.ax-copy{cursor:pointer;border:0}</style>'
            . '<section class="section"><div class="ax-col prose">'
            . '<p class="notice">' . View::e(($d['purpose'] === 'explainer' ? 'Private briefing (never published)' : "Preview · version {$d['version']} · {$status}") . ($d['category'] ? " · category: {$d['category']}" : '')) . '</p>'
            . $d['content_html'] . '</div></section>';
        if (!empty($d['fact_check'])) {
            $body .= '<section class="section"><div class="ax-col prose"><h2>Please check</h2><p style="white-space:pre-wrap">' . View::e($d['fact_check']) . '</p></div></section>';
        }
        if (!empty($d['linkedin_post'])) {
            $body .= '<section class="section" id="linkedin"><div class="ax-col"><div class="ax-li">'
                . '<span class="eyebrow">LinkedIn</span><h2 style="margin:10px 0 14px;font-size:26px">Suggested LinkedIn post</h2>'
                . '<pre id="ax-li-text">' . View::e($d['linkedin_post']) . '</pre>'
                . '<button type="button" class="btn ax-copy" id="ax-copy">Copy to clipboard</button> '
                . '<a class="btn ghost" href="https://www.linkedin.com/feed/?shareActive=true" target="_blank" rel="noopener">Open LinkedIn</a>'
                . '<p style="margin:12px 0 0;font-size:14px;color:var(--muted)">After publishing, add the article link at the end of the post.</p>'
                . '</div></div></section>'
                . '<script>document.getElementById("ax-copy").addEventListener("click",async function(){var t=document.getElementById("ax-li-text").innerText,b=this;try{await navigator.clipboard.writeText(t)}catch(e){var a=document.createElement("textarea");a.value=t;document.body.appendChild(a);a.select();document.execCommand("copy");a.remove()}b.textContent="Copied \u2713";setTimeout(function(){b.textContent="Copy to clipboard"},2200)});</script>';
        }

        $context = SiteContext::build($this->pdo, 'de');
        View::render('blog/single', [
            'locale' => 'de',
            'seo' => $seo,
            'schemaHtml' => '',
            'nav' => $context['nav'],
            'siteSettings' => $context['siteSettings'],
            'bodyClass' => 'insights-page insights-single',
            'currentUrl' => '/aktuelles',
            'translationUrl' => null,
            'post' => ['title' => $d['title'], 'excerpt' => $d['excerpt'], 'published_at' => null],
            'categories' => [],
            'tags' => [],
            'featuredImage' => null,
            'authorName' => $author['name'] ?? 'DeVisIT',
            'authorProfile' => $author,
            'bodyHtml' => $body,
            'relatedCards' => [],
            'isPreview' => true,
        ]);
    }

    /** GET /assistant/guide/<token>/<author>: private onboarding page for the author. */
    public function guide(string $token, string $authorKey): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        $author = Author::get($authorKey);
        $expected = Env::secret('ASSISTANT_GUIDE_TOKEN');
        if (!$author || $expected === '' || !hash_equals($expected, $token)) {
            Response::notFound('de');
        }
        $bot = Author::secret('TELEGRAM_BOT_USERNAME', $authorKey);
        View::render('assistant/guide', [
            'author' => $author,
            'bot' => $bot,
            'botUrl' => 'https://t.me/' . $bot,
            'siteUrl' => Env::siteUrl(),
            'authorUrl' => Env::siteUrl() . Url::author($author['slug'], 'de'),
        ]);
    }
}
