<?php
use App\Auth\Csrf;
use App\Core\View;

require __DIR__ . '/../partials/chrome_start.php';
?>
<h1>Tags</h1>
<p class="subtitle">Tags are created automatically from the post editor. Use this page to clean up unused tags.</p>

<div class="admin-grid" style="grid-template-columns:1fr">
  <div class="admin-card">
    <h3 style="margin-top:0">All tags</h3>
    <table class="admin-table">
      <thead><tr><th>Name</th><th>Slug</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($tagsEn as $tag): ?>
        <tr>
          <td><?= View::e($tag['name']) ?></td>
          <td><?= View::e($tag['slug']) ?></td>
          <td>
            <form method="post" action="/admin/tags/<?= (int) $tag['id'] ?>/delete" onsubmit="return confirm('Delete this tag?');">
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
