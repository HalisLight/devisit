<?php
use App\Core\View;

$eyebrow = $eyebrow ?? '';
$heading = $heading ?? '';
$intro = $intro ?? '';
$steps = $steps ?? [];
$variant = ($variant ?? 'default') === 'soft' ? ' soft' : '';
?>
<section class="section<?= $variant ?>">
  <div class="wrap">
    <?php if ($eyebrow !== '' || $heading !== '' || $intro !== ''): ?>
    <div class="section-head">
      <?php if ($eyebrow !== ''): ?><div class="eyebrow"><?= View::e($eyebrow) ?></div><?php endif; ?>
      <?php if ($heading !== ''): ?><h2><?= View::e($heading) ?></h2><?php endif; ?>
      <?php if ($intro !== ''): ?><p><?= View::e($intro) ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="process">
      <?php foreach ($steps as $index => $step): ?>
      <div class="step"><span><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span><?= View::e($step['label'] ?? '') ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
