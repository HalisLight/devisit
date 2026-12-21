<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Auth;
use App\Auth\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Url;
use App\Core\View;
use App\Models\Media;
use App\Models\Setting;
use PDO;

final class SettingsController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(): void
    {
        $auth = new Auth($this->pdo);
        $settingModel = new Setting($this->pdo);

        View::renderAdmin('settings/index', [
            'pageTitle' => 'Global settings',
            'activeNav' => 'settings',
            'currentUser' => $auth->user(),
            'companyInfo' => $settingModel->get('company_info', 'all', []),
            'defaultSeo' => $settingModel->get('default_seo', 'all', []),
            'ogImageMediaId' => $settingModel->get('og_image_media_id', 'all', ''),
            'analyticsCode' => $settingModel->get('analytics_code', 'all', ''),
            'logoMediaId' => $settingModel->get('logo_media_id', 'all', ''),
            'faviconMediaId' => $settingModel->get('favicon_media_id', 'all', ''),
            'footerLogoMediaId' => $settingModel->get('footer_logo_media_id', 'all', ''),
            'navHeader' => $settingModel->get('nav_header', 'all', []),
            'flash' => $_SESSION['_flash'] ?? null,
        ]);
        unset($_SESSION['_flash']);
    }

    public function update(): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }

        $settingModel = new Setting($this->pdo);
        $mediaModel = new Media($this->pdo);

        // Keep stored values that this form does not show (e.g. the default logo path).
        $companyInfo = array_merge($settingModel->get('company_info', 'all', []) ?: [], [
            'name' => Request::input('company_name', 'DeVisIT'),
            'legal_name' => Request::input('company_legal_name', ''),
            'slogan' => Request::input('company_slogan', ''),
            'email' => Request::input('company_email', ''),
            'phone' => Request::input('company_phone', ''),
            'location' => Request::input('company_location', ''),
            'social_links' => array_values(array_filter(array_map('trim', Request::inputArray('social_links')))),
        ]);
        $logoId = (int) Request::input('logo_media_id', '0');
        if ($logoId > 0 && ($media = $mediaModel->find($logoId))) {
            $companyInfo['logo_url'] = Url::upload($media['path']);
            $settingModel->set('logo_url', Url::upload($media['path']), 'all');
            $mediaModel->markUsage($logoId, 'setting', 1, 'logo');
        }
        $settingModel->set('company_info', $companyInfo, 'all');
        $settingModel->set('logo_media_id', (string) $logoId, 'all');

        $faviconId = (int) Request::input('favicon_media_id', '0');
        $settingModel->set('favicon_media_id', (string) $faviconId, 'all');
        if ($faviconId > 0 && ($media = $mediaModel->find($faviconId))) {
            $settingModel->set('favicon_url', Url::upload($media['path']), 'all');
            $mediaModel->markUsage($faviconId, 'setting', 1, 'favicon');
        }

        $footerLogoId = (int) Request::input('footer_logo_media_id', '0');
        $settingModel->set('footer_logo_media_id', (string) $footerLogoId, 'all');
        if ($footerLogoId > 0 && ($media = $mediaModel->find($footerLogoId))) {
            $settingModel->set('footer_logo_url', Url::upload($media['path']), 'all');
            $mediaModel->markUsage($footerLogoId, 'setting', 1, 'footer_logo');
        }

        // Site-wide social sharing image, used whenever a page/post has none of its own.
        $ogImageId = (int) Request::input('og_image_media_id', '0');
        $settingModel->set('og_image_media_id', (string) $ogImageId, 'all');
        $ogImageUrl = (string) (($settingModel->get('default_seo', 'all', []) ?: [])['og_image_url'] ?? '');
        if ($ogImageId > 0 && ($media = $mediaModel->find($ogImageId))) {
            $ogImageUrl = Url::upload($media['path']);
            $mediaModel->markUsage($ogImageId, 'setting', 1, 'og_image');
        }

        $settingModel->set('default_seo', [
            'meta_description' => Request::input('default_meta_description', ''),
            'og_image_url' => $ogImageUrl,
        ], 'all');

        $settingModel->set('analytics_code', Request::input('analytics_code', ''), 'all');

        // Main menu: one row per slot; an empty label hides the item.
        $labels = Request::inputArray('nav_label');
        $nav = [];
        foreach (Request::inputArray('nav_slug') as $i => $slug) {
            if (trim((string) ($labels[$i] ?? '')) !== '') {
                $nav[] = ['label' => trim((string) $labels[$i]), 'slug' => (string) $slug];
            }
        }
        if ($nav) {
            $settingModel->set('nav_header', $nav, 'all');
        }

        $_SESSION['_flash'] = 'Settings saved.';
        Response::redirect('/admin/settings');
    }
}
