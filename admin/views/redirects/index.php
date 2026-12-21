<?php
use App\Auth\Csrf;
use App\Core\View;

require __DIR__ . '/../partials/chrome_start.php';
?>
<h1>Redirects</h1>
<p class="subtitle">When a page or post's URL changes, add a redirect from the old path so links and search rankings aren't lost.</p>

<div class="admin-card">
  <form class="admin-form" method="post" action="/admin/redirects" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
    <?= Csrf::field() ?>
    <label style="flex:1;min-width:200px;margin:0">Old path<input type="text" name="from_path" placeholder="/old-page" required></label>
    <label style="flex:1;min-width:200px;margin:0">New path / URL<input type="text" name="to_path" placeholder="/aktuelles/new-slug" required></label>
    <label style="width:140px;margin:0">Type
      <select name="status_code">
        <option value="301">301 (permanent)</option>
        <option value="302">302 (temporary)</option>
      </select>
    </label>
    <button type="submit" class="btn olive" style="height:48px">Add</button>
  </form>
</div>

<table class="admin-table">
  <thead><tr><th>From</th><th>To</th><th>Type</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($redirects as $redirect): ?>
    <tr>
      <td><?= View::e($redirect['from_path']) ?></td>
      <td><?= View::e($redirect['to_path']) ?></td>
      <td><?= (int) $redirect['status_code'] ?></td>
      <td>
        <form method="post" action="/admin/redirects/<?= (int) $redirect['id'] ?>/delete" onsubmit="return confirm('Remove this redirect?');">
          <?= Csrf::field() ?>
          <button type="submit" class="admin-btn-danger">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php require __DIR__ . '/../partials/chrome_end.php'; ?>
