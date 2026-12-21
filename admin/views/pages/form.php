<?php
use App\Auth\Csrf;
use App\Core\Url;
use App\Core\View;
use App\Models\Page as PageModel;

require __DIR__ . '/../partials/chrome_start.php';

$isNew = $page === null;
$isSystem = $page && (int) $page['is_system'] === 1;
$action = $isNew ? '/admin/pages' : '/admin/pages/' . (int) $page['id'];
$otherLocale = $locale === 'ar' ? 'de' : 'ar';
$allPages = (new PageModel($pdo))->all();
$translationCandidates = array_filter($allPages, fn ($p) => $p['locale'] === $otherLocale && (!$page || (int) $p['id'] !== (int) $page['id']));
$linkedTranslationId = null;
if ($page && $page['translation_group_id']) {
    foreach ($allPages as $p) {
        if ($p['locale'] === $otherLocale && $p['translation_group_id'] === $page['translation_group_id']) {
            $linkedTranslationId = $p['id'];
        }
    }
}
?>
<h1><?= $isNew ? 'New page' : 'Edit page' ?></h1>
<?php if (!empty($error)): ?><p class="notice"><?= View::e($error) ?></p><?php endif; ?>

<form class="admin-form" method="post" action="<?= $action ?>">
  <?= Csrf::field() ?>
  <div class="admin-card">
    <label>Title<input type="text" name="title" required value="<?= View::e($page['title'] ?? '') ?>"></label>
    <?php if ($isSystem): ?>
      <p class="field-hint">This is one of the site's core pages — its URL slug (<strong><?= View::e($page['slug']) ?></strong>) is fixed and it cannot be deleted, only edited or unpublished.</p>
    <?php else: ?>
      <label>URL slug<input type="text" name="slug" value="<?= View::e($page['slug'] ?? '') ?>" placeholder="auto-generated from title if left empty"></label>
    <?php endif; ?>
    <input type="hidden" name="locale" value="de">
    <label>Status
      <select name="status">
        <option value="draft" <?= ($page['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
        <option value="published" <?= ($page['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
      </select>
    </label>
    <label>Publication date
      <input type="datetime-local" name="published_at" value="<?= !empty($page['published_at']) ? str_replace(' ', 'T', substr($page['published_at'], 0, 16)) : '' ?>"></label>
  </div>

  <?php require __DIR__ . '/../partials/seo_panel.php'; ?>

  <button type="submit" class="btn olive">Save page</button>
</form>

<?php if ($isNew): ?>
<div class="admin-card"><p class="field-hint">Save the page first to add content blocks.</p></div>
<?php else: ?>
<?php $ownerType = 'page'; $ownerId = (int) $page['id']; require __DIR__ . '/../partials/block_editor.php'; ?>
<?php endif; ?>

<?php require __DIR__ . '/../partials/chrome_end.php'; ?>
