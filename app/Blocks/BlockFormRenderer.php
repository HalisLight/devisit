<?php
declare(strict_types=1);

namespace App\Blocks;

use App\Core\Url;
use App\Core\View;
use App\Models\Media;
use App\Models\ReusableBlock;
use App\Support\Sanitizer;
use PDO;

/**
 * Renders the admin edit form for one block (driven entirely by BlockRegistry's
 * field schema — this is the enforcement point that keeps editors inside safe,
 * predefined fields) and parses the submitted values back into clean, storable
 * block data.
 */
final class BlockFormRenderer
{
    public static function render(string $name, string $type, array $data, PDO $pdo): string
    {
        $fields = BlockRegistry::fieldsFor($type);
        $html = '';
        foreach ($fields as $key => $field) {
            $html .= self::renderField($name, $key, $field, $data[$key] ?? null, $pdo);
        }
        return $html;
    }

    private static function renderField(string $name, string $key, array $field, mixed $value, PDO $pdo): string
    {
        $inputName = "{$name}[{$key}]";
        $label = View::e($field['label'] ?? $key);

        switch ($field['type']) {
            case 'text':
            case 'url':
                return "<label>{$label}<input type=\"text\" name=\"" . View::e($inputName) . "\" value=\"" . View::e((string) ($value ?? '')) . "\"></label>";

            case 'textarea':
                return "<label>{$label}<textarea name=\"" . View::e($inputName) . "\">" . View::e((string) ($value ?? '')) . "</textarea></label>";

            case 'code':
                return "<label>{$label}<span class=\"field-hint\">Stored and shown exactly as written. Keep the class names; they carry the design.</span>"
                    . "<textarea name=\"" . View::e($inputName) . "\" rows=\"18\" spellcheck=\"false\" style=\"font-family:ui-monospace,Consolas,monospace;font-size:13px;white-space:pre\">" . View::e((string) ($value ?? '')) . "</textarea></label>";

            case 'richtext':
                return "<label>{$label}<span class=\"field-hint\">Allowed: p, strong, em, a (href), ul/ol/li, h2/h3/h4, blockquote, code. Anything else is removed automatically.</span>"
                    . "<textarea name=\"" . View::e($inputName) . "\" rows=\"6\">" . View::e((string) ($value ?? '')) . "</textarea></label>";

            case 'select':
                $optionSource = $field['options'] ?? [];
                if (($field['options_source'] ?? null) === 'reusable_blocks') {
                    $optionSource = [];
                    foreach ((new ReusableBlock($pdo))->all() as $reusable) {
                        $optionSource[$reusable['id']] = $reusable['name'];
                    }
                }
                $options = '<option value="">—</option>';
                foreach ($optionSource as $optValue => $optLabel) {
                    $selected = ((string) $value === (string) $optValue) ? ' selected' : '';
                    $options .= "<option value=\"" . View::e((string) $optValue) . "\"{$selected}>" . View::e((string) $optLabel) . "</option>";
                }
                return "<label>{$label}<select name=\"" . View::e($inputName) . "\">{$options}</select></label>";

            case 'image':
                $mediaId = is_array($value) ? ($value['id'] ?? '') : '';
                $preview = '';
                if (is_array($value) && !empty($value['url'])) {
                    $preview = '<img src="' . View::e($value['url']) . '" alt="" style="height:64px;border-radius:8px;margin-top:8px;display:block">';
                }
                return "<label>{$label}<span class=\"field-hint\">Enter a media library ID (see <a href=\"/admin/media\" target=\"_blank\">Media library</a>).</span>"
                    . "<input type=\"number\" min=\"1\" name=\"" . View::e($inputName) . "\" value=\"" . View::e((string) $mediaId) . "\">{$preview}</label>";

            case 'repeater':
                return self::renderRepeater($inputName, $field, is_array($value) ? $value : [], $pdo);

            default:
                return '';
        }
    }

    private static function renderRepeater(string $inputName, array $field, array $values, PDO $pdo): string
    {
        $max = $field['max'] ?? 6;
        $itemFields = $field['item'] ?? [];
        $label = View::e($field['label'] ?? '');
        $html = "<fieldset><legend>{$label}</legend>";

        for ($i = 0; $i < $max; $i++) {
            $itemValues = $values[$i] ?? [];
            $html .= '<div style="border-top:1px solid var(--line);padding-top:12px;margin-top:12px">';
            foreach ($itemFields as $itemKey => $itemField) {
                $itemInputName = "{$inputName}[{$i}][{$itemKey}]";
                $itemValue = $itemValues[$itemKey] ?? null;
                $html .= self::renderField($inputName . "[{$i}]", $itemKey, $itemField, $itemValue, $pdo);
            }
            $html .= '</div>';
        }
        $html .= '</fieldset>';
        return $html;
    }

    /**
     * Parses $_POST['blocks'][$blockId] back into clean stored data: sanitizes
     * richtext, resolves image media IDs into a denormalized {id,url,alt}
     * snapshot (and records media_usage), drops empty repeater rows.
     */
    public static function parseSubmitted(string $type, array $raw, PDO $pdo, string $ownerType, int $blockId): array
    {
        $fields = BlockRegistry::fieldsFor($type);
        $mediaModel = new Media($pdo);
        $mediaModel->clearUsageFor($ownerType, $blockId);

        $out = [];
        foreach ($fields as $key => $field) {
            $out[$key] = self::parseField($field, $raw[$key] ?? null, $mediaModel, $ownerType, $blockId, $key);
        }
        return $out;
    }

    private static function parseField(array $field, mixed $raw, Media $mediaModel, string $ownerType, int $blockId, string $fieldKey): mixed
    {
        switch ($field['type']) {
            case 'richtext':
                return Sanitizer::richText((string) ($raw ?? ''));

            case 'image':
                $id = (int) ($raw ?? 0);
                if ($id <= 0) {
                    return null;
                }
                $media = $mediaModel->find($id);
                if (!$media) {
                    return null;
                }
                $mediaModel->markUsage($id, $ownerType, $blockId, $fieldKey);
                return ['id' => $id, 'url' => Url::upload($media['path']), 'alt' => $media['alt']];

            case 'repeater':
                $itemFields = $field['item'] ?? [];
                $rows = is_array($raw) ? $raw : [];
                $out = [];
                foreach ($rows as $i => $row) {
                    if (!is_array($row) || self::isEmptyRow($row)) {
                        continue;
                    }
                    $parsedRow = [];
                    foreach ($itemFields as $itemKey => $itemField) {
                        $parsedRow[$itemKey] = self::parseField($itemField, $row[$itemKey] ?? null, $mediaModel, $ownerType, $blockId, "{$fieldKey}.{$i}.{$itemKey}");
                    }
                    $out[] = $parsedRow;
                }
                return $out;

            case 'select':
                return (string) ($raw ?? '');

            case 'code':
                return str_replace("\r\n", "\n", (string) ($raw ?? ''));

            default:
                return trim((string) ($raw ?? ''));
        }
    }

    private static function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (is_string($value) && trim($value) !== '') {
                return false;
            }
            if (is_numeric($value) && (int) $value > 0) {
                return false;
            }
        }
        return true;
    }
}
