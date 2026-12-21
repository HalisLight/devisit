<?php
use App\Core\View;

$eyebrow = $eyebrow ?? '';
$heading = $heading ?? '';
$intro = $intro ?? '';
$alignClass = ($align ?? 'left') === 'center' ? ' center' : '';
$columns = in_array($columns ?? '3', ['2', '3', '4'], true) ? $columns : '3';
$columnWord = ['2' => 'two', '3' => 'three', '4' => 'four'][$columns];
$items = $items ?? [];
?>
<section class="section">
  <div class="wrap">
    <?php if ($eyebrow !== '' || $heading !== '' || $intro !== ''): ?>
    <div class="section-head<?= $alignClass ?>">
      <?php if ($eyebrow !== ''): ?><div class="eyebrow"><?= View::e($eyebrow) ?></div><?php endif; ?>
      <?php if ($heading !== ''): ?><h2><?= View::e($heading) ?></h2><?php endif; ?>
      <?php if ($intro !== ''): ?><p><?= View::e($intro) ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="grid <?= $columnWord ?>">
      <?php foreach ($items as $item): ?>
      <div class="card">
        <?php if (!empty($item['icon']['url'])): ?><img class="metric-icon" src="<?= View::e($item['icon']['url']) ?>" alt="" aria-hidden="true"><?php endif; ?>
        <h3><?= View::e($item['title'] ?? '') ?></h3>
        <p><?= View::e($item['text'] ?? '') ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
