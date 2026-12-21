<?php
use App\Core\View;

$eyebrow = $eyebrow ?? '';
$badgeImage = $badge_image ?? null;
$heading = $heading ?? '';
$text = $text ?? '';
$buttonLabel = $button_label ?? '';
$buttonUrl = $button_url ?? '';
$variant = in_array($variant ?? 'dark', ['dark', 'sand', 'soft'], true) ? $variant : 'dark';
$isSplit = $eyebrow !== '' || $badgeImage !== null;
?>
<section class="section <?= $variant ?><?= $isSplit ? ' footer-cta' : '' ?>">
  <div class="wrap">
    <?php if ($isSplit): ?>
    <div class="split">
      <div class="market-cta">
        <?php if ($eyebrow !== ''): ?><div class="eyebrow"><?= View::e($eyebrow) ?></div><?php endif; ?>
        <div class="market-cta-body">
          <?php if ($badgeImage): ?><img class="freezone-badge" src="<?= View::e($badgeImage['url'] ?? '') ?>" alt="<?= View::e($badgeImage['alt'] ?? '') ?>"><?php endif; ?>
          <?php if ($heading !== ''): ?><h2><?= View::e($heading) ?></h2><?php endif; ?>
        </div>
      </div>
      <div>
        <?php if ($text !== ''): ?><p class="lead"><?= View::e($text) ?></p><?php endif; ?>
        <?php if ($buttonLabel !== '' && $buttonUrl !== ''): ?><a class="btn gold" href="<?= View::e($buttonUrl) ?>"><?= View::e($buttonLabel) ?></a><?php endif; ?>
      </div>
    </div>
    <?php else: ?>
    <div class="market-cta">
      <div class="market-cta-body">
        <?php if ($heading !== ''): ?><h2><?= View::e($heading) ?></h2><?php endif; ?>
        <?php if ($text !== ''): ?><p><?= View::e($text) ?></p><?php endif; ?>
      </div>
      <?php if ($buttonLabel !== '' && $buttonUrl !== ''): ?><a class="btn gold" href="<?= View::e($buttonUrl) ?>"><?= View::e($buttonLabel) ?></a><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
