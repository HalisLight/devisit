<?php
use App\Auth\Csrf;
use App\Core\View;

require __DIR__ . '/../partials/chrome_start.php';
?>
<h1>Reusable blocks</h1>
<p class="subtitle">Create a named block once, then insert it on any page/post via the "Custom reusable section" block type.</p>

<div class="admin-card">
  <h3 style="margin-top:0">Create reusable block</h3>
  <form class="admin-form" method="post" action="/admin/reusable-blocks" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
    <?= Csrf::field() ?>
    <label style="flex:1;min-width:200px;margin:0">Name<input type="text" name="name" required></label>
    <label style="width:220px;margin:0">Block type
      <select name="type">
        <?php foreach ($blockTypes as $key => $def): ?>
        <?php if ($key === 'reusable') continue; ?>
        <option value="<?= View::e($key) ?>"><?= View::e($def['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button type="submit" class="btn olive" style="height:48px">Create</button>
  </form>
</div>

<table class="admin-table">
  <thead><tr><th>Name</th><th>Type</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($items as $item): ?>
    <tr>
      <td><?= View::e($item['name']) ?></td>
      <td><?= View::e($item['type']) ?></td>
      <td class="admin-actions">
        <a class="admin-btn-secondary" href="/admin/reusable-blocks/<?= (int) $item['id'] ?>/edit">Edit</a>
        <form method="post" action="/admin/reusable-blocks/<?= (int) $item['id'] ?>/delete" onsubmit="return confirm('Delete this reusable block? Pages/posts using it will show nothing in its place.');">
          <?= Csrf::field() ?>
          <button type="submit" class="admin-btn-danger">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php require __DIR__ . '/../partials/chrome_end.php'; ?>
