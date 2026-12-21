<?php
declare(strict_types=1);

/**
 * Seeds the CMS with the DeVisIT website (design v3): the six pages from database/seed/*.html,
 * the news archive page, site settings and the "Aktuelles" section on the home page.
 *
 * Each page's <main> is split into its top-level <section>s; every section becomes one
 * "HTML section" block (editable in Admin > Pages), so the design stays exactly as built.
 * Title, description, Open Graph texts and the page's JSON-LD graph are carried over.
 *
 * Re-runnable: existing pages are skipped. Pass --force to rebuild the six pages from
 * the seed files (their blocks and SEO data are replaced; news articles are not touched).
 *
 * Usage: php database/seed_devisit.php [--force]
 */

require __DIR__ . '/../bootstrap.php';

use App\Core\Database;
use App\Models\Page;
use App\Models\SeoMeta;
use App\Models\Setting;

$config = require __DIR__ . '/../config/config.php';
$pdo = Database::connect($config);
$force = in_array('--force', $argv, true);

$pageModel = new Page($pdo);
$seoModel = new SeoMeta($pdo);
$settings = new Setting($pdo);
$now = gmdate('Y-m-d H:i:s');

/** Pages of the site: slug => [seed file, admin title]. */
$pages = [
    'home' => ['index.html', 'Start'],
    'leistungen' => ['leistungen.html', 'Leistungen'],
    'unternehmen' => ['unternehmen.html', 'Unternehmen'],
    'kontakt' => ['kontakt.html', 'Kontakt'],
    'impressum' => ['impressum.html', 'Impressum'],
    'datenschutz' => ['datenschutz.html', 'Datenschutz'],
];

function meta(string $html, string $attr, string $name): ?string
{
    $re = '#<meta\s+' . $attr . '="' . preg_quote($name, '#') . '"\s+content="([^"]*)"#u';
    return preg_match($re, $html, $m) ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : null;
}

/** Relative links of the static site -> root-relative, so they also work under /aktuelles/... */
function rootRelative(string $html): string
{
    $html = preg_replace('#(href|src)="index\.html(\#[^"]*)?"#', '$1="/$2"', $html) ?? $html;
    $html = preg_replace('#(href|src)="([a-z0-9-]+\.html)(\#[^"]*)?"#', '$1="/$2$3"', $html) ?? $html;
    return preg_replace('#(href|src)="assets/#', '$1="/assets/', $html) ?? $html;
}

/** Splits the inner HTML of <main> into its top-level sections (4-space indented in the seed files). */
function sections(string $html): array
{
    if (!preg_match('#<main id="main">\s*(.*?)\s*</main>#s', $html, $m)) {
        throw new RuntimeException('No <main> found');
    }
    $parts = preg_split('#(?=^    <section\b)#m', $m[1], -1, PREG_SPLIT_NO_EMPTY);
    $out = [];
    foreach ($parts as $part) {
        $part = rtrim($part);
        if ($part === '') {
            continue;
        }
        // Admin label: the section's heading id or first class.
        $note = preg_match('#aria-labelledby="([^"]+)"#', $part, $a) ? $a[1]
            : (preg_match('#<section class="([^"]+)"#', $part, $c) ? $c[1] : 'section');
        $out[] = ['note' => $note, 'html' => '    ' . ltrim(rootRelative($part)) . "\n"];
    }
    return $out;
}

function addBlock(PDO $pdo, int $pageId, string $type, array $data, int $position): void
{
    $now = gmdate('Y-m-d H:i:s');
    $pdo->prepare(
        'INSERT INTO content_blocks (owner_type, owner_id, type, position, data, visible, created_at, updated_at)
         VALUES (:t, :o, :type, :p, :d, 1, :c, :u)'
    )->execute([
        't' => 'page', 'o' => $pageId, 'type' => $type, 'p' => $position,
        'd' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'c' => $now, 'u' => $now,
    ]);
}

foreach ($pages as $slug => [$file, $title]) {
    $html = file_get_contents(__DIR__ . '/seed/' . $file);
    if ($html === false) {
        fwrite(STDERR, "Missing seed file {$file}\n");
        exit(1);
    }
    $existing = $pageModel->findBySlug($slug, 'de');
    if ($existing && !$force) {
        echo "skip  {$slug} (exists; use --force to rebuild)\n";
        continue;
    }
    if ($existing) {
        $pageId = (int) $existing['id'];
        $pdo->prepare("DELETE FROM content_blocks WHERE owner_type = 'page' AND owner_id = :id")->execute(['id' => $pageId]);
    } else {
        $pageId = $pageModel->create([
            'slug' => $slug, 'title' => $title, 'template' => 'default', 'status' => 'published',
            'locale' => 'de', 'is_system' => 1, 'published_at' => $now,
        ]);
    }

    $position = 0;
    foreach (sections($html) as $section) {
        addBlock($pdo, $pageId, 'html_section', $section, $position++);
    }
    // Home: the newest articles, directly above the footer (hidden until the first article exists).
    if ($slug === 'home') {
        addBlock($pdo, $pageId, 'latest_posts', [
            'heading' => 'Aktuelles',
            'intro' => 'Einordnungen, Praxiswissen und Neuigkeiten rund um die digitale Transformation.',
            'button_label' => 'Alle anzeigen',
            'variant' => 'paper',
        ], $position++);
    }

    $jsonld = preg_match('#<script type="application/ld\+json">\s*(.*?)\s*</script>#s', $html, $j) ? trim($j[1]) : null;
    $seoModel->save('page', $pageId, [
        'meta_title' => preg_match('#<title>(.*?)</title>#s', $html, $t) ? html_entity_decode(trim($t[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8') : $title,
        'meta_description' => meta($html, 'name', 'description'),
        'og_title' => meta($html, 'property', 'og:title'),
        'og_description' => meta($html, 'property', 'og:description'),
        'robots_index' => meta($html, 'name', 'robots') !== null && str_contains((string) meta($html, 'name', 'robots'), 'noindex') ? 0 : 1,
        'robots_follow' => 1,
        'schema_enabled' => 1,
        'custom_jsonld' => $jsonld,
    ]);
    echo ($existing ? 'reset ' : 'add   ') . "{$slug}: {$position} blocks\n";
}

// News archive: a page row only for its title and SEO texts (the list itself is generated).
if (!$pageModel->findBySlug('aktuelles', 'de')) {
    $id = $pageModel->create([
        'slug' => 'aktuelles', 'title' => 'Aktuelles', 'template' => 'default', 'status' => 'published',
        'locale' => 'de', 'is_system' => 1, 'published_at' => $now,
    ]);
    $seoModel->save('page', $id, [
        'meta_title' => 'Aktuelles – Digitale Transformation im Mittelstand | DeVisIT',
        'meta_description' => 'Beiträge von DeVisIT aus Dortmund: Einordnungen, Praxiswissen und Neuigkeiten zu Digitalisierungsstrategie, Prozessen, Organisation und Technologie.',
        'robots_index' => 1, 'robots_follow' => 1, 'schema_enabled' => 1,
    ]);
    echo "add   aktuelles (archive)\n";
}

$company = [
    'name' => 'DeVisIT',
    'legal_name' => 'DeVisIT Consulting & Solutions GmbH',
    'slogan' => 'Für Ihre digitale Zukunft.',
    'email' => 'info@devisit.de',
    'phone' => '+49 151 14323613',
    'location' => 'Stangefolstr. 14, 44141 Dortmund',
    'social_links' => [],
    'logo_url' => '/assets/img/logo-devisit.png',
];
$defaults = [
    'company_info' => $company,
    'logo_url' => '/assets/img/logo-devisit.png',
    'favicon_url' => '/assets/img/puzzle-logo.svg',
    'default_seo' => [
        'meta_description' => 'DeVisIT Consulting & Solutions GmbH aus Dortmund begleitet Unternehmen ganzheitlich durch die digitale Transformation.',
        'og_image_url' => '/assets/img/logo-devisit.png',
    ],
    'contact_details' => ['email' => $company['email'], 'phone' => $company['phone'], 'location' => $company['location']],
];
$current = $settings->allForLocale('de');
foreach ($defaults as $key => $value) {
    if ($force || !array_key_exists($key, $current)) {
        $settings->set($key, $value, 'all');
    }
}
echo "settings ok\n";
