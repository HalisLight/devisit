<?php
use App\Core\View;

$items = $items ?? [];
?>
<?php // .metric/.metric-row are styled for a dark background (white text) — matches the homepage hero usage. ?>
<section class="section dark">
  <div class="wrap">
    <div class="metric-row">
      <?php foreach ($items as $item): ?>
      <div class="metric">
        <strong><?= View::e($item['value'] ?? '') ?></strong>
        <span><?= View::e($item['label'] ?? '') ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
