<?php
declare(strict_types=1);

namespace App\Blocks;

use App\Models\ContentBlock;
use App\Models\ReusableBlock;
use PDO;

final class BlockRenderer
{
    private string $templatesPath;

    public function __construct(private PDO $pdo, string $templatesPath)
    {
        $this->templatesPath = rtrim($templatesPath, '/');
    }

    public function renderOwner(string $ownerType, int $ownerId): string
    {
        $blocks = (new ContentBlock($this->pdo))->forOwner($ownerType, $ownerId, true);
        $html = '';
        foreach ($blocks as $block) {
            $html .= $this->renderBlock($block['type'], $block['data']);
        }
        return $html;
    }

    public function renderBlock(string $type, array $data): string
    {
        if ($type === 'reusable' && !empty($data['reusable_block_id'])) {
            $reusable = (new ReusableBlock($this->pdo))->find((int) $data['reusable_block_id']);
            if (!$reusable) {
                return '';
            }
            $type = $reusable['type'];
            $data = $reusable['data'];
        }

        if (!BlockRegistry::exists($type)) {
            return '';
        }

        // Dynamic block: the newest published articles, rendered as cards.
        if ($type === 'latest_posts') {
            $data['cards'] = $this->latestCards(3);
        }

        $file = $this->templatesPath . '/' . $type . '.php';
        if (!is_file($file)) {
            return '';
        }

        ob_start();
        (static function (string $__file, array $data) {
            extract($data, EXTR_SKIP);
            require $__file;
        })($file, $data);
        return (string) ob_get_clean();
    }

    private function latestCards(int $limit): array
    {
        $categories = new \App\Models\Category($this->pdo);
        $media = new \App\Models\Media($this->pdo);
        return array_map(
            fn (array $post) => \App\Controllers\BlogController::card($post, 'de', $categories, $media),
            (new \App\Models\Post($this->pdo))->published('de', $limit, 0)
        );
    }
}
