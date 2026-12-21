<?php
/**
 * Dark page header with the dotted grid, breadcrumb, H1 and lead (as on the DeVisIT subpages).
 * Expects $crumbs (list of [label, url|null]), $heroTitle, $heroLead (optional), $heroMeta (optional HTML).
 */
use App\Core\View;
?>
    <section class="page-hero page-hero-text">
      <svg class="hero-grid" data-parallax="0.2" aria-hidden="true" focusable="false">
        <defs>
          <pattern id="iso-dots" width="55.4" height="32" patternUnits="userSpaceOnUse">
            <circle cx="0" cy="0" r="1.4" fill="rgba(255,255,255,0.13)"/>
            <circle cx="27.7" cy="16" r="1.4" fill="rgba(255,255,255,0.13)"/>
          </pattern>
        </defs>
        <rect x="0" y="-20%" width="100%" height="140%" fill="url(#iso-dots)"/>
      </svg>
      <div class="wrap">
        <div>
          <nav class="breadcrumb" aria-label="Brotkrumen">
            <ol>
<?php foreach ($crumbs as [$label, $url]): ?>
              <?= $url !== null ? '<li><a href="' . View::e($url) . '">' . View::e($label) . '</a></li>' : '<li aria-current="page">' . View::e($label) . '</li>' ?>

<?php endforeach; ?>
            </ol>
          </nav>
          <h1><?= View::e($heroTitle) ?></h1>
<?php if (!empty($heroLead)): ?>
          <p class="lead"><?= View::e($heroLead) ?></p>
<?php endif; ?>
<?php if (!empty($heroMeta)): ?>
          <p class="news-meta"><?= $heroMeta ?></p>
<?php endif; ?>
<?php if (!empty($heroActions)): ?>
          <div class="hero-actions"><?= $heroActions ?></div>
<?php endif; ?>
        </div>
      </div>
    </section>
