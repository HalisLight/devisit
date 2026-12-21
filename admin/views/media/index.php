<?php
use App\Auth\Csrf;
use App\Core\Url;
use App\Core\View;

require __DIR__ . '/../partials/chrome_start.php';
?>
<h1>Media library</h1>
<p class="subtitle">Upload images for use as featured images, block images, logos and icons. Each item's ID is shown on its card — use that ID in the "Image" field of a post, page or block.</p>

<div class="admin-card">
  <h3 style="margin-top:0">Upload new image</h3>
  <form class="admin-form" method="post" action="/admin/media/upload" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <label>File (jpg, png, webp, gif, svg)
      <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.gif,.svg" required>
    </label>
    <label>Alt text <span class="field-hint">Describes the image for accessibility and SEO — required for meaningful images.</span>
      <input type="text" name="alt" maxlength="255">
    </label>
    <label>Title
      <input type="text" name="title" maxlength="255">
    </label>
    <label>Caption
      <textarea name="caption"></textarea>
    </label>
    <button class="btn olive" type="submit">Upload</button>
  </form>
</div>

<div class="admin-card">
  <h3 style="margin-top:0">Library (<?= count($items) ?>)</h3>
  <div class="media-grid">
    <?php foreach ($items as $item): ?>
    <div class="media-item">
      <img src="<?= Url::upload($item['path']) ?>" alt="<?= View::e($item['alt']) ?>" loading="lazy">
      <span class="media-item-name">#<?= (int) $item['id'] ?> · <?= View::e($item['filename']) ?></span>
      <span class="media-item-name"><?= (int) $item['width'] ?>×<?= (int) $item['height'] ?> · <?= number_format($item['size'] / 1024, 0) ?> KB</span>
      <details style="padding:8px">
        <summary style="cursor:pointer;font-size:12px;color:var(--muted)">Edit / delete</summary>
        <form method="post" action="/admin/media/<?= (int) $item['id'] ?>/update" style="margin-top:8px">
          <?= Csrf::field() ?>
          <input type="text" name="alt" value="<?= View::e($item['alt']) ?>" placeholder="Alt text" style="width:100%;margin-bottom:6px;font-size:12px;padding:6px">
          <input type="text" name="title" value="<?= View::e($item['title']) ?>" placeholder="Title" style="width:100%;margin-bottom:6px;font-size:12px;padding:6px">
          <button type="submit" class="admin-btn-secondary" style="width:100%;font-size:12px;padding:6px">Save</button>
        </form>
        <form method="post" action="/admin/media/<?= (int) $item['id'] ?>/delete" style="margin-top:6px" onsubmit="return confirm('Delete this image? This cannot be undone.');">
          <?= Csrf::field() ?>
          <button type="submit" class="admin-btn-danger" style="width:100%;font-size:12px;padding:6px">Delete</button>
        </form>
      </details>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/../partials/chrome_end.php'; ?>
