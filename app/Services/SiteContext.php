<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Url;
use App\Models\Setting;
use PDO;

/** Assembles the shared header/footer data (nav, site settings) every public template needs. */
final class SiteContext
{
    /**
     * Main navigation of the DeVisIT site. "Aktuelles" is not in the menu yet: the latest
     * articles appear on the home page. Add ['label' => 'Aktuelles', 'slug' => 'aktuelles']
     * (here or in Admin > Settings) to show it.
     */
    private const DEFAULT_NAV = [
        ['label' => 'Start', 'slug' => 'home'],
        ['label' => 'Leistungen', 'slug' => 'leistungen'],
        ['label' => 'Unternehmen', 'slug' => 'unternehmen'],
        ['label' => 'Kontakt', 'slug' => 'kontakt', 'cta' => true],
    ];

    public static function build(PDO $pdo, string $locale): array
    {
        $settingModel = new Setting($pdo);
        $siteSettings = $settingModel->allForLocale($locale);

        $navConfig = $siteSettings['nav_header'] ?? self::DEFAULT_NAV;
        $nav = [];
        foreach ($navConfig as $item) {
            $slug = $item['slug'] ?? 'home';
            $url = $slug === 'aktuelles' ? Url::archive($locale) : Url::page($slug, $locale);
            // The contact link is the highlighted button, also when the menu comes from the settings.
            $nav[] = ['label' => $item['label'], 'url' => $url, 'cta' => !empty($item['cta']) || $slug === 'kontakt'];
        }

        return ['nav' => $nav, 'siteSettings' => $siteSettings];
    }
}
