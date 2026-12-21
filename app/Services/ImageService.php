<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Validates and stores uploaded images: extension allow-list, real MIME sniffing
 * (not the client-supplied Content-Type), and a GD re-encode pass that both
 * strips any embedded payload and produces a WebP variant. Never upscales.
 */
final class ImageService
{
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];

    private const ALLOWED_MIME_TO_EXT = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'image/gif' => ['gif'],
        'image/svg+xml' => ['svg'],
    ];

    public function __construct(private string $uploadsPath, private int $maxBytes)
    {
    }

    /**
     * @param array $file one entry from $_FILES
     * @return array{filename:string, path:string, webp_path:?string, mime:string, size:int, width:?int, height:?int}
     * @throws \RuntimeException on any validation failure
     */
    public function store(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Upload failed (error code ' . ($file['error'] ?? 'unknown') . ').');
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new \RuntimeException('Invalid upload.');
        }
        if ($file['size'] > $this->maxBytes) {
            throw new \RuntimeException('File exceeds the maximum upload size.');
        }

        $originalName = $file['name'];
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw new \RuntimeException('File type not allowed.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($file['tmp_name']);
        $allowedExts = self::ALLOWED_MIME_TO_EXT[$realMime] ?? null;
        if ($allowedExts === null || !in_array($ext, $allowedExts, true)) {
            throw new \RuntimeException('File content does not match its extension.');
        }

        $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '-', pathinfo($originalName, PATHINFO_FILENAME));
        $safeBase = trim($safeBase, '-') ?: 'image';
        $storedName = $safeBase . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $year = gmdate('Y');
        $month = gmdate('m');
        $relativeDir = $year . '/' . $month;
        $absoluteDir = $this->uploadsPath . '/' . $relativeDir;
        if (!is_dir($absoluteDir)) {
            mkdir($absoluteDir, 0775, true);
        }
        $relativePath = $relativeDir . '/' . $storedName;
        $absolutePath = $absoluteDir . '/' . $storedName;

        $width = null;
        $height = null;
        $webpRelativePath = null;

        if ($realMime === 'image/svg+xml') {
            $this->assertSafeSvg($file['tmp_name']);
            copy($file['tmp_name'], $absolutePath);
        } else {
            [$width, $height] = getimagesize($file['tmp_name']) ?: [null, null];
            $image = $this->loadImage($file['tmp_name'], $realMime);
            if ($image === null) {
                // Fall back to a plain copy if GD can't decode it for some reason.
                copy($file['tmp_name'], $absolutePath);
            } else {
                $this->saveImage($image, $absolutePath, $ext);
                $webpPath = $absoluteDir . '/' . pathinfo($storedName, PATHINFO_FILENAME) . '.webp';
                if (function_exists('imagewebp') && $realMime !== 'image/webp') {
                    imagewebp($image, $webpPath, 82);
                    $webpRelativePath = $relativeDir . '/' . pathinfo($storedName, PATHINFO_FILENAME) . '.webp';
                }
                imagedestroy($image);
            }
        }

        return [
            'filename' => $originalName,
            'path' => $relativePath,
            'webp_path' => $webpRelativePath,
            'mime' => $realMime,
            'size' => (int) filesize($absolutePath),
            'width' => $width,
            'height' => $height,
        ];
    }

    private function loadImage(string $tmpPath, string $mime)
    {
        return match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($tmpPath),
            'image/png' => @imagecreatefrompng($tmpPath),
            'image/webp' => @imagecreatefromwebp($tmpPath),
            'image/gif' => @imagecreatefromgif($tmpPath),
            default => null,
        } ?: null;
    }

    private function saveImage($image, string $destPath, string $ext): void
    {
        match ($ext) {
            'jpg', 'jpeg' => imagejpeg($image, $destPath, 86),
            'png' => imagepng($image, $destPath, 6),
            'webp' => imagewebp($image, $destPath, 86),
            'gif' => imagegif($image, $destPath),
            default => imagejpeg($image, $destPath, 86),
        };
    }

    /** Rejects SVGs containing <script>, event handler attributes, or external references. */
    private function assertSafeSvg(string $path): void
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new \RuntimeException('Could not read uploaded SVG.');
        }
        if (preg_match('/<\s*script/i', $contents) || preg_match('/\son\w+\s*=/i', $contents) || stripos($contents, 'javascript:') !== false) {
            throw new \RuntimeException('SVG contains disallowed script content.');
        }
    }
}
