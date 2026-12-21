<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Assistant\Ai;
use App\Assistant\Analytics;
use App\Assistant\Author;
use App\Assistant\Bot;
use App\Assistant\Db;
use App\Assistant\Env;
use App\Assistant\Helper;
use App\Assistant\Interview;
use App\Assistant\Knowledge;
use App\Assistant\Pipeline;
use App\Assistant\Publisher;
use App\Assistant\Radar;
use App\Assistant\Studio;
use App\Assistant\Voice;
use App\Assistant\WebPush;
use App\Core\Response;
use PDO;

/**
 * DeVisIT Studio: the editorial assistant as an installable web app. The page is one shell;
 * everything else is JSON under /studio/api. Slow AI work runs as a job: the request answers
 * at once with a job id, keeps running on the server, and the app polls /studio/api/job/<id>.
 */
final class StudioController
{
    private const PROFILE_KEYS = ['positioning', 'style_guide', 'pillars', 'no_gos'];

    public function __construct(private PDO $pdo, private array $config)
    {
        Env::boot($config, $pdo);
    }

    // ---------- pages ----------

    public function app(): void
    {
        self::privateHeaders();
        header('Content-Type: text/html; charset=utf-8');
        require dirname(__DIR__, 2) . '/templates/studio/app.php';
        exit;
    }

    public function manifest(): void
    {
        header('Content-Type: application/manifest+json');
        header('Cache-Control: public, max-age=3600');
        echo json_encode([
            'name' => 'DeVisIT Studio',
            'short_name' => 'Studio',
            'description' => 'Your editorial assistant for devisit.de',
            'id' => '/studio',
            'start_url' => '/studio',
            'scope' => '/studio',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => '#153554',
            'icons' => [
                ['src' => '/assets/studio/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => '/assets/studio/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => '/assets/studio/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    public function serviceWorker(): void
    {
        header('Content-Type: text/javascript; charset=utf-8');
        header('Cache-Control: no-cache');
        header('Service-Worker-Allowed: /studio');
        readfile(dirname(__DIR__, 2) . '/public/assets/studio/sw.js');
        exit;
    }

    /** GET /studio/join/<token>: a button, not an automatic sign-in, so link previews cannot use the link up. */
    public function join(string $token): void
    {
        self::privateHeaders();
        $row = Studio::peekInvite($token);
        $author = $row ? Author::get((string) $row['author']) : null;
        $signedIn = Studio::session() !== null;
        header('Content-Type: text/html; charset=utf-8');
        require dirname(__DIR__, 2) . '/templates/studio/join.php';
        exit;
    }

    public function joinPost(string $token): void
    {
        self::privateHeaders();
        $row = Studio::redeem($token, 'invite');
        if (!$row) {
            Response::redirect('/studio/join/' . rawurlencode($token));
        }
        Studio::signIn((string) $row['author'], (string) $row['role']);
        Response::redirect('/studio#/welcome');
    }

    /** GET /studio/guide/<token>/<author>: the private explainer page with a live demo. */
    public function guide(string $token, string $authorKey): void
    {
        self::privateHeaders();
        $author = Author::get($authorKey);
        $expected = Env::secret('ASSISTANT_GUIDE_TOKEN');
        if (!$author || $expected === '' || !hash_equals($expected, $token)) {
            Response::notFound('de');
        }
        $others = array_values(array_filter(array_map(static fn ($k) => Author::get($k)['first'], Author::keys()), static fn ($f) => $f !== $author['first']));
        header('Content-Type: text/html; charset=utf-8');
        require dirname(__DIR__, 2) . '/templates/studio/guide.php';
        exit;
    }

    // ---------- API ----------

    public function api(string $method, string $a, string $b = '', string $c = ''): void
    {
        self::privateHeaders();
        if ($method === 'POST') {
            // Only our own page can call the API: a custom header forces a CORS preflight for other sites.
            if (($_SERVER['HTTP_X_STUDIO'] ?? '') !== '1') {
                Response::json(['error' => 'Forbidden'], 403);
            }
            $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
            $o = $origin !== '' ? parse_url($origin) : null;
            if ($o !== null && (($o['host'] ?? '') . (isset($o['port']) ? ':' . $o['port'] : '')) !== ($_SERVER['HTTP_HOST'] ?? '')) {
                Response::json(['error' => 'Forbidden'], 403);
            }
        }
        $in = [];
        if ($method === 'POST' && str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
            $in = json_decode((string) file_get_contents('php://input'), true) ?: [];
        }

        if ($method === 'POST' && $a === 'pair') {
            $row = Studio::redeem((string) ($in['code'] ?? ''), 'pair');
            if (!$row) {
                Response::json(['error' => 'This code is not valid (wrong, already used or older than 30 minutes).'], 400);
            }
            Studio::signIn((string) $row['author'], (string) $row['role']);
            Response::json(['ok' => true]);
        }

        $s = Studio::session();
        if (!$s) {
            Response::json(['error' => 'signed_out'], 401);
        }
        $key = (string) $s['author'];
        $id = (int) ($c !== '' ? $c : $b);

        try {
            match ("{$method} {$a}" . ($b !== '' && !ctype_digit($b) ? " {$b}" : '')) {
                'GET home' => Response::json($this->home($s)),
                'GET job' => Response::json(['job' => Studio::job($key, $id)]),
                'GET drafts' => Response::json($this->drafts()),
                'GET draft' => Response::json(['draft' => $this->ownedDraft($id, true)]),
                'GET interview' => Response::json($this->interview()),
                'GET sources' => Response::json(['sources' => Radar::sources(), 'articles' => Radar::sharedArticles(10)]),
                'GET memory' => Response::json($this->memory()),
                'GET stats' => Response::json(Analytics::data((int) ($_GET['days'] ?? 7))),
                'GET settings' => Response::json($this->settings($s)),
                'GET notice' => Response::json($this->notice($key)),

                'POST topics suggest' => $this->job('topics', 'Looking for good topics', static fn () => ['topics' => Pipeline::suggestTopics()]),
                'POST topics write' => $this->writeTopic($id),
                'POST draft revise' => $this->revise($id, trim((string) ($in['feedback'] ?? ''))),
                'POST draft rewrite' => $this->rewrite($id),
                'POST draft publish' => $this->publish($id),
                'POST draft discard' => $this->discard($id),
                'POST transcribe' => Response::json(['text' => $this->transcribe()]),

                'POST interview next' => $this->job('interview', 'Thinking of a good question', static function () {
                    $q = Interview::next('studio');
                    return ['question' => $q ? ['id' => (int) $q['id'], 'text' => $q['question'], 'area' => $q['topic']] : null, 'progress' => Interview::progress()];
                }),
                'POST interview answer' => $this->answer($id, trim((string) ($in['answer'] ?? ''))),

                'POST radar next' => $this->job('radar', 'Checking the radar', function () {
                    $q = Radar::nextQuestion(true, 'studio');
                    return ['radar' => $q ? $this->openRadar() : null];
                }),
                'POST radar skip' => $this->skipRadar($id),
                'POST radar brief' => $this->brief($id),
                'POST radar article' => $this->articleFromItem($id),

                'POST sources add' => $this->addSource(trim((string) ($in['url'] ?? ''))),
                'POST sources remove' => Response::json(['removed' => Radar::removeSource($id)]),
                'POST articles remove' => Response::json(['removed' => Radar::removeArticle($id)]),
                'POST sample' => $this->sample(trim((string) ($in['text'] ?? ''))),

                'POST memory profile' => $this->saveProfile($in),
                'POST memory refresh' => $this->job('profile', 'Updating your author profile', static function () {
                    Interview::summarizeProfile();
                    return ['ok' => true];
                }),
                'POST memory fact-delete' => Response::json(['ok' => $this->deleteFact($id)]),
                'POST memory node-delete' => Response::json(['ok' => $this->deleteNode($id)]),

                'GET look' => Response::json(['ui' => Helper::ui($key), 'history' => Helper::uiHistory($key), 'ideas' => Helper::uiIdeas($key), 'site' => Helper::siteHistory($key)]),
                'POST helper' => $this->job('helper', 'Thinking', static fn () => Helper::ask($key, mb_substr(trim((string) ($in['message'] ?? '')), 0, 4000), is_array($in['history'] ?? null) ? $in['history'] : [], (string) ($in['route'] ?? '#/'))),
                'POST look undo' => Response::json(['ui' => Helper::undoUi($key)]),
                'POST look restore' => Response::json(['ui' => Helper::restoreUi($key, $id)]),
                'POST look reset' => Response::json(['ui' => Helper::resetUi($key)]),
                'POST site apply' => $this->job('site', 'Updating the website', static fn () => Helper::applySiteChanges($key, is_array($in['changes'] ?? null) ? $in['changes'] : [])),
                'POST site undo' => Response::json(['undone' => Helper::undoSite($key, (string) ($in['batch'] ?? ''))]),
                'POST settings' => $this->saveSettings($key, $in),
                'POST devices code' => Response::json(['code' => Studio::createPairCode($key, (string) $s['role'])]),
                'POST devices revoke' => Response::json(['ok' => Studio::revokeDevice($key, $id)]),
                'POST push subscribe' => $this->subscribe($s, (string) ($in['endpoint'] ?? '')),
                'POST push unsubscribe' => $this->unsubscribe($key, (string) ($in['endpoint'] ?? '')),
                'POST push test' => Response::json(['result' => Studio::notify($key, 'DeVisIT Studio', 'Notifications work on this device.', '/studio')]),
                'POST logout' => (static function () {
                    Studio::signOut();
                    Response::json(['ok' => true]);
                })(),
                default => Response::json(['error' => 'Not found'], 404),
            };
        } catch (\Throwable $e) {
            error_log('[studio] ' . $e);
            Response::json(['error' => self::message($e)], 500);
        }
    }

    // ---------- reads ----------

    private function home(array $s): array
    {
        $a = Author::current();
        $live = (int) Db::value("SELECT COUNT(*) FROM posts WHERE locale = 'de' AND status = 'published' AND author_name_override = :n", ['n' => $a['name']]);
        $topics = Db::all("SELECT id, title, angle, reason FROM ax_topics WHERE author = :a AND status = 'suggested' AND created_at >= :t ORDER BY id DESC LIMIT 6", ['a' => $a['key'], 't' => gmdate('Y-m-d H:i:s', time() - 21 * 86400)]);
        $openInterview = Db::one("SELECT id, question FROM ax_interview WHERE author = :a AND kind = 'onboarding' AND answer IS NULL ORDER BY id LIMIT 1", ['a' => $a['key']]);
        $k = Knowledge::stats();
        return [
            'author' => ['key' => $a['key'], 'name' => $a['name'], 'first' => $a['first'], 'role' => $a['role'], 'photo' => $a['photo'], 'page' => Env::siteUrl() . '/authors/' . $a['slug']],
            'role' => $s['role'],
            'live' => $live,
            'drafts' => array_map([$this, 'summary'], Pipeline::openDrafts()),
            'topics' => array_map(static fn ($t) => ['id' => (int) $t['id'], 'title' => $t['title'], 'angle' => $t['angle'], 'reason' => $t['reason']], array_reverse($topics)),
            'radar' => $this->openRadar(),
            'interview' => Interview::progress() + ['open' => $openInterview ? ['id' => (int) $openInterview['id'], 'text' => $openInterview['question']] : null],
            'memory' => ['concepts' => $k['nodes'], 'entries' => $k['facts']],
            'jobs' => Studio::runningJobs($a['key']),
            'ui' => Helper::ui($a['key']),
        ];
    }

    private function drafts(): array
    {
        $key = Author::key();
        $briefings = Db::all("SELECT * FROM ax_drafts WHERE author = :a AND status = 'open' AND purpose = 'explainer' ORDER BY id DESC LIMIT 10", ['a' => $key]);
        $published = Db::all("SELECT * FROM ax_drafts WHERE author = :a AND status = 'published' ORDER BY id DESC LIMIT 10", ['a' => $key]);
        return [
            'open' => array_map([$this, 'summary'], Pipeline::openDrafts()),
            'briefings' => array_map([$this, 'summary'], $briefings),
            'published' => array_map([$this, 'summary'], $published),
        ];
    }

    private function summary(array $d): array
    {
        $text = trim(strip_tags((string) $d['content_html']));
        return [
            'id' => (int) $d['id'], 'title' => $d['title'], 'version' => (int) $d['version'], 'status' => $d['status'],
            'purpose' => $d['purpose'], 'category' => $d['category'], 'createdAt' => $d['created_at'],
            'words' => str_word_count($text), 'excerpt' => $d['excerpt'] ?: mb_substr($text, 0, 180),
            'postUrl' => $this->postUrl($d),
        ];
    }

    private function postUrl(array $d): ?string
    {
        if ($d['status'] !== 'published' || !$d['post_id']) {
            return null;
        }
        $post = Db::one('SELECT * FROM posts WHERE id = :id', ['id' => (int) $d['post_id']]);
        return $post ? Publisher::postUrl($post) : null;
    }

    private function ownedDraft(int $id, bool $full = false): array
    {
        $d = Db::one('SELECT * FROM ax_drafts WHERE id = :id AND author = :a', ['id' => $id, 'a' => Author::key()]);
        if (!$d) {
            Response::json(['error' => 'This draft does not exist.'], 404);
        }
        if (!$full) {
            return $d;
        }
        $newer = $d['status'] === 'superseded' && $d['topic_id'] ? Db::value('SELECT id FROM ax_drafts WHERE author = :a AND topic_id = :t AND version > :v ORDER BY version DESC LIMIT 1', ['a' => Author::key(), 't' => (int) $d['topic_id'], 'v' => (int) $d['version']]) : null;
        $ar = null;
        if ($d['status'] === 'published' && $d['post_id']) {
            $en = Db::one('SELECT * FROM posts WHERE id = :id', ['id' => (int) $d['post_id']]);
            $group = $en['translation_group_id'] ?? null;
            $arPost = $group ? Db::one("SELECT * FROM posts WHERE translation_group_id = :g AND locale = 'ar'", ['g' => $group]) : null;
            $ar = $arPost ? Publisher::postUrl($arPost) : null;
        }
        return $this->summary($d) + [
            'html' => $d['content_html'], 'factCheck' => $d['fact_check'], 'linkedin' => $d['linkedin_post'],
            'feedback' => $d['feedback'], 'postId' => $d['post_id'] ? (int) $d['post_id'] : null, 'arUrl' => $ar,
            'previewUrl' => Env::siteUrl() . '/assistant/preview/' . $d['preview_token'], 'newerId' => $newer ? (int) $newer : null,
            'updatesExisting' => $d['post_id'] && $d['status'] === 'open',
        ];
    }

    private function openRadar(): ?array
    {
        $q = Db::one("SELECT i.id, i.question, i.feed_item_id, i.asked_at, f.title, f.url, f.summary, s.name AS source FROM ax_interview i LEFT JOIN ax_feed_items f ON f.id = i.feed_item_id LEFT JOIN ax_sources s ON s.id = f.source_id WHERE i.author = :a AND i.kind = 'radar' AND i.answer IS NULL AND i.asked_at >= :t ORDER BY i.id DESC LIMIT 1", ['a' => Author::key(), 't' => gmdate('Y-m-d H:i:s', time() - 10 * 86400)]);
        if (!$q) {
            return null;
        }
        return ['id' => (int) $q['id'], 'question' => $q['question'], 'itemId' => $q['feed_item_id'] ? (int) $q['feed_item_id'] : null, 'title' => $q['title'], 'url' => $q['url'], 'source' => $q['source'], 'askedAt' => $q['asked_at']];
    }

    private function interview(): array
    {
        $open = Db::one("SELECT id, question, topic FROM ax_interview WHERE author = :a AND kind = 'onboarding' AND answer IS NULL ORDER BY id LIMIT 1", ['a' => Author::key()]);
        $past = Db::all("SELECT id, question, answer, kind, answered_at FROM ax_interview WHERE author = :a AND answer IS NOT NULL ORDER BY id DESC LIMIT 30", ['a' => Author::key()]);
        return [
            'progress' => Interview::progress(),
            'open' => $open ? ['id' => (int) $open['id'], 'text' => $open['question'], 'area' => $open['topic']] : null,
            'history' => array_reverse(array_map(static fn ($r) => ['id' => (int) $r['id'], 'question' => $r['question'], 'answer' => $r['answer'], 'kind' => $r['kind']], $past)),
        ];
    }

    private function memory(): array
    {
        $key = Author::key();
        $profile = Voice::profile();
        $nodes = [];
        foreach (Db::all('SELECT id, name, kind, summary FROM ax_kg_nodes WHERE author = :a', ['a' => $key]) as $n) {
            $nodes[(int) $n['id']] = ['id' => (int) $n['id'], 'name' => $n['name'], 'kind' => $n['kind'], 'summary' => $n['summary'], 'level' => null, 'facts' => []];
        }
        foreach (Db::all('SELECT k.id, k.node_id, k.kind, k.content, k.level, k.source FROM ax_knowledge k JOIN ax_kg_nodes n ON n.id = k.node_id WHERE n.author = :a ORDER BY k.id DESC', ['a' => $key]) as $f) {
            $nid = (int) $f['node_id'];
            if (!isset($nodes[$nid])) {
                continue;
            }
            if ($f['kind'] === 'level') {
                $nodes[$nid]['level'] ??= Knowledge::LEVELS[(int) $f['level']] ?? null;
                continue;
            }
            $nodes[$nid]['facts'][] = ['id' => (int) $f['id'], 'kind' => $f['kind'], 'content' => $f['content'], 'source' => $f['source']];
        }
        $list = array_values($nodes);
        usort($list, static fn ($x, $y) => [count($y['facts']), $x['name']] <=> [count($x['facts']), $y['name']]);
        return [
            'profile' => array_combine(self::PROFILE_KEYS, array_map(static fn ($k) => (string) ($profile[$k] ?? ''), self::PROFILE_KEYS)),
            'nodes' => array_slice($list, 0, 250),
            'counts' => Knowledge::stats() + ['samples' => (int) Db::value('SELECT COUNT(*) FROM ax_samples WHERE author = :a', ['a' => $key])],
            'interview' => Interview::progress(),
        ];
    }

    private function settings(array $s): array
    {
        $key = (string) $s['author'];
        $prefs = Studio::prefs($key);
        return [
            'devices' => array_map(static fn ($d) => ['id' => (int) $d['id'], 'label' => $d['label'], 'lastSeen' => $d['last_seen_at'], 'created' => $d['created_at'], 'current' => (int) $d['id'] === (int) $s['id']], Studio::devices($key)),
            'paused' => (bool) $prefs['paused'],
            'email' => (string) ($prefs['email'] ?? ''),
            'pushKey' => WebPush::publicKey(),
            'telegram' => (bool) count(Bot::members()),
            'role' => $s['role'],
        ];
    }

    private function notice(string $key): array
    {
        $p = Studio::prefs($key);
        return ['title' => $p['notice_title'] ?: 'DeVisIT Studio', 'body' => $p['notice_body'] ?: 'Something new is waiting for you.', 'url' => $p['notice_url'] ?: '/studio'];
    }

    // ---------- actions ----------

    /** Answer now with a job id, then do the slow work; the app polls the job. */
    private function job(string $kind, string $label, callable $work): never
    {
        $key = Author::key();
        $id = Studio::startJob($key, $kind, $label);
        AssistantController::respondAndContinue((string) json_encode(['job' => Studio::job($key, $id)]));
        @set_time_limit(420);
        try {
            Studio::finishJob($id, $work());
        } catch (\Throwable $e) {
            error_log('[studio job ' . $kind . '] ' . $e);
            Studio::finishJob($id, null, self::message($e));
        }
        exit;
    }

    private function writeTopic(int $topicId): never
    {
        if (!Db::value('SELECT id FROM ax_topics WHERE id = :id AND author = :a', ['id' => $topicId, 'a' => Author::key()])) {
            Response::json(['error' => 'Topic not found'], 404);
        }
        $this->job('write', 'Writing the draft (about 1-2 minutes)', static fn () => ['draftId' => (int) Pipeline::writeDraft($topicId)['id']]);
    }

    private function revise(int $id, string $feedback): never
    {
        $d = $this->ownedDraft($id);
        if ($d['status'] !== 'open') {
            Response::json(['error' => 'This version can no longer be changed.'], 409);
        }
        if ($feedback === '') {
            Response::json(['error' => 'Please say what should change.'], 400);
        }
        $this->job('revise', 'Revising the draft (about 1-2 minutes)', static fn () => ['draftId' => (int) Pipeline::reviseDraft($id, mb_substr($feedback, 0, 4000))['id']]);
    }

    private function rewrite(int $id): never
    {
        $d = $this->ownedDraft($id);
        if ($d['status'] !== 'open') {
            Response::json(['error' => 'This version can no longer be changed.'], 409);
        }
        $this->job('revise', 'Rewriting the article', static fn () => ['draftId' => (int) Pipeline::reviseDraft($id, 'Rewrite the article completely: different opening, different structure, same core message.')['id']]);
    }

    private function publish(int $id): never
    {
        $d = $this->ownedDraft($id);
        if ($d['status'] !== 'open' || $d['purpose'] !== 'article') {
            Response::json(['error' => 'This draft can no longer be published.'], 409);
        }
        $this->job('publish', 'Publishing', static function () use ($id) {
            $r = Publisher::publishDraft($id);
            return [
                'draftId' => $id, 'enUrl' => Publisher::postUrl($r['de']), 'enPostId' => (int) $r['de']['id'],
                'arUrl' => $r['ar'] ? Publisher::postUrl($r['ar']) : null, 'arError' => $r['arError'], 'linkedin' => $r['linkedinPost'],
            ];
        });
    }

    private function discard(int $id): never
    {
        $this->ownedDraft($id);
        Db::run("UPDATE ax_drafts SET status = 'discarded' WHERE id = :id AND status = 'open'", ['id' => $id]);
        Response::json(['ok' => true]);
    }

    private function transcribe(): string
    {
        $f = $_FILES['audio'] ?? null;
        if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || ($f['size'] ?? 0) > 20 * 1024 * 1024) {
            throw new \RuntimeException('The recording did not arrive. Please try again.');
        }
        @set_time_limit(180);
        $type = (string) ($f['type'] ?? '');
        $ext = match (true) {
            str_contains($type, 'mp4'), str_contains($type, 'm4a'), str_contains($type, 'aac') => 'm4a',
            str_contains($type, 'ogg') => 'ogg',
            str_contains($type, 'wav') => 'wav',
            str_contains($type, 'mpeg') => 'mp3',
            default => 'webm',
        };
        return Ai::transcribe((string) file_get_contents((string) $f['tmp_name']), "voice.{$ext}");
    }

    private function answer(int $id, string $answer): never
    {
        $q = Db::one('SELECT * FROM ax_interview WHERE id = :id AND author = :a', ['id' => $id, 'a' => Author::key()]);
        if (!$q || $answer === '') {
            Response::json(['error' => $q ? 'Please write or record an answer.' : 'Question not found'], 400);
        }
        // The same question may be waiting in the Telegram chat: it is answered now.
        Db::run("UPDATE ax_chat_state SET mode = 'idle', ref_id = NULL WHERE author = :a AND ref_id = :id", ['a' => Author::key(), 'id' => $id]);
        $this->job('answer', 'Thanks, noting that', static function () use ($id, $answer, $q) {
            Interview::answer($id, mb_substr($answer, 0, 8000));
            return ['kind' => $q['kind'], 'itemId' => $q['feed_item_id'] ? (int) $q['feed_item_id'] : null, 'progress' => Interview::progress()];
        });
    }

    private function skipRadar(int $id): never
    {
        $q = Db::one("SELECT * FROM ax_interview WHERE id = :id AND author = :a AND kind = 'radar'", ['id' => $id, 'a' => Author::key()]);
        if (!$q) {
            Response::json(['error' => 'Question not found'], 404);
        }
        Db::run("UPDATE ax_chat_state SET mode = 'idle', ref_id = NULL WHERE author = :a AND ref_id = :id", ['a' => Author::key(), 'id' => $id]);
        $this->job('answer', 'Noted', static function () use ($id) {
            Interview::answer($id, '(' . Author::first() . ' considers this topic not relevant.)');
            return ['ok' => true];
        });
    }

    private function ownedItem(int $itemId): array
    {
        $item = Db::one('SELECT i.* FROM ax_feed_items i JOIN ax_sources s ON s.id = i.source_id WHERE i.id = :id AND s.author = :a', ['id' => $itemId, 'a' => Author::key()]);
        if (!$item) {
            Response::json(['error' => 'News item not found'], 404);
        }
        return $item;
    }

    private function brief(int $itemId): never
    {
        $this->ownedItem($itemId);
        $this->job('brief', 'Writing a private briefing', static fn () => ['draftId' => (int) Radar::briefing($itemId)['id']]);
    }

    private function articleFromItem(int $itemId): never
    {
        $item = $this->ownedItem($itemId);
        $this->job('write', 'Writing the draft (about 1-2 minutes)', static function () use ($item) {
            $topicId = Db::insert('ax_topics', ['author' => Author::key(), 'title' => $item['title'], 'angle' => Author::first() . "'s view for his readers; use his radar answers and knowledge graph. Source: {$item['url']}", 'keyword' => '', 'reason' => $item['why'] ?? 'Radar', 'status' => 'suggested', 'created_at' => Db::now()]);
            return ['draftId' => (int) Pipeline::writeDraft($topicId)['id']];
        });
    }

    private function addSource(string $url): never
    {
        if (!preg_match('#^https?://[^\s]+$#i', $url)) {
            Response::json(['error' => 'Please paste a full link starting with https://'], 400);
        }
        $this->job('source', 'Reading the link', static fn () => Radar::addFromUrl($url));
    }

    private function sample(string $text): never
    {
        if (mb_strlen($text) < 200) {
            Response::json(['error' => 'Please paste a longer text (at least a few sentences).'], 400);
        }
        $url = preg_match('#https?://\S+#', $text, $u) ? $u[0] : null;
        Voice::addSample('own text', mb_substr($text, 0, 30000), null, $url, gmdate('Y-m-d'));
        Response::json(['ok' => true]);
    }

    private function saveProfile(array $in): never
    {
        $values = [];
        foreach (self::PROFILE_KEYS as $k) {
            if (array_key_exists($k, $in)) {
                $values[$k] = mb_substr(trim((string) $in[$k]), 0, 6000);
            }
        }
        Voice::saveProfile($values);
        Response::json(['ok' => true]);
    }

    private function deleteFact(int $id): bool
    {
        $f = Db::one('SELECT k.id FROM ax_knowledge k JOIN ax_kg_nodes n ON n.id = k.node_id WHERE k.id = :id AND n.author = :a', ['id' => $id, 'a' => Author::key()]);
        if ($f) {
            Db::run('DELETE FROM ax_knowledge WHERE id = :id', ['id' => $id]);
        }
        return (bool) $f;
    }

    private function deleteNode(int $id): bool
    {
        $n = Db::one('SELECT id FROM ax_kg_nodes WHERE id = :id AND author = :a', ['id' => $id, 'a' => Author::key()]);
        if ($n) {
            Db::run('DELETE FROM ax_knowledge WHERE node_id = :id', ['id' => $id]);
            Db::run('DELETE FROM ax_kg_edges WHERE from_id = :a OR to_id = :b', ['a' => $id, 'b' => $id]);
            Db::run('DELETE FROM ax_kg_nodes WHERE id = :id', ['id' => $id]);
        }
        return (bool) $n;
    }

    private function saveSettings(string $key, array $in): never
    {
        $v = [];
        if (array_key_exists('paused', $in)) {
            $v['paused'] = $in['paused'] ? 1 : 0;
        }
        if (array_key_exists('email', $in)) {
            $email = trim((string) $in['email']);
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Response::json(['error' => 'This e-mail address does not look right.'], 400);
            }
            $v['email'] = $email === '' ? null : mb_substr($email, 0, 190);
        }
        Studio::savePrefs($key, $v);
        Response::json(['ok' => true]);
    }

    private function subscribe(array $s, string $endpoint): never
    {
        if (!preg_match('#^https://[^\s]+$#', $endpoint) || strlen($endpoint) > 1000) {
            Response::json(['error' => 'Invalid subscription'], 400);
        }
        $h = sha1($endpoint);
        Db::run('DELETE FROM ax_push_subs WHERE endpoint_hash = :h', ['h' => $h]);
        Db::insert('ax_push_subs', ['session_id' => (int) $s['id'], 'author' => (string) $s['author'], 'endpoint' => $endpoint, 'endpoint_hash' => $h, 'created_at' => Db::now()]);
        Response::json(['ok' => true]);
    }

    private function unsubscribe(string $key, string $endpoint): never
    {
        Db::run('DELETE FROM ax_push_subs WHERE endpoint_hash = :h AND author = :a', ['h' => sha1($endpoint), 'a' => $key]);
        Response::json(['ok' => true]);
    }

    // ---------- helpers ----------

    private static function privateHeaders(): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: private, no-store');
        header('Referrer-Policy: same-origin');
        header('X-Content-Type-Options: nosniff');
    }

    private static function message(\Throwable $e): string
    {
        if ($e instanceof \PDOException) {
            return 'A database error occurred. Please try again.';
        }
        $m = trim($e->getMessage());
        return $m !== '' ? mb_substr($m, 0, 300) : 'Something went wrong. Please try again.';
    }
}
