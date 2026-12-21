<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * Telegram update handler for one author's bot (Author::use() must be called first).
 * Only linked accounts get any answer; nothing is published without the "Publish" tap.
 */
final class Bot
{
    private const HELP_COMMANDS = '/topics · /drafts · /interview · /radar · /source · /seo · /stats · /help';

    public static function commands(): array
    {
        return [
            ['command' => 'topics', 'description' => 'Three new article ideas'],
            ['command' => 'drafts', 'description' => 'Open drafts'],
            ['command' => 'interview', 'description' => 'A few questions so the drafts sound like you'],
            ['command' => 'radar', 'description' => 'This week\'s news question'],
            ['command' => 'source', 'description' => 'Share a news source or an interesting article'],
            ['command' => 'sources', 'description' => 'Your radar sources'],
            ['command' => 'sample', 'description' => 'Add one of your texts as a style sample'],
            ['command' => 'seo', 'description' => 'Search demand: improve or add articles'],
            ['command' => 'stats', 'description' => 'Website statistics, last 7 days'],
            ['command' => 'knowledge', 'description' => 'What the assistant knows about you'],
            ['command' => 'status', 'description' => 'Overview'],
            ['command' => 'studio', 'description' => 'Open the same assistant as a web app'],
            ['command' => 'pause', 'description' => 'Weekly questions off / on'],
            ['command' => 'help', 'description' => 'How it works'],
        ];
    }

    // ---------- members and state ----------

    private static function member(int $telegramId): ?array
    {
        return Db::one('SELECT * FROM ax_users WHERE author = :a AND telegram_id = :t', ['a' => Author::key(), 't' => $telegramId]);
    }

    public static function members(): array
    {
        return Db::all('SELECT * FROM ax_users WHERE author = :a', ['a' => Author::key()]);
    }

    /** A one-time code; the person opens t.me/<bot>?start=<code>. Role author (the writer) or admin (support). */
    public static function createLinkCode(string $role = 'author', int $days = 14): string
    {
        $code = bin2hex(random_bytes(6));
        Db::insert('ax_link_codes', ['code' => $code, 'author' => Author::key(), 'role' => $role, 'expires_at' => gmdate('Y-m-d H:i:s', time() + $days * 86400)]);
        return $code;
    }

    private static function setState(int $chatId, string $mode, ?int $ref = null): void
    {
        $p = ['a' => Author::key(), 'c' => $chatId];
        if (Db::value('SELECT chat_id FROM ax_chat_state WHERE author = :a AND chat_id = :c', $p) !== null) {
            Db::run('UPDATE ax_chat_state SET mode = :m, ref_id = :r WHERE author = :a AND chat_id = :c', $p + ['m' => $mode, 'r' => $ref]);
        } else {
            Db::insert('ax_chat_state', ['author' => Author::key(), 'chat_id' => $chatId, 'mode' => $mode, 'ref_id' => $ref]);
        }
    }

    private static function state(int $chatId): ?array
    {
        return Db::one('SELECT * FROM ax_chat_state WHERE author = :a AND chat_id = :c', ['a' => Author::key(), 'c' => $chatId]);
    }

    /** Long AI calls: acknowledge first, show "typing", report errors in plain words. */
    private static function working(int $chatId, string $label, callable $fn): mixed
    {
        Telegram::send($chatId, "⏳ {$label} …");
        Telegram::typing($chatId);
        try {
            return $fn();
        } catch (AiRefusal) {
            Telegram::send($chatId, '⚠️ The AI declined this. Please phrase it differently.');
        } catch (\Throwable $e) {
            error_log('[assistant] ' . $e);
            Telegram::send($chatId, '⚠️ Error: ' . $e->getMessage());
        }
        return null;
    }

    private static function previewUrl(array $d): string
    {
        return Env::siteUrl() . '/assistant/preview/' . $d['preview_token'];
    }

    private static function sendDraft(int $chatId, array $d): void
    {
        $text = trim(html_entity_decode(strip_tags(str_replace(['</p>', '</h2>', '</h3>', '</li>'], "\n", (string) $d['content_html'])), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $words = str_word_count($text);
        $intro = mb_substr((string) preg_replace("/\n{2,}/", "\n", $text), 0, 500);
        Telegram::send(
            $chatId,
            "📝 Draft v{$d['version']}: {$d['title']}\n({$words} words · category: {$d['category']})\n\n{$intro} …\n\n👉 Full article: " . self::previewUrl($d)
            . ($d['fact_check'] ? "\n\n🔎 Please check:\n" . mb_substr((string) $d['fact_check'], 0, 1200) : "\n\n🔎 Fact check: nothing found")
            . ($d['post_id'] ? "\n\n(This updates an existing article.)" : ''),
            Telegram::keyboard(
                [['icon' => 'publish', 'label' => 'Publish', 'data' => "pub:{$d['id']}", 'style' => 'success'], ['icon' => 'edit', 'label' => 'Change', 'data' => "edit:{$d['id']}", 'style' => 'primary']],
                [['icon' => 'redo', 'label' => 'Rewrite', 'data' => "redo:{$d['id']}"], ['icon' => 'drop', 'label' => 'Discard', 'data' => "drop:{$d['id']}", 'style' => 'danger']],
            )
        );
    }

    // ---------- entry ----------

    public static function handle(array $u): void
    {
        if (isset($u['callback_query'])) {
            $cq = $u['callback_query'];
            $chatId = (int) ($cq['message']['chat']['id'] ?? 0);
            if (!self::member((int) $cq['from']['id']) || !$chatId) {
                return;
            }
            Telegram::answerCallback((string) $cq['id']);
            self::callback($chatId, (int) ($cq['message']['message_id'] ?? 0), (string) ($cq['data'] ?? ''));
            return;
        }
        $m = $u['message'] ?? null;
        if (!$m || ($m['chat']['type'] ?? '') !== 'private') {
            return;
        }
        $chatId = (int) $m['chat']['id'];
        $from = (int) ($m['from']['id'] ?? 0);
        $text = trim((string) ($m['text'] ?? ''));

        if (preg_match('#^/start(?:@\w+)?\s*(\S*)#', $text, $mm)) {
            self::start($chatId, $from, (string) ($m['from']['first_name'] ?? ''), $mm[1]);
            return;
        }
        $me = self::member($from);
        if (!$me) {
            return; // silent for strangers
        }
        if (isset($m['voice']) || isset($m['audio'])) {
            $fileId = $m['voice']['file_id'] ?? $m['audio']['file_id'];
            $heard = self::working($chatId, 'Listening', static function () use ($fileId) {
                [$data, $name] = Telegram::download($fileId);
                return Ai::transcribe($data, $name);
            });
            if (!$heard) {
                return;
            }
            Telegram::send($chatId, "Understood: “{$heard}”");
            self::text($chatId, $me, $heard);
            return;
        }
        if ($text === '' && isset($m['caption'])) {
            $text = trim((string) $m['caption']);
        }
        if ($text !== '') {
            self::text($chatId, $me, $text);
        }
    }

    private static function start(int $chatId, int $from, string $firstName, string $code): void
    {
        $me = Author::current();
        if (self::member($from)) {
            Telegram::send($chatId, 'You are already connected. ' . self::HELP_COMMANDS);
            return;
        }
        $row = $code !== '' ? Db::one('SELECT * FROM ax_link_codes WHERE code = :c AND author = :a AND used_by IS NULL AND expires_at > :n', ['c' => $code, 'a' => Author::key(), 'n' => Db::now()]) : null;
        if (!$row) {
            return; // silent for strangers
        }
        Db::insert('ax_users', ['author' => Author::key(), 'telegram_id' => $from, 'chat_id' => $chatId, 'name' => mb_substr($firstName, 0, 120), 'role' => $row['role'], 'paused' => 0, 'created_at' => Db::now()]);
        Db::run('UPDATE ax_link_codes SET used_by = :u WHERE code = :c', ['u' => $from, 'c' => $code]);
        Telegram::send($chatId, "Welcome, {$firstName}! I am the editorial assistant for {$me['name']}'s articles on devisit.de.\n\n"
            . "I suggest topics, write German drafts in {$me['first']}'s voice and publish them - but only when you tap “Publish”. Nothing goes live without that.\n\n"
            . "/help - how everything works (voice messages too)\n/interview - a few questions so I get your voice right\n/topics - new article ideas\n/drafts - open drafts");
    }

    // ---------- commands and free text ----------

    private static function text(int $chatId, array $me, string $text): void
    {
        if (preg_match('#^/([a-z_]+)(?:@\w+)?\s*(.*)$#is', $text, $m)) {
            self::command($chatId, $me, strtolower($m[1]), trim($m[2]));
            return;
        }
        $st = self::state($chatId);
        $mode = $st['mode'] ?? 'idle';
        $ref = isset($st['ref_id']) ? (int) $st['ref_id'] : null;

        if ($mode === 'source' || ($mode === 'idle' && preg_match('#^https?://\S+$#', $text))) {
            self::setState($chatId, 'idle');
            self::source($chatId, $text);
            return;
        }
        if ($mode === 'sample') {
            self::setState($chatId, 'idle');
            $url = preg_match('#https?://\S+#', $text, $u) ? $u[0] : null;
            Voice::addSample('own text', $text, null, $url, gmdate('Y-m-d'));
            Telegram::send($chatId, '✅ Saved as a style sample. Future drafts will use it.');
            return;
        }
        if ($mode === 'interview' && $ref) {
            $asked = Db::one('SELECT * FROM ax_interview WHERE id = :id', ['id' => $ref]);
            if (self::working($chatId, 'Thanks, noting that', static function () use ($ref, $text) { Interview::answer($ref, $text); return true; }) === null) {
                return;
            }
            if (($asked['kind'] ?? '') === 'radar') {
                self::setState($chatId, 'idle');
                Telegram::send($chatId, 'Thanks - it is in the knowledge graph.', Telegram::keyboard([['icon' => 'article', 'label' => 'Make an article from it', 'data' => "art:{$asked['feed_item_id']}", 'style' => 'primary']]));
                return;
            }
            self::askInterview($chatId);
            return;
        }
        if ($mode === 'edit' && $ref) {
            self::setState($chatId, 'idle');
            $d = self::working($chatId, 'Revising the draft (about 1-2 minutes)', static fn () => Pipeline::reviseDraft($ref, $text));
            if ($d) {
                self::sendDraft($chatId, $d);
            }
            return;
        }
        Telegram::send($chatId, "Commands: " . self::HELP_COMMANDS . "\n\nTo change a draft, tap “Change” under it first. Links you send are added as sources (/source).");
    }

    private static function command(int $chatId, array $me, string $cmd, string $arg): void
    {
        $author = Author::current();
        switch ($cmd) {
            case 'help':
                Telegram::send($chatId, "How your editorial assistant works:\n\n"
                    . "• /topics gives you three article ideas. Tap “Topic 1” etc.; after 1-2 minutes the draft arrives with a link to the full preview.\n"
                    . "• Publish: goes live at once on devisit.de/aktuelles. Nothing appears without this tap.\n"
                    . "• Change: then simply write or say what should be different, e.g. “kürzere Einleitung, Beispiel aus einem Produktionsbetrieb ergänzen”. You get a new version.\n"
                    . "• Rewrite: a completely new attempt on the same topic. Discard: the draft disappears.\n"
                    . "• Voice messages work everywhere instead of typing (German or English).\n"
                    . "• Every Monday: one radar question about current news, and the website statistics.\n"
                    . "• /source <link>: share a news site or an interesting article. Sites become radar sources, articles go into your knowledge graph.\n"
                    . "• /sample: paste one of your own texts (e.g. a LinkedIn post) so drafts sound even more like you.\n"
                    . "• /studio: the same assistant as an app on your phone or computer (no Telegram needed).\n\n"
                    . "/drafts open drafts · /interview questions about your view · /seo search demand · /stats statistics · /knowledge knowledge graph · /status overview · /pause weekly questions off/on");
                return;
            case 'topics':
            case 'vorschlaege':
                $topics = self::working($chatId, 'Looking for good topics', static fn () => Pipeline::suggestTopics());
                if (!$topics) {
                    return;
                }
                $btns = array_map(static fn ($t, $i) => ['icon' => 'write', 'label' => 'Topic ' . ($i + 1), 'data' => "topic:{$t['id']}", 'style' => 'primary'], $topics, array_keys($topics));
                Telegram::send($chatId, implode("\n\n", array_map(static fn ($t, $i) => ($i + 1) . ". {$t['title']}\n   {$t['angle']}\n   Why now: {$t['reason']}", $topics, array_keys($topics))), Telegram::keyboard(...array_chunk($btns, 3)));
                return;
            case 'drafts':
                $list = Pipeline::openDrafts();
                if (!$list) {
                    Telegram::send($chatId, 'No open drafts. /topics for new ideas.');
                    return;
                }
                foreach (array_slice($list, 0, 5) as $d) {
                    self::sendDraft($chatId, $d);
                }
                return;
            case 'interview':
                self::askInterview($chatId);
                return;
            case 'radar':
                $sent = self::working($chatId, 'Checking the radar', static fn () => self::sendRadarQuestion($chatId, true) ? 1 : 0);
                if ($sent === 0) {
                    Telegram::send($chatId, 'Nothing relevant in the radar right now. The sources are checked every Monday; /source adds more.');
                }
                return;
            case 'source':
            case 'sources':
                if ($arg !== '') {
                    self::source($chatId, $arg);
                    return;
                }
                if ($cmd === 'sources') {
                    self::listSources($chatId);
                    return;
                }
                self::setState($chatId, 'source');
                Telegram::send($chatId, 'Send me the link: a news site or blog (I will check it every week) or a single interesting article (I will read it and add it to your knowledge graph).');
                return;
            case 'sample':
                self::setState($chatId, 'sample');
                Telegram::send($chatId, 'Paste one of your own texts (for example a LinkedIn post or article). I will use it as a style reference.');
                return;
            case 'seo':
                self::seo($chatId);
                return;
            case 'stats':
            case 'analytics':
                Telegram::send($chatId, Analytics::report(time()));
                return;
            case 'knowledge':
                $s = Knowledge::stats();
                $p = Interview::progress();
                Telegram::send($chatId, "🧠 {$s['nodes']} concepts, {$s['facts']} entries in your knowledge graph.\nInterview: {$p['answered']} of {$p['max']} questions answered.\nStyle samples: " . (int) Db::value('SELECT COUNT(*) FROM ax_samples WHERE author = :a', ['a' => Author::key()]));
                return;
            case 'status':
                $live = (int) Db::value("SELECT COUNT(*) FROM posts WHERE locale = 'de' AND status = 'published' AND author_name_override = :n", ['n' => $author['name']]);
                Telegram::send($chatId, "📊 {$live} of your articles live · " . count(Pipeline::openDrafts()) . ' open drafts' . ($me['paused'] ? ' · weekly questions paused' : '') . "\n" . Env::siteUrl() . "/authors/{$author['slug']}");
                return;
            case 'pause':
                Db::run('UPDATE ax_users SET paused = :p WHERE id = :id', ['p' => $me['paused'] ? 0 : 1, 'id' => (int) $me['id']]);
                Telegram::send($chatId, $me['paused'] ? '▶️ Weekly questions are on again.' : '⏸ Weekly questions paused. /pause again to resume. (The weekly statistics still arrive.)');
                return;
            case 'studio':
                $token = Studio::createInvite(Author::key(), (string) $me['role'], 1);
                $code = Studio::createPairCode(Author::key(), (string) $me['role']);
                Telegram::send($chatId, "📱 Your Studio: the same assistant as a web app, with the full article view, charts and your memory to correct. Same drafts, same memory.\n\nOpen it on this phone or your computer (link valid 24 hours):\n" . Env::siteUrl() . "/studio/join/{$token}\n\nIf the installed app asks for a code: {$code} (valid 30 minutes).");
                return;
            case 'cancel':
                self::setState($chatId, 'idle');
                Telegram::send($chatId, 'OK, cancelled.');
                return;
            default:
                Telegram::send($chatId, 'Commands: ' . self::HELP_COMMANDS);
        }
    }

    /**
     * All radar sources (researched defaults and added ones) and recently shared articles.
     * One message each, with its link and its own Remove button, so removing one only touches that message.
     */
    private static function listSources(int $chatId): void
    {
        $list = Radar::sources();
        $shared = Radar::sharedArticles();
        Telegram::send($chatId, '📡 Your radar: ' . count($list) . ' sources, checked every Monday' . ($shared ? ', and ' . count($shared) . ' articles you shared' : '') . ". Tap “Remove” under any of them. Add more with /source <link>.");
        foreach ($list as $i => $s) {
            $link = $s['kind'] === 'hn' ? 'Hacker News search: ' . $s['url'] : $s['url'];
            Telegram::send($chatId,
                ($i + 1) . ". {$s['name']}" . ($s['category'] === 'shared' ? ' · added by you' : ' · researched') . ($s['last_error'] ? ' · not reachable last time' : '') . "\n{$link}",
                Telegram::keyboard([['icon' => 'remove', 'label' => 'Remove', 'data' => "rmsrc:{$s['id']}", 'style' => 'danger']]));
        }
        foreach ($shared as $a) {
            Telegram::send($chatId, "🧠 Shared article: {$a['title']}\n{$a['url']}",
                Telegram::keyboard([['icon' => 'remove', 'label' => 'Remove from radar', 'data' => "rmart:{$a['id']}", 'style' => 'danger']]));
        }
    }

    private static function askInterview(int $chatId): void
    {
        $q = self::working($chatId, 'One moment', static fn () => Interview::next('telegram') ?? false);
        if ($q === null) {
            return;
        }
        if ($q === false) {
            self::setState($chatId, 'idle');
            Telegram::send($chatId, 'Thank you - the interview is complete. /topics to get going. You can always tell me more later with /interview.');
            return;
        }
        self::setState($chatId, 'interview', (int) $q['id']);
        Telegram::send($chatId, "❓ {$q['question']}\n\n(Just reply - text or voice message.)");
    }

    private static function source(int $chatId, string $text): void
    {
        $url = preg_match('#https?://\S+#', $text, $m) ? rtrim($m[0], ').,') : '';
        if ($url === '') {
            Telegram::send($chatId, 'Please send a link starting with https://');
            return;
        }
        $r = self::working($chatId, 'Reading the link', static fn () => Radar::addFromUrl($url));
        if (!$r) {
            return;
        }
        Telegram::send($chatId, $r['type'] === 'source'
            ? "✅ “{$r['name']}” is now one of your radar sources. I check it every Monday."
            : "✅ Read and added to your knowledge graph: “{$r['name']}”. It is also first in line for the next radar question.",
            $r['type'] === 'article' ? Telegram::keyboard([['icon' => 'article', 'label' => 'Make an article from it', 'data' => 'artu:' . sha1($url), 'style' => 'primary']]) : null);
    }

    private static function seo(int $chatId): void
    {
        $todo = Seo::clusters(true);
        if (!$todo) {
            Telegram::send($chatId, 'No search data yet. As soon as Search Console data for devisit.de is imported, you will see here which searches have no good article yet.');
            return;
        }
        $label = ['new' => 'new article', 'update' => 'update article', 'enrich' => 'enrich article'];
        Telegram::send($chatId,
            "Google searches, grouped by the article that should answer them:\n\n" . implode("\n\n", array_map(static fn ($c) => "• {$c['intent']}\n  " . Seo::impressions($c) . ' impressions → ' . ($label[$c['action']] ?? $c['action']), $todo)),
            Telegram::keyboard(...array_map(static fn ($c) => [['icon' => $c['action'] === 'new' ? 'seoNew' : ($c['action'] === 'update' ? 'seoUpdate' : 'seoEnrich'), 'label' => mb_strimwidth($c['intent'], 0, 50, '…'), 'data' => "seo:{$c['id']}"]], array_slice($todo, 0, 8))));
    }

    /** Radar question to one chat. Used by /radar and by the weekly job. */
    public static function sendRadarQuestion(int $chatId, bool $force = false): bool
    {
        $q = Radar::nextQuestion($force);
        if (!$q) {
            return false;
        }
        self::setState($chatId, 'interview', (int) $q['id']);
        Telegram::send($chatId,
            "📡 Radar ({$q['item']['source']}): {$q['item']['title']}\n" . ($q['item']['url'] ?? '') . "\n\n❓ {$q['question']}\n\nJust reply - or ask for a short briefing below.",
            Telegram::keyboard([
                ['icon' => 'brief', 'label' => 'Briefing', 'data' => "brief:{$q['item']['id']}", 'style' => 'primary'],
                ['icon' => 'skip', 'label' => 'Not relevant', 'data' => "skip:{$q['id']}"],
            ]));
        return true;
    }

    // ---------- buttons ----------

    private static function callback(int $chatId, int $messageId, string $data): void
    {
        if (!preg_match('/^([a-z]+):([A-Za-z0-9-]+)$/', $data, $m)) {
            return;
        }
        [$all, $action, $arg] = $m;
        $id = (int) $arg;
        switch ($action) {
            case 'rmsrc':
                $name = Radar::removeSource($id);
                if ($name) {
                    Telegram::editText($chatId, $messageId, "✕ Removed: {$name}");
                }
                return;
            case 'rmart':
                $name = Radar::removeArticle($id);
                if ($name) {
                    Telegram::editText($chatId, $messageId, "✕ Removed from the radar: {$name}\n(What was learned from it stays in the knowledge graph.)");
                }
                return;
            case 'topic':
                if (!Db::value('SELECT id FROM ax_topics WHERE id = :id AND author = :a', ['id' => $id, 'a' => Author::key()])) {
                    return;
                }
                $d = self::working($chatId, 'Writing the draft (about 1-2 minutes)', static fn () => Pipeline::writeDraft($id));
                if ($d) {
                    self::sendDraft($chatId, $d);
                }
                return;
            case 'pub':
                if (!self::ownDraft($id)) {
                    return;
                }
                Telegram::removeKeyboard($chatId, $messageId);
                $r = self::working($chatId, 'Publishing', static fn () => Publisher::publishDraft($id));
                if (!$r) {
                    return;
                }
                Telegram::send($chatId, '✅ Live: ' . Publisher::postUrl($r['de']));
                if ($r['linkedinPost']) {
                    Telegram::send($chatId, "📣 Suggestion for LinkedIn (to copy):\n\n{$r['linkedinPost']}\n\n" . Publisher::postUrl($r['de']));
                }
                return;
            case 'edit':
                if (!self::ownDraft($id)) {
                    return;
                }
                self::setState($chatId, 'edit', $id);
                Telegram::send($chatId, '✏️ What should I change? Just write or say it, e.g. “shorter intro, add an example from the UAE”.');
                return;
            case 'redo':
                if (!self::ownDraft($id)) {
                    return;
                }
                $d = self::working($chatId, 'Rewriting the article', static fn () => Pipeline::reviseDraft($id, 'Rewrite the article completely: different opening, different structure, same core message.'));
                if ($d) {
                    self::sendDraft($chatId, $d);
                }
                return;
            case 'drop':
                if (!self::ownDraft($id)) {
                    return;
                }
                Db::run("UPDATE ax_drafts SET status = 'discarded' WHERE id = :id AND status = 'open'", ['id' => $id]);
                Telegram::removeKeyboard($chatId, $messageId);
                Telegram::send($chatId, '🗑 Discarded.');
                return;
            case 'brief':
                $d = self::working($chatId, 'Writing a briefing', static fn () => Radar::briefing($id));
                if ($d) {
                    Telegram::send($chatId, "📘 {$d['title']}\nOnly for you, never published:\n" . self::previewUrl($d),
                        Telegram::keyboard([['icon' => 'article', 'label' => 'Make an article from it', 'data' => "art:{$id}", 'style' => 'primary']]));
                }
                return;
            case 'skip':
                Telegram::removeKeyboard($chatId, $messageId);
                self::setState($chatId, 'idle');
                self::working($chatId, 'Noted', static function () use ($id) { Interview::answer($id, '(' . Author::first() . ' considers this topic not relevant.)'); return true; });
                Telegram::send($chatId, 'Noted - I will weight such topics lower from now on.');
                return;
            case 'art':
            case 'artu':
                $item = $action === 'art'
                    ? Db::one('SELECT i.* FROM ax_feed_items i JOIN ax_sources s ON s.id = i.source_id WHERE i.id = :id AND s.author = :a', ['id' => $id, 'a' => Author::key()])
                    : Db::one('SELECT i.* FROM ax_feed_items i JOIN ax_sources s ON s.id = i.source_id WHERE s.author = :a AND i.url IS NOT NULL ORDER BY i.id DESC LIMIT 1', ['a' => Author::key()]);
                if ($action === 'artu' && $item && sha1((string) $item['url']) !== $arg) {
                    $item = null;
                    foreach (Db::all("SELECT i.* FROM ax_feed_items i JOIN ax_sources s ON s.id = i.source_id WHERE s.author = :a AND s.kind = 'shared'", ['a' => Author::key()]) as $row) {
                        if (sha1((string) $row['url']) === $arg) {
                            $item = $row;
                        }
                    }
                }
                if (!$item) {
                    return;
                }
                $topicId = Db::insert('ax_topics', ['author' => Author::key(), 'title' => $item['title'], 'angle' => Author::first() . "'s view for his readers; use his radar answers and knowledge graph. Source: {$item['url']}", 'keyword' => '', 'reason' => $item['why'] ?? 'Radar', 'status' => 'suggested', 'created_at' => Db::now()]);
                $d = self::working($chatId, 'Writing the draft (about 1-2 minutes)', static fn () => Pipeline::writeDraft($topicId));
                if ($d) {
                    self::sendDraft($chatId, $d);
                }
                return;
            case 'seo':
                $c = Seo::find($arg);
                if (!$c) {
                    return;
                }
                if ($c['owner']) {
                    $d = self::working($chatId, 'Reworking the existing article', static fn () => Pipeline::enrichPost($c['id']));
                } else {
                    $topicId = Db::insert('ax_topics', ['author' => Author::key(), 'title' => $c['intent'], 'angle' => $c['brief'], 'keyword' => $c['queries'][0]['q'] ?? '', 'reason' => 'Search Console gap', 'status' => 'suggested', 'created_at' => Db::now()]);
                    $d = self::working($chatId, 'Writing the new article', static fn () => Pipeline::writeDraft($topicId));
                }
                if ($d) {
                    self::sendDraft($chatId, $d);
                }
                return;
        }
    }

    private static function ownDraft(int $id): bool
    {
        return (bool) Db::value('SELECT id FROM ax_drafts WHERE id = :id AND author = :a', ['id' => $id, 'a' => Author::key()]);
    }
}
