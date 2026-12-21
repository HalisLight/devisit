<?php
use App\Core\View;

$variant = $variant ?? 'dark';
$eyebrow = $eyebrow ?? '';
$heading = $heading ?? '';
$lead = $lead ?? '';
$image = $image ?? null;
$buttonLabel = $button_label ?? '';
$buttonUrl = $button_url ?? '';
?>
<?php if ($variant === 'page'): ?>
<section class="page-hero">
  <div class="wrap">
    <?php if ($eyebrow !== ''): ?><div class="crumb"><?= View::e($eyebrow) ?></div><?php endif; ?>
    <h1><?= View::e($heading) ?></h1>
    <?php if ($lead !== ''): ?><p class="lead"><?= View::e($lead) ?></p><?php endif; ?>
    <?php if ($buttonLabel !== '' && $buttonUrl !== ''): ?>
    <div class="hero-actions"><a class="btn gold" href="<?= View::e($buttonUrl) ?>"><?= View::e($buttonLabel) ?></a></div>
    <?php endif; ?>
  </div>
</section>
<?php else: ?>
<section class="hero">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <?php if ($eyebrow !== ''): ?><span class="eyebrow"><?= View::e($eyebrow) ?></span><?php endif; ?>
      <h1><?= View::e($heading) ?></h1>
      <?php if ($lead !== ''): ?><p class="lead"><?= View::e($lead) ?></p><?php endif; ?>
      <?php if ($buttonLabel !== '' && $buttonUrl !== ''): ?>
      <div class="hero-actions"><a class="btn gold" href="<?= View::e($buttonUrl) ?>"><?= View::e($buttonLabel) ?></a></div>
      <?php endif; ?>
    </div>
    <?php if ($image): ?>
    <div class="hero-art">
      <div class="hero-frame"><img class="hero-image" src="<?= View::e($image['url'] ?? '') ?>" alt="<?= View::e($image['alt'] ?? '') ?>"></div>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>
