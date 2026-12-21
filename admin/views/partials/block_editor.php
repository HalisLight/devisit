<?php
/**
 * Expected: $ownerType ('page'|'post'), $ownerId (int), $pdo (PDO)
 */
use App\Auth\Csrf;
use App\Blocks\BlockFormRenderer;
use App\Blocks\BlockRegistry;
use App\Core\View;
use App\Models\ContentBlock;

$blocks = (new ContentBlock($pdo))->forOwner($ownerType, $ownerId);
?>
<div id="blocks" class="admin-card">
  <h3 style="margin-top:0">Content blocks</h3>
  <p class="field-hint">Build the body content from controlled blocks below. Each block only exposes safe fields (text, images, links) — layout and styling stay locked to the site design.</p>

  <div class="admin-block-list">
    <?php foreach ($blocks as $index => $block): ?>
    <details class="admin-block-row" style="flex-direction:column;align-items:stretch">
      <summary style="cursor:pointer;display:flex;justify-content:space-between;align-items:center">
        <span class="block-type-label"><?= View::e(BlockRegistry::labelFor($block['type'])) ?><?= $block['visible'] ? '' : ' (hidden)' ?></span>
        <span class="block-actions">
          <form method="post" action="/admin/blocks/<?= (int) $block['id'] ?>/move-up" style="display:inline">
            <?= Csrf::field() ?><button type="submit" <?= $index === 0 ? 'disabled' : '' ?>>↑</button>
          </form>
          <form method="post" action="/admin/blocks/<?= (int) $block['id'] ?>/move-down" style="display:inline">
            <?= Csrf::field() ?><button type="submit" <?= $index === count($blocks) - 1 ? 'disabled' : '' ?>>↓</button>
          </form>
          <form method="post" action="/admin/blocks/<?= (int) $block['id'] ?>/delete" style="display:inline" onsubmit="return confirm('Remove this block?');">
            <?= Csrf::field() ?><button type="submit">Remove</button>
          </form>
        </span>
      </summary>
      <form class="admin-form" method="post" action="/admin/blocks/<?= (int) $block['id'] ?>/update" style="margin-top:14px">
        <?= Csrf::field() ?>
        <label style="display:flex;align-items:center;gap:8px">
          <input type="checkbox" name="visible" value="1" style="width:auto" <?= $block['visible'] ? 'checked' : '' ?>> Visible on the live page
        </label>
        <?= BlockFormRenderer::render('block', $block['type'], $block['data'], $pdo) ?>
        <button type="submit" class="btn olive">Save block</button>
      </form>
    </details>
    <?php endforeach; ?>
    <?php if (empty($blocks)): ?><p class="field-hint">No blocks yet — add one below.</p><?php endif; ?>
  </div>

  <form method="post" action="/admin/blocks/<?= View::e($ownerType) ?>/<?= $ownerId ?>/add" style="display:flex;gap:10px;align-items:flex-end">
    <?= Csrf::field() ?>
    <label style="flex:1;margin:0">Add block
      <select name="type">
        <?php foreach (BlockRegistry::types() as $key => $def): ?>
          <option value="<?= View::e($key) ?>"><?= View::e($def['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button type="submit" class="admin-btn-secondary">Add</button>
  </form>
</div>
