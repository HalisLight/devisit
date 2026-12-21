<?php
/** Expected: $seo (seo_meta row array or null) */
use App\Core\View;

$seo = $seo ?? [];
$get = static fn (string $key, $default = '') => $seo[$key] ?? $default;
?>
<div class="admin-card">
  <h3 style="margin-top:0">SEO</h3>
  <p class="field-hint">Leave any field empty to fall back to an automatically generated value.</p>
  <div class="admin-form">
    <label>Meta title<input type="text" name="seo[meta_title]" maxlength="255" value="<?= View::e($get('meta_title')) ?>"></label>
    <label>Meta description<textarea name="seo[meta_description]" maxlength="500"><?= View::e($get('meta_description')) ?></textarea></label>
    <label>Canonical URL <span class="field-hint">Leave empty to use this page/post's own URL.</span>
      <input type="text" name="seo[canonical_url]" value="<?= View::e($get('canonical_url')) ?>"></label>
    <label>Custom URL slug redirect (old URL) <span class="field-hint">If this content used to live at a different URL, enter it here to create a 301 redirect.</span>
      <input type="text" name="seo[redirect_from]" placeholder="/old-path"></label>
    <label style="display:flex;align-items:center;gap:8px"><input type="checkbox" name="seo[robots_index]" value="1" style="width:auto" <?= (int) $get('robots_index', 1) === 1 ? 'checked' : '' ?>> Allow search engines to index this page</label>
    <label style="display:flex;align-items:center;gap:8px"><input type="checkbox" name="seo[robots_follow]" value="1" style="width:auto" <?= (int) $get('robots_follow', 1) === 1 ? 'checked' : '' ?>> Allow search engines to follow links</label>
    <label>Focus keyword (internal only)<input type="text" name="seo[focus_keyword]" value="<?= View::e($get('focus_keyword')) ?>"></label>
    <label>Breadcrumb title<input type="text" name="seo[breadcrumb_title]" value="<?= View::e($get('breadcrumb_title')) ?>"></label>

    <fieldset>
      <legend>Open Graph (Facebook/LinkedIn)</legend>
      <label>OG title<input type="text" name="seo[og_title]" value="<?= View::e($get('og_title')) ?>"></label>
      <label>OG description<textarea name="seo[og_description]"><?= View::e($get('og_description')) ?></textarea></label>
      <label>OG image (media ID)<input type="number" min="1" name="seo[og_image_id]" value="<?= View::e((string) $get('og_image_id')) ?>"></label>
    </fieldset>

    <fieldset>
      <legend>Twitter / X card</legend>
      <label>Card title<input type="text" name="seo[twitter_title]" value="<?= View::e($get('twitter_title')) ?>"></label>
      <label>Card description<textarea name="seo[twitter_description]"><?= View::e($get('twitter_description')) ?></textarea></label>
      <label>Card image (media ID)<input type="number" min="1" name="seo[twitter_image_id]" value="<?= View::e((string) $get('twitter_image_id')) ?>"></label>
    </fieldset>

    <fieldset>
      <legend>Schema.org structured data</legend>
      <label style="display:flex;align-items:center;gap:8px"><input type="checkbox" name="seo[schema_enabled]" value="1" style="width:auto" <?= (int) $get('schema_enabled', 1) === 1 ? 'checked' : '' ?>> Output structured data (JSON-LD) for this content</label>
      <label>Advanced: custom JSON-LD <span class="field-hint">Optional. Must be valid JSON — added alongside the automatic structured data. Invalid JSON is rejected on save.</span>
        <textarea name="seo[custom_jsonld]" rows="4"><?= View::e($get('custom_jsonld')) ?></textarea></label>
    </fieldset>
  </div>
</div>
