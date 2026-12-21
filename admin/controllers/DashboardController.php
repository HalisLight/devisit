<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Auth;
use App\Core\View;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use PDO;

final class DashboardController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(): void
    {
        $auth = new Auth($this->pdo);
        $postCounts = (new Post($this->pdo))->countByStatus();
        $pageCount = count((new Page($this->pdo))->all());
        $mediaCount = count((new Media($this->pdo))->all(1000));

        View::renderAdmin('dashboard', [
            'pageTitle' => 'Dashboard',
            'activeNav' => 'dashboard',
            'currentUser' => $auth->user(),
            'postCounts' => $postCounts,
            'pageCount' => $pageCount,
            'mediaCount' => $mediaCount,
        ]);
    }
}
