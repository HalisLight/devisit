<?php
use App\Core\View;

require __DIR__ . '/../partials/chrome_start.php';

$renderDupes = static function (array $rows, string $column) {
    if (empty($rows)) {
        echo '<p class="field-hint">No duplicates found.</p>';
        return;
    }
    echo '<table class="admin-table"><thead><tr><th>Value</th><th>Count</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr><td>' . View::e($row[$column]) . '</td><td>' . (int) $row['c'] . '</td></tr>';
    }
    echo '</tbody></table>';
};
?>
<h1>SEO & Schema overview</h1>
<p class="subtitle">Every page and post has its own SEO panel with automatic fallback values. This page flags duplicates worth reviewing.</p>

<div class="admin-card">
  <h3 style="margin-top:0">Duplicate meta titles</h3>
  <?php $renderDupes($duplicateTitles, 'meta_title'); ?>
</div>
<div class="admin-card">
  <h3 style="margin-top:0">Duplicate meta descriptions</h3>
  <?php $renderDupes($duplicateDescriptions, 'meta_description'); ?>
</div>
<div class="admin-card">
  <h3 style="margin-top:0">Duplicate canonical URLs</h3>
  <?php $renderDupes($duplicateCanonicals, 'canonical_url'); ?>
</div>
<?php require __DIR__ . '/../partials/chrome_end.php'; ?>
