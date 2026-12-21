<?php
use App\Core\View;

$eyebrow = $eyebrow ?? '';
$heading = $heading ?? '';
$intro = $intro ?? '';
$cards = $cards ?? [];
$variant = in_array($variant ?? 'default', ['soft', 'dark'], true) ? ' ' . $variant : '';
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
    <div class="grid three">
      <?php foreach ($cards as $card): ?>
      <article class="card">
        <?php if (!empty($card['pill'])): ?><span class="pill"><?= View::e($card['pill']) ?></span><?php endif; ?>
        <h3><?= View::e($card['title'] ?? '') ?></h3>
        <p><?= View::e($card['text'] ?? '') ?></p>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
