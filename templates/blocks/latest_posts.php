<?php
/**
 * Home page: the newest articles with a button to the news archive. Hidden while
 * there are no published articles yet.
 */
use App\Core\Url;
use App\Core\View;

if (empty($cards)) {
    return;
}
$sectionClass = ($variant ?? 'paper') === 'white' ? 'section' : 'section section-paper';
?>
    <section class="<?= $sectionClass ?> news-latest" aria-labelledby="news-latest-title">
      <div class="wrap">
        <div class="section-head">
          <h2 id="news-latest-title"><?= View::e(($heading ?? '') !== '' ? $heading : 'Aktuelles') ?></h2>
<?php if (!empty($intro)): ?>
          <p><?= View::e($intro) ?></p>
<?php endif; ?>
        </div>
        <div class="news-grid">
<?php foreach ($cards as $card): require __DIR__ . '/../partials/post-card.php'; endforeach; ?>
        </div>
        <div class="news-more"><a class="btn btn-dark" href="<?= View::e(Url::archive()) ?>"><?= View::e(($button_label ?? '') !== '' ? $button_label : 'Alle anzeigen') ?></a></div>
      </div>
    </section>
