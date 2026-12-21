<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Csrf;
use App\Blocks\BlockFormRenderer;
use App\Blocks\BlockRegistry;
use App\Core\Request;
use App\Core\Response;
use App\Models\ContentBlock;
use App\Models\Media;
use PDO;

final class BlockController
{
    public function __construct(private PDO $pdo)
    {
    }

    private function ownerEditUrl(string $ownerType, int $ownerId): string
    {
        return $ownerType === 'post' ? "/admin/posts/{$ownerId}/edit" : "/admin/pages/{$ownerId}/edit";
    }

    public function add(string $ownerType, int $ownerId): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        $type = Request::input('type', '');
        if (!$type || !BlockRegistry::exists($type)) {
            Response::redirect($this->ownerEditUrl($ownerType, $ownerId));
        }

        $model = new ContentBlock($this->pdo);
        $existing = $model->forOwner($ownerType, $ownerId);
        $position = count($existing);
        $model->add($ownerType, $ownerId, $type, [], $position);

        Response::redirect($this->ownerEditUrl($ownerType, $ownerId) . '#blocks');
    }

    public function update(int $blockId): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        $model = new ContentBlock($this->pdo);
        $block = $model->find($blockId);
        if (!$block) {
            Response::notFound();
        }

        $raw = Request::inputArray('block');
        // Media usage is tracked against the content_blocks row itself ('block' + its own id),
        // not the page/post it belongs to — those are separate id spaces.
        $data = BlockFormRenderer::parseSubmitted($block['type'], $raw, $this->pdo, 'block', $blockId);
        $visible = Request::input('visible') === '1';
        $model->update($blockId, $data, $visible);

        Response::redirect($this->ownerEditUrl($block['owner_type'], (int) $block['owner_id']) . '#blocks');
    }

    public function delete(int $blockId): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        $model = new ContentBlock($this->pdo);
        $block = $model->find($blockId);
        if (!$block) {
            Response::notFound();
        }
        (new Media($this->pdo))->clearUsageFor('block', $blockId);
        $model->delete($blockId);
        Response::redirect($this->ownerEditUrl($block['owner_type'], (int) $block['owner_id']) . '#blocks');
    }

    public function move(int $blockId, string $direction): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        $model = new ContentBlock($this->pdo);
        $block = $model->find($blockId);
        if (!$block) {
            Response::notFound();
        }

        $siblings = $model->forOwner($block['owner_type'], (int) $block['owner_id']);
        $ids = array_column($siblings, 'id');
        $index = array_search($blockId, $ids, true);

        if ($index !== false) {
            $swapWith = $direction === 'up' ? $index - 1 : $index + 1;
            if ($swapWith >= 0 && $swapWith < count($ids)) {
                [$ids[$index], $ids[$swapWith]] = [$ids[$swapWith], $ids[$index]];
                $model->reorder($ids);
            }
        }

        Response::redirect($this->ownerEditUrl($block['owner_type'], (int) $block['owner_id']) . '#blocks');
    }
}
