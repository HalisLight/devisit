<?php
require __DIR__ . '/partials/chrome_start.php';
?>
<h1>Dashboard</h1>
<p class="subtitle">Overview of your content.</p>

<div class="admin-grid">
  <div class="admin-stat"><strong><?= (int) ($postCounts['published'] ?? 0) ?></strong><span>Published posts</span></div>
  <div class="admin-stat"><strong><?= (int) ($postCounts['draft'] ?? 0) ?></strong><span>Draft posts</span></div>
  <div class="admin-stat"><strong><?= (int) ($postCounts['scheduled'] ?? 0) ?></strong><span>Scheduled posts</span></div>
  <div class="admin-stat"><strong><?= (int) $pageCount ?></strong><span>Pages</span></div>
  <div class="admin-stat"><strong><?= (int) $mediaCount ?></strong><span>Media items</span></div>
</div>

<div class="admin-card">
  <h3 style="margin-top:0">Quick actions</h3>
  <div class="admin-actions">
    <a class="btn olive" href="/admin/posts/new">New blog post</a>
    <a class="admin-btn-secondary" href="/admin/pages">Edit pages</a>
    <a class="admin-btn-secondary" href="/admin/media">Media library</a>
    <a class="admin-btn-secondary" href="/admin/seo">SEO overview</a>
  </div>
</div>
<?php require __DIR__ . '/partials/chrome_end.php'; ?>
