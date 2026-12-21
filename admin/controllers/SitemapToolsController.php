<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Auth;
use App\Core\View;
use PDO;

final class SitemapToolsController
{
    public function __construct(private PDO $pdo, private array $config)
    {
    }

    public function index(): void
    {
        $auth = new Auth($this->pdo);
        View::renderAdmin('sitemap_tools/index', [
            'pageTitle' => 'Sitemap & robots',
            'activeNav' => 'sitemap',
            'currentUser' => $auth->user(),
            'baseUrl' => $this->config['app_url'],
        ]);
    }
}
