<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * Minimal Telegram Bot API client (cURL) for the current author's bot. Messages are plain text (no parse_mode), so
 * nothing the AI writes can break formatting.
 */
final class Telegram
{
    /** Monochrome glyphs: they take the button's text colour and work in light and dark mode. */
    private const ICONS = [
        'publish' => '✓', 'edit' => '✎', 'redo' => '↻', 'drop' => '✕', 'write' => '✎',
        'brief' => '≡', 'skip' => '−', 'article' => '→', 'seoNew' => '+', 'seoUpdate' => '↻',
        'seoEnrich' => '↑', 'retry' => '↻', 'remove' => '✕',
    ];

    private static bool $styles = true;

    public static function call(string $method, array $params = [], int $timeout = 30): array
    {
        $token = Author::secret('TELEGRAM_BOT_TOKEN');
        if ($token === '') {
            throw new \RuntimeException('TELEGRAM_BOT_TOKEN missing');
        }
        $ch = curl_init("https://api.telegram.org/bot{$token}/{$method}");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $res = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
        // Button colours are a newer API feature: if Telegram refuses them, resend without.
        if (empty($res['ok']) && isset($params['reply_markup']['inline_keyboard']) && self::$styles
            && preg_match('/style|button/i', (string) ($res['description'] ?? ''))) {
            self::$styles = false;
            $params['reply_markup']['inline_keyboard'] = array_map(
                static fn ($row) => array_map(static function ($b) { unset($b['style']); return $b; }, $row),
                $params['reply_markup']['inline_keyboard']
            );
            return self::call($method, $params, $timeout);
        }
        if (empty($res['ok'])) {
            error_log('[assistant] telegram ' . $method . ' failed: ' . ($res['description'] ?? 'no answer'));
        }
        return $res;
    }

    public static function send(int|string $chatId, string $text, ?array $keyboard = null): array
    {
        // Telegram's limit is 4096 characters per message.
        if (mb_strlen($text) > 4000) {
            $text = mb_substr($text, 0, 3990) . ' …';
        }
        $p = ['chat_id' => $chatId, 'text' => $text, 'link_preview_options' => ['is_disabled' => true]];
        if ($keyboard) {
            $p['reply_markup'] = $keyboard;
        }
        return self::call('sendMessage', $p);
    }

    public static function typing(int|string $chatId): void
    {
        self::call('sendChatAction', ['chat_id' => $chatId, 'action' => 'typing'], 10);
    }

    public static function answerCallback(string $id): void
    {
        self::call('answerCallbackQuery', ['callback_query_id' => $id], 10);
    }

    /** Replace a message's text and drop its buttons (e.g. after "Remove"). */
    public static function editText(int|string $chatId, int $messageId, string $text): void
    {
        self::call('editMessageText', ['chat_id' => $chatId, 'message_id' => $messageId, 'text' => $text, 'link_preview_options' => ['is_disabled' => true], 'reply_markup' => ['inline_keyboard' => []]], 10);
    }

    public static function removeKeyboard(int|string $chatId, int $messageId): void
    {
        self::call('editMessageReplyMarkup', ['chat_id' => $chatId, 'message_id' => $messageId, 'reply_markup' => ['inline_keyboard' => []]], 10);
    }

    /** Download a file (voice note) sent to the bot. */
    public static function download(string $fileId): array
    {
        $f = self::call('getFile', ['file_id' => $fileId]);
        $path = $f['result']['file_path'] ?? null;
        if (!$path) {
            throw new \RuntimeException('Could not load the voice message.');
        }
        $data = @file_get_contents('https://api.telegram.org/file/bot' . Author::secret('TELEGRAM_BOT_TOKEN') . '/' . $path);
        if ($data === false) {
            throw new \RuntimeException('Could not load the voice message.');
        }
        return [$data, basename($path)];
    }

    /**
     * Inline keyboard from rows of buttons: ['icon' => 'publish', 'label' => 'Publish', 'data' => 'pub:1', 'style' => 'success'].
     * One button per row is full width, so labels are never cut.
     */
    public static function keyboard(array ...$rows): array
    {
        $kb = [];
        foreach ($rows as $row) {
            $kb[] = array_map(static function (array $b) {
                $btn = ['text' => (isset($b['icon']) ? (self::ICONS[$b['icon']] ?? '') . '  ' : '') . $b['label'], 'callback_data' => $b['data']];
                if (!empty($b['style']) && self::$styles) {
                    $btn['style'] = $b['style'];
                }
                return $btn;
            }, $row);
        }
        return ['inline_keyboard' => $kb];
    }
}
