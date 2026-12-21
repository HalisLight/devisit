<?php
use App\Core\View;

$buttons = $buttons ?? [];
$alignClass = ($align ?? 'left') === 'center' ? ' center' : '';
?>
<section class="section">
  <div class="wrap">
    <div class="hero-actions<?= $alignClass ?>">
      <?php foreach ($buttons as $button):
          $style = in_array($button['style'] ?? 'default', ['gold', 'ghost'], true) ? ' ' . $button['style'] : '';
      ?>
      <a class="btn<?= $style ?>" href="<?= View::e($button['url'] ?? '') ?>"><?= View::e($button['label'] ?? '') ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
