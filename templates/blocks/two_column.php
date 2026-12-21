<?php
use App\Core\View;

$eyebrowA = $eyebrow_a ?? '';
$headingA = $heading_a ?? '';
$subtextA = $subtext_a ?? '';
$columnA = $column_a ?? '';
$columnB = $column_b ?? '';
$pillsB = array_filter(array_map('trim', explode(',', $pills_b ?? '')));
$buttonLabel = $button_label ?? '';
$buttonUrl = $button_url ?? '';
$buttonClass = in_array($button_style ?? 'default', ['gold', 'ghost'], true) ? ' ' . $button_style : '';
?>
<section class="section">
  <div class="wrap">
    <div class="split">
      <div>
        <?php if ($eyebrowA !== ''): ?><div class="eyebrow"><?= View::e($eyebrowA) ?></div><?php endif; ?>
        <?php if ($headingA !== ''): ?><h2><?= View::e($headingA) ?></h2><?php endif; ?>
        <?php if ($subtextA !== ''): ?><p><?= View::e($subtextA) ?></p><?php endif; ?>
        <?php if ($headingA === '' && $columnA !== ''): ?><div class="prose"><?= $columnA ?></div><?php endif; ?>
      </div>
      <div>
        <div class="prose"><?= $columnB ?></div>
        <?php if (!empty($pillsB)): ?>
        <div class="pill-list"><?php foreach ($pillsB as $pill): ?><span class="pill"><?= View::e($pill) ?></span><?php endforeach; ?></div>
        <?php endif; ?>
        <?php if ($buttonLabel !== '' && $buttonUrl !== ''): ?><a class="btn<?= $buttonClass ?>" href="<?= View::e($buttonUrl) ?>"><?= View::e($buttonLabel) ?></a><?php endif; ?>
      </div>
    </div>
  </div>
</section>
