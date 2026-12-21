<?php
require __DIR__ . '/../partials/header.php';
?>
<?php if (!empty($isPreview)): ?>
    <div class="preview-note">Vorschau: Diese Seite ist noch nicht veröffentlicht.</div>
<?php endif; ?>
<?= $bodyHtml ?>
<?php require __DIR__ . '/../partials/footer.php'; ?>
