<?php
use App\Core\Url;

/*
 * Stand-alone 404 page in the DeVisIT design (no database needed, so it also works
 * when the request failed early).
 */
$siteSettings = ['company_info' => ['name' => 'DeVisIT']];
$nav = [
    ['label' => 'Start', 'url' => '/'],
    ['label' => 'Leistungen', 'url' => Url::page('leistungen')],
    ['label' => 'Unternehmen', 'url' => Url::page('unternehmen')],
    ['label' => 'Kontakt', 'url' => Url::page('kontakt'), 'cta' => true],
];
$seo = [
    'title' => 'Seite nicht gefunden | DeVisIT',
    'description' => 'Die angeforderte Seite gibt es nicht (mehr).',
    'robots' => 'noindex,follow',
    'canonical' => '/',
    'og_title' => 'Seite nicht gefunden',
    'og_description' => '',
];
$schemaHtml = '';
$crumbs = [['Start', '/'], ['404', null]];
$heroTitle = 'Dieser Baustein fehlt.';
$heroLead = 'Die Seite, die Sie suchen, gibt es nicht (mehr). Vielleicht wurde sie verschoben oder umbenannt.';
$heroActions = '<a class="btn btn-primary" href="/">Zur Startseite</a> <a class="btn btn-outline" href="' . Url::page('kontakt') . '">Kontakt</a>';
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/../partials/page-hero.php';
require __DIR__ . '/../partials/footer.php';
