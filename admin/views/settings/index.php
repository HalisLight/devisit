<?php
use App\Auth\Csrf;
use App\Core\View;

require __DIR__ . '/../partials/chrome_start.php';

// Menu slots of the DeVisIT site. An empty label hides the item (Aktuelles is hidden for now).
$navSaved = [];
foreach ($navHeader ?: [] as $item) {
    $navSaved[$item['slug']] = $item['label'];
}
$navSlots = ['home' => 'Start', 'leistungen' => 'Leistungen', 'unternehmen' => 'Unternehmen', 'aktuelles' => '', 'kontakt' => 'Kontakt'];
$navRows = [];
foreach ($navSlots as $slug => $default) {
    $navRows[] = ['slug' => $slug, 'label' => $navHeader ? ($navSaved[$slug] ?? '') : $default];
}
?>
<h1>Global settings</h1>
<p class="subtitle">Shared across every page: navigation, footer, contact details, logo, and site-wide defaults.</p>

<form class="admin-form" method="post" action="/admin/settings">
  <?= Csrf::field() ?>

  <div class="admin-card">
    <h3 style="margin-top:0">Company information</h3>
    <label>Company name (short)<input type="text" name="company_name" value="<?= View::e($companyInfo['name'] ?? 'DeVisIT') ?>"></label>
    <label>Legal name <span class="field-hint">Shown in the footer (© year …).</span><input type="text" name="company_legal_name" value="<?= View::e($companyInfo['legal_name'] ?? 'DeVisIT Consulting & Solutions GmbH') ?>"></label>
    <label>Slogan <span class="field-hint">Under the logo in the header.</span><input type="text" name="company_slogan" value="<?= View::e($companyInfo['slogan'] ?? 'Für Ihre digitale Zukunft.') ?>"></label>
    <label>Contact email<input type="text" name="company_email" value="<?= View::e($companyInfo['email'] ?? '') ?>"></label>
    <label>Contact phone<input type="text" name="company_phone" value="<?= View::e($companyInfo['phone'] ?? '') ?>"></label>
    <label>Location<input type="text" name="company_location" value="<?= View::e($companyInfo['location'] ?? '') ?>"></label>
    <label>Social links <span class="field-hint">One URL per line (used for schema.org sameAs).</span>
      <?php $social = $companyInfo['social_links'] ?? []; for ($i = 0; $i < 4; $i++): ?>
      <input type="text" name="social_links[]" value="<?= View::e($social[$i] ?? '') ?>" style="margin-bottom:6px">
      <?php endfor; ?>
    </label>
  </div>

  <div class="admin-card">
    <h3 style="margin-top:0">Logo & favicon</h3>
    <label>Logo (media ID)<input type="number" min="1" name="logo_media_id" value="<?= View::e((string) $logoMediaId) ?>"></label>
    <label>Footer logo (media ID)<input type="number" min="1" name="footer_logo_media_id" value="<?= View::e((string) $footerLogoMediaId) ?>"></label>
    <label>Favicon (media ID)<input type="number" min="1" name="favicon_media_id" value="<?= View::e((string) $faviconMediaId) ?>"></label>
  </div>

  <div class="admin-card">
    <h3 style="margin-top:0">Main menu</h3>
    <p class="field-hint">Labels of the menu items, in this order. Leave a label empty to hide the item (e.g. "aktuelles" until it should appear in the menu). "kontakt" is always the highlighted button.</p>
    <?php foreach ($navRows as $item): ?>
    <input type="hidden" name="nav_slug[]" value="<?= View::e($item['slug']) ?>">
    <label><?= View::e($item['slug']) ?><input type="text" name="nav_label[]" value="<?= View::e($item['label']) ?>"></label>
    <?php endforeach; ?>
  </div>

  <div class="admin-card">
    <h3 style="margin-top:0">Default SEO</h3>
    <label>Fallback meta description <span class="field-hint">Used when a page/post has no meta description of its own.</span>
      <textarea name="default_meta_description"><?= View::e($defaultSeo['meta_description'] ?? '') ?></textarea></label>
    <label>Default sharing image (media ID) <span class="field-hint">Shown when a page is shared on LinkedIn, X or WhatsApp and has no own OG image. Ideally 1200&times;630 px.</span>
      <input type="number" min="1" name="og_image_media_id" value="<?= View::e((string) $ogImageMediaId) ?>"></label>
    <?php if (!empty($defaultSeo['og_image_url'])): ?>
    <p class="field-hint">Currently: <?= View::e($defaultSeo['og_image_url']) ?></p>
    <?php endif; ?>
  </div>

  <div class="admin-card">
    <h3 style="margin-top:0">Analytics / tracking code</h3>
    <p class="field-hint">Inserted as-is into every page's &lt;head&gt;. Only paste code from a source you trust — this is not sanitized like content-editor fields.</p>
    <textarea name="analytics_code" rows="4"><?= View::e($analyticsCode) ?></textarea>
  </div>

  <button type="submit" class="btn olive">Save settings</button>
</form>
<?php require __DIR__ . '/../partials/chrome_end.php'; ?>
