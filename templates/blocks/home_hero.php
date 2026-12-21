<?php
use App\Core\View;

$eyebrow = $eyebrow ?? '';
$heading = $heading ?? '';
$impact = $impact ?? '';
$lead = $lead ?? '';
$metrics = $metrics ?? [];
?>
<section class="hero">
  <div class="wrap">
    <div class="hero-grid">
      <div class="hero-copy">
        <?php if ($eyebrow !== ''): ?><div class="eyebrow"><?= View::e($eyebrow) ?></div><?php endif; ?>
        <h1><?= View::e($heading) ?></h1>
        <?php if ($impact !== ''): ?><div class="hero-impact"><?= View::e($impact) ?></div><?php endif; ?>
        <?php if ($lead !== ''): ?><p class="lead"><?= View::e($lead) ?></p><?php endif; ?>
        <div class="hero-actions">
          <?php if (!empty($button_label) && !empty($button_url)): ?><a class="btn gold" href="<?= View::e($button_url) ?>"><?= View::e($button_label) ?></a><?php endif; ?>
          <?php if (!empty($button2_label) && !empty($button2_url)): ?><a class="btn line" href="<?= View::e($button2_url) ?>"><?= View::e($button2_label) ?></a><?php endif; ?>
        </div>
      </div>
      <div class="hero-visual" aria-hidden="true"></div>
    </div>
    <?php if (!empty($metrics)): ?>
    <div class="metric-row">
      <?php foreach ($metrics as $metric): ?>
      <div class="metric">
        <?php if (!empty($metric['icon']['url'])): ?><img class="metric-icon" src="<?= View::e($metric['icon']['url']) ?>" alt="" aria-hidden="true"><?php endif; ?>
        <strong><?= View::e($metric['label'] ?? '') ?></strong>
        <span><?= View::e($metric['text'] ?? '') ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
