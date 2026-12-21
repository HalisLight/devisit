<?php
use App\Auth\Csrf;
use App\Core\Url;
use App\Core\View;

require __DIR__ . '/../partials/chrome_start.php';
?>
<div class="admin-toolbar">
  <div><h1 style="margin-bottom:0">Pages</h1></div>
  <a class="btn olive" href="/admin/pages/new">New custom page</a>
</div>

<table class="admin-table">
  <thead><tr><th>Title</th><th>Locale</th><th>Slug</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($pages as $page): ?>
    <tr>
      <td><?= View::e($page['title']) ?><?= (int) $page['is_system'] === 1 ? ' <span class="field-hint">(core page)</span>' : '' ?></td>
      <td><?= strtoupper($page['locale']) ?></td>
      <td><?= View::e($page['slug']) ?></td>
      <td><span class="admin-badge <?= $page['status'] ?>"><?= ucfirst($page['status']) ?></span></td>
      <td>
        <div class="admin-actions">
          <a class="admin-btn-secondary" href="/admin/pages/<?= (int) $page['id'] ?>/edit">Edit</a>
          <a class="admin-btn-secondary" href="<?= Url::page($page['slug'], $page['locale']) ?>?preview=1" target="_blank">Preview</a>
          <?php if ((int) $page['is_system'] !== 1): ?>
          <form method="post" action="/admin/pages/<?= (int) $page['id'] ?>/delete" onsubmit="return confirm('Delete this page?');">
            <?= Csrf::field() ?>
            <button type="submit" class="admin-btn-danger">Delete</button>
          </form>
          <?php endif; ?>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php require __DIR__ . '/../partials/chrome_end.php'; ?>
