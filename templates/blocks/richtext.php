<?php
// $content has already been sanitized (App\Support\Sanitizer::richText) before being stored,
// so it is safe to output as-is here.
$content = $content ?? '';
?>
<section class="section">
  <div class="wrap prose">
    <?= $content ?>
  </div>
</section>
