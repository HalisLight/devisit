<?php
/**
 * Closes <main>, then the site footer in the DeVisIT design. Expected variables: $siteSettings
 */

use App\Core\Url;
use App\Core\View;

$company = $siteSettings['company_info']['legal_name'] ?? 'DeVisIT Consulting & Solutions GmbH';
$footerLinks = $siteSettings['footer_links'] ?? [
    ['label' => 'Impressum', 'url' => Url::page('impressum')],
    ['label' => 'Datenschutz', 'url' => Url::page('datenschutz')],
];
?>
  </main>

  <footer class="site-footer">
    <div class="wrap">
      <p>© <?= date('Y') ?> <?= View::e($company) ?></p>
      <ul>
<?php foreach ($footerLinks as $link): ?>
        <li><a href="<?= View::e($link['url']) ?>"><?= View::e($link['label']) ?></a></li>
<?php endforeach; ?>
      </ul>
    </div>
  </footer>

  <script src="<?= Url::asset('js/main.js') ?>" defer></script>
</body>
</html>
