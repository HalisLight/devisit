<?php
/**
 * One article card (news list, author page, "Weitere Beiträge", home page).
 * Expects $card: title, url, excerpt, image?, pill?, published_at?, author?, author_url?
 */
use App\Core\View;

$cardDate = '';
$cardIso = '';
if (!empty($card['published_at']) && ($ts = strtotime($card['published_at'] . ' UTC'))) {
    $cardDate = date('d.m.Y', $ts);
    $cardIso = gmdate('Y-m-d', $ts);
}
?>
          <article class="news-card">
<?php if (!empty($card['image'])): ?>
            <img class="news-card-img" src="<?= View::e($card['image']) ?>" alt="" loading="lazy">
<?php endif; ?>
<?php if (!empty($card['pill'])): ?>
            <span class="news-pill"><?= View::e($card['pill']) ?></span>
<?php endif; ?>
            <h3><a href="<?= View::e($card['url']) ?>"><?= View::e($card['title']) ?></a></h3>
<?php if (!empty($card['excerpt'])): ?>
            <p><?= View::e($card['excerpt']) ?></p>
<?php endif; ?>
<?php if ($cardDate !== '' || !empty($card['author'])): ?>
            <p class="news-card-meta">
              <?php if ($cardDate !== ''): ?><time datetime="<?= View::e($cardIso) ?>"><?= View::e($cardDate) ?></time><?php endif; ?><?php if ($cardDate !== '' && !empty($card['author'])): ?> · <?php endif; ?><?php if (!empty($card['author'])): ?><?= View::e($card['author']) ?><?php endif; ?>

            </p>
<?php endif; ?>
          </article>
