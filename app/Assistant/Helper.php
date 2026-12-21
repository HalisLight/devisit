<?php
declare(strict_types=1);

namespace App\Assistant;

use App\Support\Sanitizer;

/**
 * The chat behind the Studio's help button. It explains the Studio, changes the author's own
 * Studio look (CSS + layout, versioned, one tap to undo, visible to the other authors as an idea)
 * and proposes text changes for the website pages (applied only after a tap,
 * every change can be undone). It never changes code, images, links or anything else.
 */
final class Helper
{
    public const HOME_SECTIONS = ['hero', 'radar', 'drafts', 'topics', 'interview', 'memory'];
    public const TABS = ['home', 'write', 'radar', 'memory', 'stats'];
    /** Data keys in content blocks that are never text: they stay untouched. */
    private const NOT_TEXT = ['html', 'note', 'variant', 'url', 'href', 'link', 'image', 'images', 'id', 'columns', 'align', 'image_position', 'heading_style', 'badge_image', 'icon', 'logo', 'src', 'style', 'type', 'target', 'button_url', 'cta_url', 'secondary_url', 'email', 'phone'];

    private const STUDIO_GUIDE = <<<'TXT'
What the Studio can do (same assistant as the Telegram bot, data stays on devisit.de):
- Home: radar question of the week, open drafts, topic ideas, interview progress, memory size.
- Write tab: "Suggest topics" gives three ideas; tap one and a draft arrives after 1-2 minutes. Open drafts and briefings are listed there too.
- A draft: read it like the real article. Buttons: Publish (goes live on devisit.de/aktuelles; nothing is published without this tap), Change (write or speak what should change; selecting a passage first quotes it), Rewrite (new attempt, same topic), Discard. "Please check" lists facts to verify. After publishing, the LinkedIn post can be copied with one tap.
- Radar tab: one question per week about current news from the author's sources; answer by text or voice, ask for a private briefing, make an article from it, or mark it not relevant. Sources: add a news site or an article link, remove sources with one tap.
- Memory tab: what the assistant knows (author profile, concepts with stance/experience/level). Everything can be corrected or deleted. The interview (a few questions) and every answer improve it.
- Stats tab: visitors, page views, top pages, countries, where visitors came from, month to date; 7/30/90 days.
- Settings (avatar top right): devices signed in (sign one out), connect another device with a code, notifications on this device, a Monday e-mail, pause weekly questions, your look (undo or restore earlier versions, ideas from the other authors).
- Voice: every text box has a microphone; German or English.
- Install: iPhone Safari: Share -> Add to Home Screen. Android/Chrome: menu -> Install app. Desktop Chrome/Edge: install icon in the address bar.
TXT;

    // ---------- UI versions ----------

    public static function ui(string $author): array
    {
        $v = Db::one('SELECT * FROM ax_ui_versions WHERE author = :a AND active = 1 ORDER BY id DESC LIMIT 1', ['a' => $author]);
        return $v ? self::uiRow($v) : ['id' => null, 'css' => '', 'layout' => self::layout([]), 'note' => 'Standard look'];
    }

    public static function uiHistory(string $author): array
    {
        return array_map([self::class, 'uiRow'], Db::all('SELECT * FROM ax_ui_versions WHERE author = :a ORDER BY id DESC LIMIT 20', ['a' => $author]));
    }

    /** The other authors' current looks, offered as ideas. */
    public static function uiIdeas(string $author): array
    {
        $out = [];
        foreach (Author::keys() as $k) {
            if ($k === $author) {
                continue;
            }
            $v = Db::one('SELECT * FROM ax_ui_versions WHERE author = :a AND active = 1 ORDER BY id DESC LIMIT 1', ['a' => $k]);
            if ($v) {
                $out[] = self::uiRow($v) + ['from' => Author::get($k)['first']];
            }
        }
        return $out;
    }

    public static function saveUi(string $author, string $css, array $layout, string $note): array
    {
        Db::run('UPDATE ax_ui_versions SET active = 0 WHERE author = :a', ['a' => $author]);
        $id = Db::insert('ax_ui_versions', ['author' => $author, 'css' => self::cleanCss($css), 'layout' => json_encode(self::layout($layout)), 'note' => mb_substr($note, 0, 300), 'active' => 1, 'created_at' => Db::now()]);
        return self::uiRow(Db::one('SELECT * FROM ax_ui_versions WHERE id = :id', ['id' => $id]));
    }

    /** One step back: the version before the active one (or the standard look). */
    public static function undoUi(string $author): array
    {
        $cur = Db::one('SELECT * FROM ax_ui_versions WHERE author = :a AND active = 1 ORDER BY id DESC LIMIT 1', ['a' => $author]);
        if (!$cur) {
            return self::ui($author);
        }
        Db::run('UPDATE ax_ui_versions SET active = 0 WHERE author = :a', ['a' => $author]);
        $prev = Db::one('SELECT * FROM ax_ui_versions WHERE author = :a AND id < :id ORDER BY id DESC LIMIT 1', ['a' => $author, 'id' => (int) $cur['id']]);
        if ($prev) {
            Db::update('ax_ui_versions', ['active' => 1], 'id = :id', ['id' => (int) $prev['id']]);
        }
        return self::ui($author);
    }

    public static function restoreUi(string $author, int $id): array
    {
        $v = Db::one('SELECT * FROM ax_ui_versions WHERE id = :id', ['id' => $id]);
        if (!$v) {
            throw new \RuntimeException('This version does not exist.');
        }
        if ($v['author'] !== $author) {
            // An idea from another author: copied as a new version of one's own.
            return self::saveUi($author, (string) $v['css'], json_decode((string) $v['layout'], true) ?: [], 'Idea from ' . (Author::get((string) $v['author'])['first'] ?? 'a colleague') . ': ' . $v['note']);
        }
        Db::run('UPDATE ax_ui_versions SET active = 0 WHERE author = :a', ['a' => $author]);
        Db::update('ax_ui_versions', ['active' => 1], 'id = :id', ['id' => $id]);
        return self::ui($author);
    }

    public static function resetUi(string $author): array
    {
        Db::run('UPDATE ax_ui_versions SET active = 0 WHERE author = :a', ['a' => $author]);
        return self::ui($author);
    }

    private static function uiRow(array $v): array
    {
        return ['id' => (int) $v['id'], 'css' => (string) $v['css'], 'layout' => self::layout(json_decode((string) $v['layout'], true) ?: []), 'note' => $v['note'], 'active' => (bool) $v['active'], 'createdAt' => $v['created_at']];
    }

    private static function layout(array $l): array
    {
        $order = array_values(array_filter((array) ($l['order'] ?? []), static fn ($s) => in_array($s, self::HOME_SECTIONS, true)));
        foreach (self::HOME_SECTIONS as $s) {
            if (!in_array($s, $order, true)) {
                $order[] = $s;
            }
        }
        return [
            'order' => $order,
            'hidden' => array_values(array_intersect((array) ($l['hidden'] ?? []), self::HOME_SECTIONS)),
            'startTab' => in_array($l['startTab'] ?? '', self::TABS, true) ? $l['startTab'] : 'home',
            'textSize' => in_array($l['textSize'] ?? '', ['s', 'm', 'l', 'xl'], true) ? $l['textSize'] : 'm',
            'dark' => (bool) ($l['dark'] ?? false),
        ];
    }

    /** Only styling: no external loads, no scripts, no breaking out of the style element. */
    public static function cleanCss(string $css): string
    {
        $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);
        $css = (string) preg_replace('#@import[^;]*;?|url\s*\([^)]*\)|image-set\s*\(|expression\s*\(|behavior\s*:|-moz-binding|javascript:#i', '', $css);
        $css = str_replace(['<', '\\3c', '\\3C'], '', $css);
        return mb_substr(trim($css), 0, 20000);
    }

    // ---------- website texts ----------

    /** Text fields of the English pages, as "b<id>.<path>" => value. */
    public static function siteTexts(): array
    {
        $out = [];
        $rows = Db::all("SELECT b.id, b.data, p.slug, p.title FROM content_blocks b JOIN pages p ON p.id = b.owner_id WHERE b.owner_type = 'page' AND p.locale = 'de' AND p.status = 'published' AND b.visible = 1 ORDER BY p.id, b.position");
        foreach ($rows as $r) {
            $data = json_decode((string) $r['data'], true);
            if (!is_array($data)) {
                continue;
            }
            foreach (self::textLeaves($data) as $path => $value) {
                $out[] = ['page' => $r['slug'], 'block' => (int) $r['id'], 'path' => $path, 'value' => $value];
            }
        }
        return $out;
    }

    private static function textLeaves(array $data, string $prefix = ''): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            if (is_string($k) && in_array(strtolower($k), self::NOT_TEXT, true)) {
                continue;
            }
            $path = $prefix === '' ? (string) $k : "{$prefix}.{$k}";
            if (is_array($v)) {
                $out += self::textLeaves($v, $path);
            } elseif (is_string($v) && trim($v) !== '' && !preg_match('#^(https?:|/|\#|mailto:|tel:)#', $v) && !preg_match('/^[\d.\s%+-]*$/', $v)) {
                $out[$path] = $v;
            }
        }
        return $out;
    }

    private static function &leaf(array &$data, string $path): mixed
    {
        $ref = &$data;
        foreach (explode('.', $path) as $p) {
            $key = ctype_digit($p) ? (int) $p : $p;
            if (!is_array($ref) || !array_key_exists($key, $ref)) {
                $null = null;
                return $null;
            }
            $ref = &$ref[$key];
        }
        return $ref;
    }

    /**
     * Check and describe proposed changes (nothing is written).
     * @param array<int, array{block:int, path:string, value:string}> $changes
     */
    public static function checkSiteChanges(array $changes): array
    {
        $out = [];
        foreach (array_slice($changes, 0, 25) as $c) {
            $b = Db::one("SELECT b.*, p.slug, p.locale FROM content_blocks b JOIN pages p ON p.id = b.owner_id WHERE b.id = :id AND b.owner_type = 'page'", ['id' => (int) ($c['block'] ?? 0)]);
            if (!$b || $b['locale'] !== 'de') {
                continue;
            }
            $data = json_decode((string) $b['data'], true) ?: [];
            $texts = self::textLeaves($data);
            $path = (string) ($c['path'] ?? '');
            if (!isset($texts[$path])) {
                continue;
            }
            $old = $texts[$path];
            $new = self::cleanValue($old, (string) ($c['value'] ?? ''));
            if ($new === '' || $new === $old) {
                continue;
            }
            $out[] = ['block' => (int) $b['id'], 'path' => $path, 'page' => $b['slug'], 'old' => $old, 'new' => $new];
        }
        return $out;
    }

    private static function cleanValue(string $old, string $new): string
    {
        $new = trim($new);
        return $old !== strip_tags($old) ? Sanitizer::richText($new) : trim(strip_tags($new));
    }

    /** Write checked changes (English, then the Arabic counterparts) as one undoable batch. */
    public static function applySiteChanges(string $author, array $changes): array
    {
        $changes = self::checkSiteChanges($changes);
        if (!$changes) {
            throw new \RuntimeException('Nothing to change (the texts may have changed in the meantime).');
        }
        $batch = bin2hex(random_bytes(6));
        $touched = [];
        foreach ($changes as $c) {
            $touched[$c['block']][] = $c;
        }
        // Arabic: the block at the same position on the page's Arabic translation.
        $arJobs = [];
        foreach ($touched as $blockId => $list) {
            $b = Db::one('SELECT b.*, p.translation_group_id g FROM content_blocks b JOIN pages p ON p.id = b.owner_id WHERE b.id = :id', ['id' => $blockId]);
            self::writeBlock($author, $batch, $b, $list);
            $ar = $b['g'] ? Db::one("SELECT b.* FROM content_blocks b JOIN pages p ON p.id = b.owner_id WHERE b.owner_type = 'page' AND p.translation_group_id = :g AND p.locale = 'ar' AND b.position = :pos AND b.type = :t", ['g' => $b['g'], 'pos' => (int) $b['position'], 't' => $b['type']]) : null;
            if ($ar) {
                $arJobs[] = [$ar, $list];
            }
        }
        $arDone = 0;
        $arError = null;
        if ($arJobs) {
            try {
                $items = [];
                foreach ($arJobs as $j => [$ar, $list]) {
                    foreach ($list as $i => $c) {
                        $items[] = ['key' => "{$j}.{$i}", 'text' => $c['new']];
                    }
                }
                $tr = Ai::ask('You translate website copy of DeVisIT from German into Modern Standard Arabic for decision makers. Keep HTML tags exactly, keep brand names in Latin script. Natural, professional, not literal.', 'Translate each item. Return every key unchanged.' . "\n\n" . json_encode($items, JSON_UNESCAPED_UNICODE), Ai::obj([
                    'items' => Ai::arr(Ai::obj(['key' => Ai::str(), 'text' => Ai::str()])),
                ]), 'medium', 8000);
                $byKey = array_column($tr['items'], 'text', 'key');
                foreach ($arJobs as $j => [$ar, $list]) {
                    $arList = [];
                    $arData = json_decode((string) $ar['data'], true) ?: [];
                    $arTexts = self::textLeaves($arData);
                    foreach ($list as $i => $c) {
                        if (isset($byKey["{$j}.{$i}"], $arTexts[$c['path']])) {
                            $arList[] = ['path' => $c['path'], 'new' => self::cleanValue($arTexts[$c['path']], $byKey["{$j}.{$i}"])];
                        }
                    }
                    if ($arList) {
                        self::writeBlock($author, $batch, $ar, $arList);
                        $arDone += count($arList);
                    }
                }
            } catch (\Throwable $e) {
                $arError = $e->getMessage();
            }
        }
        $pages = array_values(array_unique(array_column($changes, 'page')));
        return ['batch' => $batch, 'changed' => count($changes), 'arabic' => $arDone, 'arError' => $arError,
            'urls' => array_map(static fn ($s) => Env::siteUrl() . \App\Core\Url::page($s), $pages)];
    }

    private static function writeBlock(string $author, string $batch, array $b, array $list): void
    {
        $data = json_decode((string) $b['data'], true) ?: [];
        foreach ($list as $c) {
            $ref = &self::leaf($data, $c['path']);
            if (is_string($ref)) {
                $ref = $c['new'];
            }
            unset($ref);
        }
        Db::insert('ax_site_revisions', ['author' => $author, 'batch' => $batch, 'block_id' => (int) $b['id'], 'old_data' => $b['data'], 'new_data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'created_at' => Db::now(), 'undone' => 0]);
        Db::run('UPDATE content_blocks SET data = :d, updated_at = :n WHERE id = :id', ['d' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'n' => Db::now(), 'id' => (int) $b['id']]);
    }

    /** Put the blocks of a batch back as they were before it. */
    public static function undoSite(string $author, string $batch): int
    {
        $rows = Db::all('SELECT * FROM ax_site_revisions WHERE batch = :b AND author = :a AND undone = 0 ORDER BY id DESC', ['b' => $batch, 'a' => $author]);
        foreach ($rows as $r) {
            Db::run('UPDATE content_blocks SET data = :d, updated_at = :n WHERE id = :id', ['d' => $r['old_data'], 'n' => Db::now(), 'id' => (int) $r['block_id']]);
            Db::update('ax_site_revisions', ['undone' => 1], 'id = :id', ['id' => (int) $r['id']]);
        }
        return count($rows);
    }

    public static function siteHistory(string $author): array
    {
        $out = [];
        foreach (Db::all('SELECT batch, MIN(created_at) t, COUNT(*) n, MAX(undone) u FROM ax_site_revisions WHERE author = :a GROUP BY batch ORDER BY t DESC LIMIT 15', ['a' => $author]) as $r) {
            $out[] = ['batch' => $r['batch'], 'at' => $r['t'], 'blocks' => (int) $r['n'], 'undone' => (bool) $r['u']];
        }
        return $out;
    }

    // ---------- the chat ----------

    /**
     * @param array<int, array{role:string, text:string}> $history the conversation so far (client-side)
     */
    public static function ask(string $author, string $message, array $history, string $route): array
    {
        $a = Author::get($author);
        $ui = self::ui($author);
        $texts = self::siteTexts();
        $siteList = implode("\n", array_map(static fn ($t) => "[{$t['page']}] b{$t['block']}.{$t['path']} = " . str_replace("\n", ' ', $t['value']), $texts));
        $css = (string) @file_get_contents(dirname(__DIR__, 2) . '/public/assets/studio/studio.css');
        $convo = implode("\n", array_map(static fn ($h) => (($h['role'] ?? '') === 'me' ? 'Author' : 'Assistant') . ': ' . mb_substr((string) ($h['text'] ?? ''), 0, 1500), array_slice($history, -10)));

        $system = implode("\n\n", [
            "You are the built-in helper of DeVisIT Studio, talking with {$a['name']} ({$a['role']}). Answer in the language he writes in (German or English). Short, friendly, concrete; no markdown headings, at most a few short lines or a short list.",
            self::STUDIO_GUIDE,
            "You can do three things besides explaining:\n"
            . "1. action \"ui\": change HIS OWN Studio look. Only he sees it; it is saved as a version he can undo with one tap; the other authors may see it as an idea. Give the COMPLETE new custom CSS (it replaces the current custom CSS, so keep what should stay) and the complete layout. CSS rules: only styling of the Studio's classes and CSS variables (see the stylesheet); no url(), no @import, no fonts from the web. Prefer overriding CSS variables (e.g. :root{--gold:...}) and specific classes. Layout: order of home sections " . implode(', ', self::HOME_SECTIONS) . "; hidden sections; startTab one of " . implode(', ', self::TABS) . "; textSize s/m/l/xl; dark true/false (dark mode).\n"
            . "2. action \"site\": propose changes to TEXTS of the public website pages (not articles, not images, links, layout or code). Use only the field ids from the list (block number and path), give the full new value for each changed field, keep HTML tags if the old value had them. The changes are only shown as a proposal; he must tap Apply. The Arabic pages are updated automatically. If a request is about something that is not a text (images, colours of the website, new sections, code), say that this needs the web developer and offer to phrase the request.\n"
            . "3. action \"navigate\": take him to a Studio screen (route like #/write, #/radar, #/memory, #/stats, #/settings, #/sources, #/interview).\n"
            . 'Otherwise action "none". Never claim to have done something you did not return as an action. Unused fields: empty string or empty list.',
            "His current custom look:\nLayout: " . json_encode($ui['layout']) . "\nCSS:\n" . ($ui['css'] ?: '(none)'),
            "Studio stylesheet (class reference):\n" . $css,
            "Website text fields (English pages):\n" . $siteList,
        ]);
        $user = ($convo !== '' ? "Conversation so far:\n{$convo}\n\n" : '') . "He is on screen {$route}.\nHis message: {$message}";

        $r = Ai::ask($system, $user, Ai::obj([
            'reply' => Ai::str('What to tell him'),
            'action' => Ai::enum(['none', 'ui', 'site', 'navigate']),
            'route' => Ai::str('For navigate'),
            'ui_css' => Ai::str('For ui: the complete custom CSS'),
            'ui_order' => Ai::arr(Ai::enum(self::HOME_SECTIONS)),
            'ui_hidden' => Ai::arr(Ai::enum(self::HOME_SECTIONS)),
            'ui_start_tab' => Ai::enum(self::TABS),
            'ui_text_size' => Ai::enum(['s', 'm', 'l', 'xl']),
            'ui_dark' => ['type' => 'boolean'],
            'ui_note' => Ai::str('For ui: 3-8 words naming the change, e.g. "Larger text, gold buttons"'),
            'site_changes' => Ai::arr(Ai::obj(['block' => Ai::int(), 'path' => Ai::str(), 'value' => Ai::str()])),
        ]), 'medium', 12000);

        $out = ['reply' => $r['reply'], 'action' => $r['action']];
        if ($r['action'] === 'ui') {
            $out['ui'] = self::saveUi($author, $r['ui_css'], ['order' => $r['ui_order'], 'hidden' => $r['ui_hidden'], 'startTab' => $r['ui_start_tab'], 'textSize' => $r['ui_text_size'], 'dark' => $r['ui_dark']], $r['ui_note'] ?: 'Custom look');
        } elseif ($r['action'] === 'site') {
            $out['changes'] = self::checkSiteChanges($r['site_changes']);
            if (!$out['changes']) {
                $out['action'] = 'none';
            }
        } elseif ($r['action'] === 'navigate') {
            $out['route'] = preg_match('~^#/[a-z/0-9-]*$~', $r['route']) ? $r['route'] : '#/';
        }
        return $out;
    }
}
