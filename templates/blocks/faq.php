<?php
use App\Core\View;

$heading = $heading ?? '';
$items = $items ?? [];
?>
<section class="section">
  <div class="wrap">
    <?php if ($heading !== ''): ?><div class="section-head"><h2><?= View::e($heading) ?></h2></div><?php endif; ?>
    <div class="faq-list">
      <?php foreach ($items as $item): ?>
      <details class="faq-item">
        <summary><?= View::e($item['question'] ?? '') ?></summary>
        <div class="faq-answer"><?= View::e($item['answer'] ?? '') ?></div>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
