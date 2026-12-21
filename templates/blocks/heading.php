<?php
use App\Core\View;

$level = ($level ?? 'h2') === 'h3' ? 'h3' : 'h2';
$alignClass = ($align ?? 'left') === 'center' ? ' center' : '';
$eyebrow = $eyebrow ?? '';
$text = $text ?? '';
$intro = $intro ?? '';
$variant = in_array($variant ?? 'default', ['soft', 'sand', 'dark'], true) ? ' ' . $variant : '';
?>
<section class="section<?= $variant ?>">
  <div class="wrap">
    <div class="section-head<?= $alignClass ?>">
      <?php if ($eyebrow !== ''): ?><div class="eyebrow"><?= View::e($eyebrow) ?></div><?php endif; ?>
      <<?= $level ?>><?= View::e($text) ?></<?= $level ?>>
      <?php if ($intro !== ''): ?><p><?= View::e($intro) ?></p><?php endif; ?>
    </div>
  </div>
</section>
