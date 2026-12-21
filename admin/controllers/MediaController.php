<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Auth;
use App\Auth\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Media;
use App\Services\ImageService;
use PDO;

final class MediaController
{
    public function __construct(private PDO $pdo, private array $config)
    {
    }

    public function index(): void
    {
        $auth = new Auth($this->pdo);
        $mediaModel = new Media($this->pdo);

        View::renderAdmin('media/index', [
            'pageTitle' => 'Media library',
            'activeNav' => 'media',
            'currentUser' => $auth->user(),
            'items' => $mediaModel->all(300),
            'flash' => $_SESSION['_flash'] ?? null,
        ]);
        unset($_SESSION['_flash']);
    }

    public function upload(): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        $auth = new Auth($this->pdo);
        $file = Request::file('file');

        if (!$file) {
            $_SESSION['_flash'] = 'No file selected.';
            Response::redirect('/admin/media');
        }

        try {
            $service = new ImageService($this->config['uploads_path'], $this->config['upload_max_bytes']);
            $result = $service->store($file);

            $mediaModel = new Media($this->pdo);
            $mediaModel->create([
                'filename' => $result['filename'],
                'path' => $result['path'],
                'webp_path' => $result['webp_path'],
                'mime' => $result['mime'],
                'size' => $result['size'],
                'width' => $result['width'],
                'height' => $result['height'],
                'alt' => Request::input('alt', ''),
                'title' => Request::input('title', ''),
                'caption' => Request::input('caption', ''),
                'created_by' => $auth->id(),
            ]);
            $_SESSION['_flash'] = 'Image uploaded.';
        } catch (\RuntimeException $e) {
            $_SESSION['_flash'] = 'Upload failed: ' . $e->getMessage();
        }

        Response::redirect('/admin/media');
    }

    public function update(int $id): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        (new Media($this->pdo))->updateMeta(
            $id,
            Request::input('alt', ''),
            Request::input('title', ''),
            Request::input('caption', '')
        );
        $_SESSION['_flash'] = 'Media details updated.';
        Response::redirect('/admin/media');
    }

    public function delete(int $id): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        $mediaModel = new Media($this->pdo);
        $item = $mediaModel->find($id);
        if ($item && $mediaModel->delete($id)) {
            $absolute = $this->config['uploads_path'] . '/' . $item['path'];
            if (is_file($absolute)) {
                unlink($absolute);
            }
            if (!empty($item['webp_path'])) {
                $webpAbsolute = $this->config['uploads_path'] . '/' . $item['webp_path'];
                if (is_file($webpAbsolute)) {
                    unlink($webpAbsolute);
                }
            }
            $_SESSION['_flash'] = 'Image deleted.';
        } else {
            $_SESSION['_flash'] = 'This image is still in use and cannot be deleted.';
        }
        Response::redirect('/admin/media');
    }
}
