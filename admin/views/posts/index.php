<?php
use App\Auth\Csrf;
use App\Core\Url;
use App\Core\View;

require __DIR__ . '/../partials/chrome_start.php';
?>
<div class="admin-toolbar">
  <div>
    <h1 style="margin-bottom:0">Blog posts</h1>
    <p class="subtitle" style="margin-bottom:0"><?= (int) $total ?> total</p>
  </div>
  <a class="btn olive" href="/admin/posts/new">New post</a>
</div>

<form class="admin-card" method="get" action="/admin/posts" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
  <label style="margin:0;flex:1;min-width:180px">Search<input type="text" name="q" value="<?= View::e($filters['search'] ?? '') ?>"></label>
  <label style="margin:0">Status
    <select name="status">
      <option value="">All</option>
      <?php foreach (['draft', 'scheduled', 'published', 'unpublished'] as $s): ?>
        <option value="<?= $s ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button type="submit" class="admin-btn-secondary">Filter</button>
</form>

<?php if (empty($posts)): ?>
<p>No posts found.</p>
<?php else: ?>
<table class="admin-table">
  <thead><tr><th>Title</th><th>Locale</th><th>Status</th><th>Published</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($posts as $post): ?>
    <tr>
      <td><?= View::e($post['title']) ?><br><span class="field-hint">/aktuelles/<?= View::e($post['slug']) ?></span></td>
      <td><?= strtoupper($post['locale']) ?></td>
      <td><span class="admin-badge <?= $post['status'] ?>"><?= ucfirst($post['status']) ?></span></td>
      <td><?= View::e($post['published_at'] ?? $post['scheduled_at'] ?? '—') ?></td>
      <td>
        <div class="admin-actions">
          <a class="admin-btn-secondary" href="/admin/posts/<?= (int) $post['id'] ?>/edit">Edit</a>
          <a class="admin-btn-secondary" href="<?= Url::post($post['slug'], $post['locale']) ?>?preview=1" target="_blank">Preview</a>
          <form method="post" action="/admin/posts/<?= (int) $post['id'] ?>/delete" onsubmit="return confirm('Delete this post permanently?');">
            <?= Csrf::field() ?>
            <button type="submit" class="admin-btn-danger">Delete</button>
          </form>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php require __DIR__ . '/../partials/chrome_end.php'; ?>
