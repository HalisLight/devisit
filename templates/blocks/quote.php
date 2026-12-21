<?php
use App\Core\View;

$quote = $quote ?? '';
$attribution = $attribution ?? '';
?>
<section class="section">
  <div class="wrap">
    <blockquote class="quote"><?= View::e($quote) ?></blockquote>
    <?php if ($attribution !== ''): ?><p class="quote-attribution"><?= View::e($attribution) ?></p><?php endif; ?>
  </div>
</section>
