<?php
use App\Core\Url;
use App\Core\View;

require __DIR__ . '/../partials/header.php';

$dateLabel = '';
$dateIso = '';
if (!empty($post['published_at']) && ($ts = strtotime($post['published_at'] . ' UTC'))) {
    $dateLabel = date('d.m.Y', $ts);
    $dateIso = gmdate('Y-m-d', $ts);
}
$authorHtml = !empty($authorProfile)
    ? '<a href="' . View::e(Url::author($authorProfile['slug'])) . '">' . View::e($authorName) . '</a>'
    : View::e($authorName);
$heroMeta = $authorHtml
    . ($dateLabel !== '' ? ' · <time datetime="' . View::e($dateIso) . '">' . View::e($dateLabel) . '</time>' : '')
    . implode('', array_map(static fn ($c) => ' · ' . View::e($c['name']), $categories));
?>
<?php if ($isPreview): ?>
    <div class="preview-note">Vorschau: Dieser Beitrag ist noch nicht veröffentlicht.</div>
<?php endif; ?>
<?php
$crumbs = [['Start', '/'], ['Aktuelles', Url::archive()], [$post['title'], null]];
$heroTitle = $post['title'];
$heroLead = $post['excerpt'] ?? '';
require __DIR__ . '/../partials/page-hero.php';
?>

    <article class="section news-article">
      <div class="wrap">
<?php if (!empty($featuredImage)): ?>
        <img class="news-hero-img" src="<?= Url::upload($featuredImage['path']) ?>" alt="<?= View::e($featuredImage['alt']) ?>">
<?php endif; ?>
        <div class="prose news-body">
<?= $bodyHtml ?>
        </div>
<?php if (!empty($tags)): ?>
        <ul class="chips news-tags">
<?php foreach ($tags as $tag): ?>
          <li><span><?= View::e($tag['name']) ?></span></li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
<?php if (!empty($authorProfile)): ?>
        <aside class="news-author">
          <a href="<?= View::e(Url::author($authorProfile['slug'])) ?>"><img src="<?= View::e($authorProfile['photo']) ?>" alt="<?= View::e($authorName) ?>" width="88" height="88" loading="lazy"></a>
          <div>
            <p class="news-author-label">Über den Autor</p>
            <p class="news-author-name"><a href="<?= View::e(Url::author($authorProfile['slug'])) ?>"><?= View::e($authorName) ?></a></p>
            <p><?= View::e($authorProfile['role']) ?></p>
          </div>
        </aside>
<?php endif; ?>
      </div>
    </article>

<?php if (!empty($relatedCards)): ?>
    <section class="section section-paper">
      <div class="wrap">
        <div class="section-head">
          <h2>Weitere Beiträge</h2>
          <p>Mehr Einordnung und Praxiswissen rund um die digitale Transformation.</p>
        </div>
        <div class="news-grid">
<?php foreach ($relatedCards as $card): require __DIR__ . '/../partials/post-card.php'; endforeach; ?>
        </div>
        <div class="news-more"><a class="btn btn-dark" href="<?= View::e(Url::archive()) ?>">Alle Beiträge anzeigen</a></div>
      </div>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../partials/footer.php'; ?>
