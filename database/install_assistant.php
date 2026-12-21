<?php
declare(strict_types=1);

/**
 * Creates the editorial assistant's tables (prefix ax_) and seeds style samples and radar
 * sources. Safe to run again: CREATE TABLE IF NOT EXISTS, seeds skip existing rows.
 *
 *   php database/install_assistant.php
 */

require __DIR__ . '/../bootstrap.php';

use App\Assistant\Author;
use App\Assistant\Env;
use App\Assistant\Radar;
use App\Assistant\Voice;
use App\Core\Database;

$config = require __DIR__ . '/../config/config.php';
$pdo = Database::connect($config);
Env::boot($config, $pdo);
$mysql = !Database::isSqlite();

$id = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
$text = $mysql ? 'MEDIUMTEXT' : 'TEXT';
$tail = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

$tables = [
    "ax_users (id {$id}, author VARCHAR(20) NOT NULL, telegram_id BIGINT NOT NULL, chat_id BIGINT NOT NULL, name VARCHAR(120) NULL, role VARCHAR(10) NOT NULL DEFAULT 'author', paused INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, UNIQUE (author, telegram_id))",
    "ax_link_codes (code VARCHAR(32) NOT NULL PRIMARY KEY, author VARCHAR(20) NOT NULL, role VARCHAR(10) NOT NULL, expires_at DATETIME NOT NULL, used_by BIGINT NULL)",
    "ax_chat_state (author VARCHAR(20) NOT NULL, chat_id BIGINT NOT NULL, mode VARCHAR(20) NOT NULL DEFAULT 'idle', ref_id INT NULL, PRIMARY KEY (author, chat_id))",
    "ax_updates (author VARCHAR(20) NOT NULL, update_id BIGINT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (author, update_id))",
    "ax_topics (id {$id}, author VARCHAR(20) NOT NULL, title VARCHAR(500) NOT NULL, angle {$text} NULL, keyword VARCHAR(255) NULL, reason {$text} NULL, status VARCHAR(20) NOT NULL DEFAULT 'suggested', created_at DATETIME NOT NULL)",
    "ax_drafts (id {$id}, author VARCHAR(20) NOT NULL, topic_id INT NULL, post_id INT NULL, feed_item_id INT NULL, purpose VARCHAR(20) NOT NULL DEFAULT 'article', version INT NOT NULL DEFAULT 1, status VARCHAR(20) NOT NULL DEFAULT 'open', title VARCHAR(500) NOT NULL, meta_title VARCHAR(255) NULL, meta_description VARCHAR(500) NULL, excerpt {$text} NULL, keyword VARCHAR(255) NULL, category VARCHAR(120) NULL, content_html {$text} NOT NULL, linkedin_post {$text} NULL, feedback {$text} NULL, fact_check {$text} NULL, preview_token VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, UNIQUE (preview_token))",
    "ax_interview (id {$id}, author VARCHAR(20) NOT NULL, question {$text} NOT NULL, topic VARCHAR(40) NULL, kind VARCHAR(20) NOT NULL DEFAULT 'onboarding', feed_item_id INT NULL, channel VARCHAR(20) NULL, answer {$text} NULL, asked_at DATETIME NOT NULL, answered_at DATETIME NULL)",
    "ax_profile (author VARCHAR(20) NOT NULL, k VARCHAR(40) NOT NULL, v {$text} NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (author, k))",
    "ax_samples (id {$id}, author VARCHAR(20) NOT NULL, source VARCHAR(40) NOT NULL, title VARCHAR(500) NULL, url VARCHAR(1000) NULL, hash CHAR(40) NOT NULL, body {$text} NOT NULL, published_label VARCHAR(40) NULL, created_at DATETIME NOT NULL, UNIQUE (hash))",
    "ax_kg_nodes (id {$id}, author VARCHAR(20) NOT NULL, name VARCHAR(190) NOT NULL, kind VARCHAR(20) NOT NULL, summary {$text} NULL, UNIQUE (author, name))",
    "ax_kg_edges (from_id INT NOT NULL, to_id INT NOT NULL, relation VARCHAR(120) NOT NULL, PRIMARY KEY (from_id, to_id, relation))",
    "ax_knowledge (id {$id}, node_id INT NOT NULL, kind VARCHAR(20) NOT NULL, content {$text} NOT NULL, level INT NULL, source VARCHAR(20) NOT NULL, source_ref INT NULL, created_at DATETIME NOT NULL)",
    "ax_sources (id {$id}, author VARCHAR(20) NOT NULL, name VARCHAR(190) NOT NULL, url VARCHAR(1000) NOT NULL, url_hash CHAR(40) NOT NULL, kind VARCHAR(10) NOT NULL DEFAULT 'rss', category VARCHAR(20) NOT NULL DEFAULT 'news', active INT NOT NULL DEFAULT 1, last_fetched_at DATETIME NULL, last_error VARCHAR(500) NULL, UNIQUE (url_hash))",
    "ax_feed_items (id {$id}, source_id INT NOT NULL, guid_hash CHAR(40) NOT NULL, title VARCHAR(500) NOT NULL, url VARCHAR(1000) NULL, summary {$text} NULL, published_at DATETIME NULL, relevance INT NULL, why {$text} NULL, nodes {$text} NULL, status VARCHAR(20) NOT NULL DEFAULT 'new', created_at DATETIME NOT NULL, UNIQUE (guid_hash))",
    "ax_seo_clusters (id VARCHAR(60) NOT NULL PRIMARY KEY, owner VARCHAR(190) NULL, intent {$text} NOT NULL, queries {$text} NOT NULL, action VARCHAR(10) NOT NULL, brief {$text} NULL, updated_at DATETIME NOT NULL)",
    "ax_pageviews (id {$id}, ts DATETIME NOT NULL, path VARCHAR(255) NOT NULL, locale VARCHAR(5) NOT NULL, country CHAR(2) NULL, referrer VARCHAR(120) NULL, visitor CHAR(16) NOT NULL, mobile INT NOT NULL DEFAULT 0)",
    "ax_meta (k VARCHAR(60) NOT NULL PRIMARY KEY, v {$text} NOT NULL)",
    // Studio (web app): devices, invite and pairing codes, background jobs, push, preferences.
    "ax_studio_sessions (id {$id}, author VARCHAR(20) NOT NULL, role VARCHAR(10) NOT NULL DEFAULT 'author', token_hash CHAR(64) NOT NULL, label VARCHAR(190) NULL, created_at DATETIME NOT NULL, last_seen_at DATETIME NOT NULL, revoked INT NOT NULL DEFAULT 0, UNIQUE (token_hash))",
    "ax_studio_codes (code_hash CHAR(64) NOT NULL PRIMARY KEY, author VARCHAR(20) NOT NULL, role VARCHAR(10) NOT NULL, kind VARCHAR(10) NOT NULL, expires_at DATETIME NOT NULL, used_at DATETIME NULL)",
    "ax_studio_prefs (author VARCHAR(20) NOT NULL PRIMARY KEY, paused INT NOT NULL DEFAULT 0, email VARCHAR(190) NULL, notice_title VARCHAR(190) NULL, notice_body {$text} NULL, notice_url VARCHAR(255) NULL, notice_at DATETIME NULL, updated_at DATETIME NULL)",
    "ax_jobs (id {$id}, author VARCHAR(20) NOT NULL, kind VARCHAR(20) NOT NULL, label VARCHAR(190) NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'running', result {$text} NULL, error VARCHAR(500) NULL, created_at DATETIME NOT NULL, finished_at DATETIME NULL)",
    "ax_ui_versions (id {$id}, author VARCHAR(20) NOT NULL, css {$text} NOT NULL, layout {$text} NOT NULL, note VARCHAR(300) NULL, active INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL)",
    "ax_site_revisions (id {$id}, author VARCHAR(20) NOT NULL, batch VARCHAR(20) NOT NULL, block_id INT NOT NULL, old_data {$text} NOT NULL, new_data {$text} NOT NULL, created_at DATETIME NOT NULL, undone INT NOT NULL DEFAULT 0)",
    "ax_push_subs (id {$id}, session_id INT NOT NULL, author VARCHAR(20) NOT NULL, endpoint VARCHAR(1000) NOT NULL, endpoint_hash CHAR(40) NOT NULL, created_at DATETIME NOT NULL, UNIQUE (endpoint_hash))",
];
foreach ($tables as $t) {
    $pdo->exec('CREATE TABLE IF NOT EXISTS ' . $t . $tail);
}
// Access links can sign in several devices (added 2026-12-15).
try {
    $pdo->exec('ALTER TABLE ax_studio_codes ADD COLUMN uses INT NOT NULL DEFAULT 0');
} catch (\Throwable $e) {
    // column exists
}
$indexes = [
    ['ax_pageviews', 'idx_ax_pageviews_ts', 'ts'],
    ['ax_drafts', 'idx_ax_drafts_author_status', 'author, status'],
    ['ax_interview', 'idx_ax_interview_author_kind', 'author, kind'],
    ['ax_feed_items', 'idx_ax_feed_items_status', 'source_id, status'],
];
foreach ($indexes as [$table, $name, $cols]) {
    try {
        $pdo->exec($mysql ? "CREATE INDEX {$name} ON {$table} ({$cols})" : "CREATE INDEX IF NOT EXISTS {$name} ON {$table} ({$cols})");
    } catch (\PDOException) {
        // MySQL has no IF NOT EXISTS for indexes: it already exists.
    }
}
echo "Tables ready.\n";

// Seed: own texts as style samples (database/assistant/voice-<author>.md, posts separated by "### <age>").
foreach (Author::keys() as $key) {
    Author::use($key);
    $file = __DIR__ . "/assistant/voice-{$key}.md";
    $added = 0;
    if (is_file($file)) {
        $raw = preg_replace('/<!--.*?-->/s', '', (string) file_get_contents($file));
        foreach (preg_split('/^### /m', $raw) as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }
            [$label, $body] = array_pad(explode("\n", $chunk, 2), 2, '');
            if (trim($body) !== '' && Voice::addSample('linkedin', trim($body), null, null, trim($label) . ' before 2026-12-15')) {
                $added++;
            }
        }
    }
    Radar::seedSources();
    echo "{$key}: {$added} style samples added, radar sources seeded.\n";
}
