<?php
use App\Auth\Csrf;
use App\Blocks\BlockFormRenderer;
use App\Blocks\BlockRegistry;
use App\Core\View;

require __DIR__ . '/../partials/chrome_start.php';
?>
<h1>Edit reusable block</h1>
<div class="admin-card">
  <form class="admin-form" method="post" action="/admin/reusable-blocks/<?= (int) $item['id'] ?>/update">
    <?= Csrf::field() ?>
    <label>Name<input type="text" name="name" value="<?= View::e($item['name']) ?>"></label>
    <p class="field-hint">Type: <?= View::e(BlockRegistry::labelFor($item['type'])) ?></p>
    <?= BlockFormRenderer::render('block', $item['type'], $item['data'], $pdo) ?>
    <button type="submit" class="btn olive">Save</button>
  </form>
</div>
<?php require __DIR__ . '/../partials/chrome_end.php'; ?>
