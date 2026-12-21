<?php
use App\Core\View;

$image = $image ?? null;
$caption = $caption ?? '';
$sizeClass = ($size ?? 'contained') === 'full' ? ' full-bleed' : '';
if (!$image) {
    return;
}
?>
<section class="section">
  <div class="wrap">
    <figure class="block-image<?= $sizeClass ?>">
      <img src="<?= View::e($image['url'] ?? '') ?>" alt="<?= View::e($image['alt'] ?? '') ?>">
      <?php if ($caption !== ''): ?><figcaption><?= View::e($caption) ?></figcaption><?php endif; ?>
    </figure>
  </div>
</section>
