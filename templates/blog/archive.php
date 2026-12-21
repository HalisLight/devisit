<?php
use App\Core\Url;
use App\Core\View;

require __DIR__ . '/../partials/header.php';

$crumbs = [['Start', '/'], ['Aktuelles', !empty($filterAuthor) ? Url::archive() : null]];
if (!empty($filterAuthor)) {
    $crumbs[] = [$filterAuthor['name'], null];
}
$heroActions = !empty($filterAuthor)
    ? '<a class="btn btn-primary" href="' . View::e(Url::author($filterAuthor['slug'])) . '">Über den Autor</a> <a class="btn btn-outline" href="' . View::e(Url::archive()) . '">Alle Beiträge</a>'
    : '';
require __DIR__ . '/../partials/page-hero.php';
?>

    <section class="section">
      <div class="wrap">
<?php if (empty($cards)): ?>
        <p class="news-empty">Hier erscheinen bald die ersten Beiträge.</p>
<?php else: ?>
        <div class="news-grid" id="post-grid">
<?php foreach ($cards as $card): require __DIR__ . '/../partials/post-card.php'; endforeach; ?>
        </div>
<?php if ($totalPages > 1): ?>
        <nav class="pager" id="pager" aria-label="Seiten"<?= $nextUrl ? ' data-next="' . View::e($nextUrl) . '"' : '' ?>>
          <?php if ($prevUrl): ?><a class="btn btn-ghost" rel="prev" href="<?= View::e($prevUrl) ?>">← Neuer</a><?php endif; ?>
          <?php for ($p = 1; $p <= $totalPages; $p++): ?><a class="btn <?= $p === $page ? 'btn-primary' : 'btn-ghost' ?>"<?= $p === $page ? ' aria-current="page"' : '' ?> href="<?= View::e(Url::archive() . $pageUrl($p)) ?>"><?= $p ?></a><?php endfor; ?>
          <?php if ($nextUrl): ?><a class="btn btn-ghost" rel="next" href="<?= View::e($nextUrl) ?>">Älter →</a><?php endif; ?>
        </nav>
<?php if ($nextUrl): ?>
        <div class="load-more" id="load-more" hidden><button type="button" class="btn btn-dark">Weitere Beiträge laden</button></div>
        <script>
        // "Weitere laden": fetch the next list page and append its cards. Without JavaScript the numbered pages work as before.
        (function () {
          var pager = document.getElementById('pager'), box = document.getElementById('load-more'), grid = document.getElementById('post-grid');
          if (!pager || !box || !window.fetch || !window.DOMParser) return;
          var btn = box.querySelector('button'), label = btn.textContent;
          box.hidden = false;
          pager.hidden = true;
          btn.addEventListener('click', function () {
            var next = pager.getAttribute('data-next');
            if (!next) return;
            btn.disabled = true;
            btn.textContent = '…';
            fetch(next, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
              var doc = new DOMParser().parseFromString(html, 'text/html');
              doc.querySelectorAll('#post-grid > .news-card').forEach(function (c) { grid.appendChild(document.importNode(c, true)); });
              var np = doc.getElementById('pager');
              if (np && np.getAttribute('data-next')) { pager.setAttribute('data-next', np.getAttribute('data-next')); } else { box.remove(); }
              if (history.replaceState) history.replaceState(null, '', next);
              btn.disabled = false;
              btn.textContent = label;
            }).catch(function () { window.location.href = next; });
          });
        })();
        </script>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>
      </div>
    </section>
<?php require __DIR__ . '/../partials/footer.php'; ?>
