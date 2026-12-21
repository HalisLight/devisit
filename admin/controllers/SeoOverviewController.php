<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Auth;
use App\Models\SeoMeta;
use PDO;

final class SeoOverviewController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(): void
    {
        $auth = new Auth($this->pdo);
        $seoModel = new SeoMeta($this->pdo);

        \App\Core\View::renderAdmin('seo/index', [
            'pageTitle' => 'SEO & Schema overview',
            'activeNav' => 'seo',
            'currentUser' => $auth->user(),
            'duplicateTitles' => $seoModel->findDuplicates('meta_title'),
            'duplicateDescriptions' => $seoModel->findDuplicates('meta_description'),
            'duplicateCanonicals' => $seoModel->findDuplicates('canonical_url'),
        ]);
    }
}
