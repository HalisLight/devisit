<?php
use App\Core\View;

$eyebrow = $eyebrow ?? '';
$heading = $heading ?? '';
$intro = $intro ?? '';
$logos = $logos ?? [];
$variant = in_array($variant ?? 'soft', ['soft', 'dark'], true) ? $variant : '';
?>
<section class="section <?= $variant ?>">
  <div class="wrap">
    <?php if ($eyebrow !== '' || $heading !== '' || $intro !== ''): ?>
    <div class="section-head">
      <?php if ($eyebrow !== ''): ?><div class="eyebrow"><?= View::e($eyebrow) ?></div><?php endif; ?>
      <?php if ($heading !== ''): ?><h2><?= View::e($heading) ?></h2><?php endif; ?>
      <?php if ($intro !== ''): ?><p><?= View::e($intro) ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php
      $half = (int) ceil(count($logos) / 2);
      $rows = count($logos) > 6 ? [array_slice($logos, 0, $half), array_slice($logos, $half)] : [$logos];

      $renderChip = static function (array $logo): void {
          $tag = !empty($logo['url']) ? 'a' : 'div';
          echo "<{$tag} class=\"logo-chip logo-card\"" . (!empty($logo['url']) ? ' href="' . View::e($logo['url']) . '"' : '') . ' aria-label="' . View::e($logo['name'] ?? '') . '">';
          if (!empty($logo['image']['url'])) {
              echo '<img src="' . View::e($logo['image']['url']) . '" alt="' . View::e($logo['name'] ?? '') . '" loading="eager" decoding="async">';
          }
          echo "</{$tag}>";
      };
    ?>
    <div class="logo-wall reference-logo-wall<?= count($rows) > 1 ? ' logo-marquee' : '' ?>">
      <?php if (count($rows) > 1): ?>
        <?php foreach ($rows as $rowIndex => $rowLogos): ?>
        <div class="logo-marquee-row logo-marquee-row-<?= $rowIndex % 2 === 0 ? 'a' : 'b' ?>">
          <div class="logo-marquee-track">
            <div class="logo-marquee-set"><?php foreach ($rowLogos as $logo): $renderChip($logo); ?><?php endforeach; ?></div>
            <div class="logo-marquee-set" aria-hidden="true"><?php foreach ($rowLogos as $logo): $renderChip($logo); ?><?php endforeach; ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <?php foreach ($logos as $logo): $renderChip($logo); ?><?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>
