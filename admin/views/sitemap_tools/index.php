<?php
require __DIR__ . '/../partials/chrome_start.php';
?>
<h1>Sitemap & robots</h1>
<p class="subtitle">These files are generated live from your published content on every request — there is nothing to manually regenerate.</p>

<div class="admin-card">
  <h3 style="margin-top:0">Live files</h3>
  <ul>
    <li><a href="/sitemap.xml" target="_blank"><?= $baseUrl ?>/sitemap.xml</a> — every published page and post, both languages, with hreflang alternates.</li>
    <li><a href="/robots.txt" target="_blank"><?= $baseUrl ?>/robots.txt</a> — disallows <code>/admin/</code>, references the sitemap.</li>
    <li><a href="/llms.txt" target="_blank"><?= $baseUrl ?>/llms.txt</a> — short public summary for AI indexing (latest 20 posts).</li>
    <li><a href="/llms-full.txt" target="_blank"><?= $baseUrl ?>/llms-full.txt</a> — full public summary including excerpts (up to 500 posts).</li>
  </ul>
  <p class="field-hint">Draft, scheduled and unpublished content is never included in any of these files.</p>
</div>
<?php require __DIR__ . '/../partials/chrome_end.php'; ?>
