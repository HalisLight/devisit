<?php
/**
 * Shared <head> + site header in the DeVisIT design. Expected variables:
 * $locale, $seo, $schemaHtml, $nav, $siteSettings, $bodyClass, $currentUrl
 */

use App\Core\Url;
use App\Core\View;

$siteName = $siteSettings['company_info']['name'] ?? 'DeVisIT';
$favicon = $siteSettings['favicon_url'] ?? Url::asset('img/puzzle-logo.svg');
$logo = $siteSettings['logo_url'] ?? Url::asset('img/logo-devisit.png');
$slogan = $siteSettings['company_info']['slogan'] ?? 'Für Ihre digitale Zukunft.';
$analytics = $siteSettings['analytics_code'] ?? '';
$current = $currentUrl ?? null;
?><!doctype html>
<html lang="de">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= View::e($seo['title']) ?></title>
  <meta name="description" content="<?= View::e($seo['description']) ?>">
  <meta name="robots" content="<?= View::e($seo['robots']) ?>">
  <link rel="canonical" href="<?= View::e($seo['canonical']) ?>">
  <meta property="og:type" content="<?= View::e($seo['og_type'] ?? 'website') ?>">
  <meta property="og:locale" content="de_DE">
  <meta property="og:site_name" content="<?= View::e($siteName) ?>">
  <meta property="og:title" content="<?= View::e($seo['og_title']) ?>">
  <meta property="og:description" content="<?= View::e($seo['og_description']) ?>">
  <meta property="og:url" content="<?= View::e($seo['canonical']) ?>">
<?php if (!empty($seo['og_image'])): ?>
  <meta property="og:image" content="<?= View::e($seo['og_image']) ?>">
<?php endif; ?>
<?php if (($seo['og_type'] ?? '') === 'article'): ?>
<?php if (!empty($seo['article_published_time'])): ?>  <meta property="article:published_time" content="<?= View::e($seo['article_published_time']) ?>">
<?php endif; ?>
<?php if (!empty($seo['article_modified_time'])): ?>  <meta property="article:modified_time" content="<?= View::e($seo['article_modified_time']) ?>">
<?php endif; ?>
<?php endif; ?>
  <meta name="twitter:card" content="<?= empty($seo['twitter_image']) ? 'summary' : 'summary_large_image' ?>">
  <link rel="icon" href="<?= View::e($favicon) ?>">
  <link rel="preload" href="/assets/fonts/geist-latin.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= Url::asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= Url::asset('css/news.css') ?>">
<?php if (!empty($schemaHtml)): ?>
  <?= $schemaHtml ?>

<?php endif; ?>
<?php if (!empty($analytics)): ?><?= $analytics ?><?php endif; ?>
</head>
<body<?= !empty($bodyClass) ? ' class="' . View::e($bodyClass) . '"' : '' ?>>
  <!-- Wiederverwendbarer isometrischer Würfel; Farben kommen über --t / --l / --r (oben, links, rechts) -->
  <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    <defs>
      <g id="cube">
        <path style="fill:var(--t);stroke:var(--s,none);stroke-width:2;stroke-linejoin:round;stroke-dasharray:var(--d,none)" d="M0 0 L55.4 32 L0 64 L-55.4 32 Z"/>
        <path style="fill:var(--l);stroke:var(--s,none);stroke-width:2;stroke-linejoin:round;stroke-dasharray:var(--d,none)" d="M-55.4 32 L0 64 L0 128 L-55.4 96 Z"/>
        <path style="fill:var(--r);stroke:var(--s,none);stroke-width:2;stroke-linejoin:round;stroke-dasharray:var(--d,none)" d="M0 64 L55.4 32 L55.4 96 L0 128 Z"/>
      </g>
    </defs>
  </svg>

  <a class="skip" href="#main">Zum Inhalt springen</a>

  <header class="site-header">
    <div class="wrap">
      <a class="brand" href="/" aria-label="<?= View::e($siteName) ?> – zur Startseite">
        <img src="<?= View::e($logo) ?>" alt="<?= View::e($siteName) ?>" width="226" height="100">
        <span class="brand-eyelid" aria-hidden="true"></span>
        <span class="brand-slogan"><?= View::e($slogan) ?></span>
      </a>
      <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="nav">Menü</button>
      <nav class="nav" id="nav" aria-label="Hauptnavigation">
        <ul>
<?php foreach ($nav as $item):
    $isCurrent = $current !== null && ($item['url'] === $current || ($item['url'] !== '/' && str_starts_with((string) $current, $item['url'] . '/')));
?>
          <li><a href="<?= View::e($item['url']) ?>"<?= !empty($item['cta']) ? ' class="nav-cta"' : '' ?><?= $isCurrent ? ' aria-current="page"' : '' ?>><?= View::e($item['label']) ?></a></li>
<?php endforeach; ?>
        </ul>
      </nav>
    </div>
  </header>

  <main id="main">
