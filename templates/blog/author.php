<?php
use App\Core\Url;
use App\Core\View;

require __DIR__ . '/../partials/header.php';

$crumbs = [['Start', '/'], ['Aktuelles', Url::archive()], [$name, null]];
$heroTitle = $name;
$heroLead = $role;
require __DIR__ . '/../partials/page-hero.php';
?>

    <section class="section">
      <div class="wrap news-profile">
        <img src="<?= View::e($author['photo']) ?>" alt="Porträt von <?= View::e($name) ?>" width="320" height="300" loading="lazy">
        <div>
          <div class="prose"><?= $bio ?></div>
          <div class="hero-actions">
<?php if (!empty($author['linkedin'])): ?>
            <a class="btn btn-ghost" href="<?= View::e($author['linkedin']) ?>" target="_blank" rel="noopener">LinkedIn</a>
<?php endif; ?>
<?php if ($total > 0): ?>
            <a class="btn btn-primary" href="<?= View::e($allUrl) ?>">Alle Beiträge (<?= (int) $total ?>)</a>
<?php endif; ?>
          </div>
        </div>
      </div>
    </section>

    <section class="section section-paper">
      <div class="wrap">
        <div class="section-head"><h2>Neueste Beiträge</h2></div>
<?php if (empty($cards)): ?>
        <p class="news-empty">Noch keine Beiträge veröffentlicht.</p>
<?php else: ?>
        <div class="news-grid">
<?php foreach ($cards as $card): require __DIR__ . '/../partials/post-card.php'; endforeach; ?>
        </div>
<?php endif; ?>
      </div>
    </section>
<?php require __DIR__ . '/../partials/footer.php'; ?>
