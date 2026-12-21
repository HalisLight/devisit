-- DeVisIT CMS database schema
-- Written to be portable between SQLite (local dev) and MySQL/MariaDB (production).
-- Notes on portability:
--   * INTEGER PRIMARY KEY AUTOINCREMENT (SQLite) <-> INT AUTO_INCREMENT PRIMARY KEY (MySQL).
--     The install script (database/install.php) rewrites this token per-driver.
--   * BOOLEAN stored as INTEGER 0/1 (works identically on both engines).
--   * All JSON columns are stored as TEXT and encoded/decoded in PHP (json_encode/json_decode)
--     rather than relying on native JSON column types, so SQLite and MySQL 5.7/8 both work.
--   * `locale` is a short code: 'en' or 'ar'. Kept as VARCHAR rather than ENUM for SQLite compatibility.
--   * `translation_group_id` links content across locales: rows sharing the same value are
--     translations of one another. Nullable — content can exist in one language only.

CREATE TABLE IF NOT EXISTS users (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    name            VARCHAR(120) NOT NULL,
    email           VARCHAR(190) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    role            VARCHAR(30) NOT NULL DEFAULT 'admin',
    failed_attempts INTEGER NOT NULL DEFAULT 0,
    locked_until    DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at   DATETIME NULL
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    email       VARCHAR(190) NOT NULL,
    ip          VARCHAR(64)  NOT NULL,
    success     INTEGER NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_login_attempts_lookup ON login_attempts(email, ip, created_at);

CREATE TABLE IF NOT EXISTS media (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    filename    VARCHAR(255) NOT NULL,
    path        VARCHAR(500) NOT NULL,
    webp_path   VARCHAR(500) NULL,
    mime        VARCHAR(120) NOT NULL,
    size         INTEGER NOT NULL,
    width       INTEGER NULL,
    height      INTEGER NULL,
    alt         VARCHAR(255) NOT NULL DEFAULT '',
    title       VARCHAR(255) NOT NULL DEFAULT '',
    caption     TEXT NULL,
    created_by  INTEGER NULL REFERENCES users(id),
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS media_usage (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    media_id    INTEGER NOT NULL REFERENCES media(id),
    owner_type  VARCHAR(30) NOT NULL,
    owner_id    INTEGER NOT NULL,
    field       VARCHAR(60) NOT NULL,
    UNIQUE(media_id, owner_type, owner_id, field)
);
CREATE INDEX IF NOT EXISTS idx_media_usage_media ON media_usage(media_id);

-- key/value settings. Locale-aware: locale='all' for shared values (logo, favicon,
-- analytics code); 'en'/'ar' for values that differ per language (nav labels, footer text).
CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(100) NOT NULL,
    locale      VARCHAR(5)  NOT NULL DEFAULT 'all',
    value       TEXT NOT NULL,
    PRIMARY KEY (setting_key, locale)
);

CREATE TABLE IF NOT EXISTS redirects (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    from_path    VARCHAR(500) NOT NULL UNIQUE,
    to_path      VARCHAR(500) NOT NULL,
    status_code  INTEGER NOT NULL DEFAULT 301,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id                   INTEGER PRIMARY KEY AUTOINCREMENT,
    name                 VARCHAR(120) NOT NULL,
    slug                 VARCHAR(160) NOT NULL,
    description          TEXT NULL,
    locale               VARCHAR(5) NOT NULL DEFAULT 'de',
    translation_group_id VARCHAR(36) NULL,
    UNIQUE(slug, locale)
);

CREATE TABLE IF NOT EXISTS tags (
    id                   INTEGER PRIMARY KEY AUTOINCREMENT,
    name                 VARCHAR(120) NOT NULL,
    slug                 VARCHAR(160) NOT NULL,
    locale               VARCHAR(5) NOT NULL DEFAULT 'de',
    translation_group_id VARCHAR(36) NULL,
    UNIQUE(slug, locale)
);

CREATE TABLE IF NOT EXISTS pages (
    id                   INTEGER PRIMARY KEY AUTOINCREMENT,
    slug                 VARCHAR(160) NOT NULL,
    title                VARCHAR(255) NOT NULL,
    template             VARCHAR(60)  NOT NULL DEFAULT 'default',
    status               VARCHAR(20)  NOT NULL DEFAULT 'draft', -- draft|published
    locale               VARCHAR(5)   NOT NULL DEFAULT 'de',
    translation_group_id VARCHAR(36)  NULL,
    is_system            INTEGER NOT NULL DEFAULT 0, -- 1 = one of the original 8 site pages (cannot delete)
    published_at         DATETIME NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(slug, locale)
);

CREATE TABLE IF NOT EXISTS posts (
    id                   INTEGER PRIMARY KEY AUTOINCREMENT,
    slug                 VARCHAR(160) NOT NULL,
    title                VARCHAR(255) NOT NULL,
    excerpt              TEXT NULL,
    author_id            INTEGER NULL REFERENCES users(id),
    author_name_override VARCHAR(120) NULL, -- allow a display author different from the login user
    featured_image_id    INTEGER NULL REFERENCES media(id),
    status               VARCHAR(20) NOT NULL DEFAULT 'draft', -- draft|scheduled|published|unpublished
    published_at         DATETIME NULL,
    scheduled_at         DATETIME NULL,
    locale               VARCHAR(5) NOT NULL DEFAULT 'de',
    translation_group_id VARCHAR(36) NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(slug, locale)
);
CREATE INDEX IF NOT EXISTS idx_posts_status_published ON posts(status, published_at);

CREATE TABLE IF NOT EXISTS post_categories (
    post_id     INTEGER NOT NULL REFERENCES posts(id),
    category_id INTEGER NOT NULL REFERENCES categories(id),
    PRIMARY KEY (post_id, category_id)
);

CREATE TABLE IF NOT EXISTS post_tags (
    post_id INTEGER NOT NULL REFERENCES posts(id),
    tag_id  INTEGER NOT NULL REFERENCES tags(id),
    PRIMARY KEY (post_id, tag_id)
);

CREATE TABLE IF NOT EXISTS post_related (
    post_id         INTEGER NOT NULL REFERENCES posts(id),
    related_post_id INTEGER NOT NULL REFERENCES posts(id),
    position        INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (post_id, related_post_id)
);

-- Content blocks power the controlled block editor for both pages and posts.
-- owner_type: 'page' | 'post'. data = JSON payload of the block's editable fields only.
CREATE TABLE IF NOT EXISTS content_blocks (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    owner_type  VARCHAR(10) NOT NULL,
    owner_id    INTEGER NOT NULL,
    type        VARCHAR(60) NOT NULL,
    position    INTEGER NOT NULL DEFAULT 0,
    data        TEXT NOT NULL DEFAULT '{}',
    visible     INTEGER NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_content_blocks_owner ON content_blocks(owner_type, owner_id, position);

-- Named, reusable block definitions ("Custom reusable section") insertable by reference.
CREATE TABLE IF NOT EXISTS reusable_blocks (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        VARCHAR(160) NOT NULL,
    type        VARCHAR(60) NOT NULL,
    data        TEXT NOT NULL DEFAULT '{}',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Polymorphic SEO metadata: one row per (owner_type, owner_id).
CREATE TABLE IF NOT EXISTS seo_meta (
    id                    INTEGER PRIMARY KEY AUTOINCREMENT,
    owner_type            VARCHAR(10) NOT NULL, -- 'page' | 'post'
    owner_id              INTEGER NOT NULL,
    meta_title            VARCHAR(255) NULL,
    meta_description      VARCHAR(500) NULL,
    canonical_url         VARCHAR(500) NULL,
    robots_index          INTEGER NOT NULL DEFAULT 1,
    robots_follow         INTEGER NOT NULL DEFAULT 1,
    og_title              VARCHAR(255) NULL,
    og_description        VARCHAR(500) NULL,
    og_image_id           INTEGER NULL REFERENCES media(id),
    twitter_title         VARCHAR(255) NULL,
    twitter_description   VARCHAR(500) NULL,
    twitter_image_id      INTEGER NULL REFERENCES media(id),
    focus_keyword         VARCHAR(160) NULL,
    breadcrumb_title      VARCHAR(160) NULL,
    schema_enabled        INTEGER NOT NULL DEFAULT 1,
    schema_type           VARCHAR(60) NULL,
    custom_jsonld         TEXT NULL,
    UNIQUE(owner_type, owner_id)
);
