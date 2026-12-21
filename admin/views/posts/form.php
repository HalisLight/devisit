<?php
use App\Auth\Csrf;
use App\Core\Url;
use App\Core\View;

require __DIR__ . '/../partials/chrome_start.php';

$isNew = $post === null;
$action = $isNew ? '/admin/posts' : '/admin/posts/' . (int) $post['id'];
?>
<h1><?= $isNew ? 'New post' : 'Edit post' ?></h1>
<?php if (!empty($error)): ?><p class="notice"><?= View::e($error) ?></p><?php endif; ?>

<form class="admin-form" method="post" action="<?= $action ?>">
  <?= Csrf::field() ?>

  <div class="admin-card">
    <label>Title<input type="text" name="title" required value="<?= View::e($post['title'] ?? '') ?>"></label>
    <label>URL slug <span class="field-hint">Final URL: <?= Url::post('{slug}', $locale) ?></span>
      <input type="text" name="slug" value="<?= View::e($post['slug'] ?? '') ?>" placeholder="auto-generated from title if left empty"></label>
    <input type="hidden" name="locale" value="de">
    <label>Excerpt <span class="field-hint">Used on the archive card and as the SEO description fallback.</span>
      <textarea name="excerpt"><?= View::e($post['excerpt'] ?? '') ?></textarea></label>
  </div>

  <div class="admin-card">
    <h3 style="margin-top:0">Publishing</h3>
    <label>Status
      <select name="status">
        <?php foreach (['draft' => 'Draft', 'scheduled' => 'Scheduled', 'published' => 'Published', 'unpublished' => 'Unpublished'] as $val => $lbl): ?>
        <option value="<?= $val ?>" <?= ($post['status'] ?? 'draft') === $val ? 'selected' : '' ?>><?= $lbl ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Publication date <span class="field-hint">Editable — used for display and sorting. Set automatically to now if left empty and status is Published.</span>
      <input type="datetime-local" name="published_at" value="<?= !empty($post['published_at']) ? str_replace(' ', 'T', substr($post['published_at'], 0, 16)) : '' ?>"></label>
    <label>Scheduled date/time <span class="field-hint">Required if status is Scheduled. The post publishes automatically once this time passes.</span>
      <input type="datetime-local" name="scheduled_at" value="<?= !empty($post['scheduled_at']) ? str_replace(' ', 'T', substr($post['scheduled_at'], 0, 16)) : '' ?>"></label>
    <label>Author
      <select name="author_id">
        <option value="">—</option>
        <?php foreach ($users as $user): ?>
        <option value="<?= (int) $user['id'] ?>" <?= (int) ($post['author_id'] ?? 0) === (int) $user['id'] ? 'selected' : '' ?>><?= View::e($user['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Display author override <span class="field-hint">Shown instead of the account name above, if set.</span>
      <input type="text" name="author_name_override" value="<?= View::e($post['author_name_override'] ?? '') ?>"></label>
  </div>

  <div class="admin-card">
    <h3 style="margin-top:0">Featured image</h3>
    <label>Media ID <span class="field-hint">Find the ID in the <a href="/admin/media" target="_blank">Media library</a>.</span>
      <input type="number" min="1" name="featured_image_id" value="<?= View::e((string) ($post['featured_image_id'] ?? '')) ?>"></label>
    <?php if ($featuredImage): ?><img src="<?= Url::upload($featuredImage['path']) ?>" alt="" style="height:100px;border-radius:12px;margin-top:8px"><?php endif; ?>
  </div>

  <div class="admin-card">
    <h3 style="margin-top:0">Categories & tags</h3>
    <p class="field-hint">Categories</p>
    <?php foreach ($categories as $cat): ?>
      <label style="display:inline-flex;align-items:center;gap:6px;margin-right:16px;width:auto">
        <input type="checkbox" name="category_ids[]" value="<?= (int) $cat['id'] ?>" style="width:auto" <?= in_array($cat['id'], $selectedCategoryIds, true) ? 'checked' : '' ?>>
        <?= View::e($cat['name']) ?>
      </label>
    <?php endforeach; ?>
    <label style="margin-top:16px">Tags <span class="field-hint">Comma-separated. New tags are created automatically.</span>
      <input type="text" name="tags" value="<?= View::e($selectedTagNames) ?>"></label>
  </div>

  <div class="admin-card">
    <h3 style="margin-top:0">Related posts</h3>
    <?php foreach ($relatedCandidates as $candidate): ?>
      <label style="display:inline-flex;align-items:center;gap:6px;margin-right:16px;width:auto">
        <input type="checkbox" name="related_ids[]" value="<?= (int) $candidate['id'] ?>" style="width:auto" <?= in_array($candidate['id'], $selectedRelatedIds, true) ? 'checked' : '' ?>>
        <?= View::e($candidate['title']) ?>
      </label>
    <?php endforeach; ?>
  </div>

  <?php require __DIR__ . '/../partials/seo_panel.php'; ?>

  <button type="submit" class="btn olive">Save post</button>
</form>

<?php if ($isNew): ?>
<div class="admin-card"><p class="field-hint">Save the post first to add content blocks (article body).</p></div>
<?php else: ?>
<?php $ownerType = 'post'; $ownerId = (int) $post['id']; require __DIR__ . '/../partials/block_editor.php'; ?>
<?php endif; ?>

<?php require __DIR__ . '/../partials/chrome_end.php'; ?>
