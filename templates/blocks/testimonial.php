<?php
use App\Core\View;

$quote = $quote ?? '';
$name = $name ?? '';
$role = $role ?? '';
$photo = $photo ?? null;
?>
<section class="section soft">
  <div class="wrap">
    <div class="testimonial-card">
      <?php if ($photo): ?><img class="testimonial-photo" src="<?= View::e($photo['url'] ?? '') ?>" alt="<?= View::e($photo['alt'] ?? $name) ?>"><?php endif; ?>
      <div>
        <blockquote class="quote"><?= View::e($quote) ?></blockquote>
        <?php if ($name !== ''): ?><p class="testimonial-name"><strong><?= View::e($name) ?></strong><?php if ($role !== ''): ?> — <?= View::e($role) ?><?php endif; ?></p><?php endif; ?>
      </div>
    </div>
  </div>
</section>
