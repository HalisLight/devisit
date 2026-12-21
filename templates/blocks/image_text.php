<?php
use App\Core\View;

$image = $image ?? null;
$eyebrow = $eyebrow ?? '';
$heading = $heading ?? '';
$text = $text ?? '';
$pills = array_filter(array_map('trim', explode(',', $pills ?? '')));
$imageFirst = ($image_position ?? 'left') !== 'right';
$variant = in_array($variant ?? 'default', ['soft', 'sand'], true) ? ' ' . $variant : '';
?>
<section class="section<?= $variant ?>">
  <div class="wrap">
    <div class="bio-card<?= $imageFirst ? '' : ' reverse' ?>">
      <?php if ($imageFirst && $image): ?><img class="portrait" src="<?= View::e($image['url'] ?? '') ?>" alt="<?= View::e($image['alt'] ?? '') ?>"><?php endif; ?>
      <div>
        <?php if ($eyebrow !== ''): ?><div class="eyebrow"><?= View::e($eyebrow) ?></div><?php endif; ?>
        <?php if ($heading !== ''): ?><h2<?= ($heading_style ?? 'default') === 'accent' ? ' class="bio-name"' : '' ?>><?= View::e($heading) ?></h2><?php endif; ?>
        <div class="prose"><?= $text ?></div>
        <?php if (!empty($pills)): ?>
        <div class="pill-list"><?php foreach ($pills as $pill): ?><span class="pill"><?= View::e($pill) ?></span><?php endforeach; ?></div>
        <?php endif; ?>
      </div>
      <?php if (!$imageFirst && $image): ?><img class="portrait" src="<?= View::e($image['url'] ?? '') ?>" alt="<?= View::e($image['alt'] ?? '') ?>"><?php endif; ?>
    </div>
  </div>
</section>
