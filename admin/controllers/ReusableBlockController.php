<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Auth;
use App\Auth\Csrf;
use App\Blocks\BlockFormRenderer;
use App\Blocks\BlockRegistry;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\ReusableBlock;
use App\Support\Validator;
use PDO;

final class ReusableBlockController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(): void
    {
        $auth = new Auth($this->pdo);
        View::renderAdmin('reusable_blocks/index', [
            'pageTitle' => 'Reusable blocks',
            'activeNav' => 'reusable',
            'currentUser' => $auth->user(),
            'items' => (new ReusableBlock($this->pdo))->all(),
            'blockTypes' => BlockRegistry::types(),
            'flash' => $_SESSION['_flash'] ?? null,
        ]);
        unset($_SESSION['_flash']);
    }

    public function create(): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        $name = Request::input('name', '');
        $type = Request::input('type', '');
        if (!Validator::required($name) || !BlockRegistry::exists($type)) {
            $_SESSION['_flash'] = 'Name and a valid block type are required.';
            Response::redirect('/admin/reusable-blocks');
        }
        (new ReusableBlock($this->pdo))->create($name, $type, []);
        $_SESSION['_flash'] = 'Reusable block created — edit its content from any page/post that uses it via its type-specific fields (edit support coming from the block editor).';
        Response::redirect('/admin/reusable-blocks');
    }

    public function delete(int $id): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        (new \App\Models\Media($this->pdo))->clearUsageFor('reusable_block', $id);
        (new ReusableBlock($this->pdo))->delete($id);
        $_SESSION['_flash'] = 'Reusable block deleted.';
        Response::redirect('/admin/reusable-blocks');
    }

    public function edit(int $id): void
    {
        $auth = new Auth($this->pdo);
        $model = new ReusableBlock($this->pdo);
        $item = $model->find($id);
        if (!$item) {
            Response::notFound();
        }
        View::renderAdmin('reusable_blocks/edit', [
            'pageTitle' => 'Edit reusable block',
            'activeNav' => 'reusable',
            'currentUser' => $auth->user(),
            'pdo' => $this->pdo,
            'item' => $item,
        ]);
    }

    public function update(int $id): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        $model = new ReusableBlock($this->pdo);
        $item = $model->find($id);
        if (!$item) {
            Response::notFound();
        }
        $name = Request::input('name', $item['name']);
        $raw = Request::inputArray('block');
        $data = BlockFormRenderer::parseSubmitted($item['type'], $raw, $this->pdo, 'reusable_block', $id);
        $model->update($id, $name, $data);
        $_SESSION['_flash'] = 'Reusable block updated.';
        Response::redirect('/admin/reusable-blocks');
    }
}
