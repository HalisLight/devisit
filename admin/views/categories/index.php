<?php
use App\Auth\Csrf;
use App\Core\View;

require __DIR__ . '/../partials/chrome_start.php';
?>
<h1>Categories</h1>
<p class="subtitle">Categories group the news articles (shown as a label on each card).</p>

<div class="admin-card">
  <h3 style="margin-top:0">Add category</h3>
  <form class="admin-form" method="post" action="/admin/categories" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
    <?= Csrf::field() ?>
    <label style="flex:1;min-width:200px">Name<input type="text" name="name" required></label>
    <input type="hidden" name="locale" value="de">
    <button class="btn olive" type="submit" style="height:48px">Add</button>
  </form>
</div>

<div class="admin-grid" style="grid-template-columns:1fr">
  <div class="admin-card">
    <h3 style="margin-top:0">All categories</h3>
    <table class="admin-table">
      <thead><tr><th>Name</th><th>Slug</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($categoriesEn as $cat): ?>
        <tr>
          <td><?= View::e($cat['name']) ?></td>
          <td><?= View::e($cat['slug']) ?></td>
          <td>
            <form method="post" action="/admin/categories/<?= (int) $cat['id'] ?>/delete" onsubmit="return confirm('Delete this category?');">
              <?= Csrf::field() ?>
              <button type="submit" class="admin-btn-danger" style="padding:4px 10px;font-size:12px">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../partials/chrome_end.php'; ?>
