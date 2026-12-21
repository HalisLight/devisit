<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * OpenAI client (plain cURL, no Composer): structured JSON answers via the Responses API
 * and voice-note transcription. Key: OPENAI_API_KEY in the secrets file (project "devisit").
 */
final class Ai
{
    public const DEFAULT_MODEL = 'gpt-5.5';

    /** JSON-schema object with every property required and nothing else allowed (strict mode). */
    public static function obj(array $props): array
    {
        return ['type' => 'object', 'properties' => $props, 'required' => array_keys($props), 'additionalProperties' => false];
    }

    public static function str(string $description = ''): array
    {
        return $description === '' ? ['type' => 'string'] : ['type' => 'string', 'description' => $description];
    }

    public static function int(string $description = ''): array
    {
        return $description === '' ? ['type' => 'integer'] : ['type' => 'integer', 'description' => $description];
    }

    public static function arr(array $items, string $description = ''): array
    {
        $a = ['type' => 'array', 'items' => $items];
        if ($description !== '') {
            $a['description'] = $description;
        }
        return $a;
    }

    public static function enum(array $values, string $description = ''): array
    {
        $a = ['type' => 'string', 'enum' => array_values($values)];
        if ($description !== '') {
            $a['description'] = $description;
        }
        return $a;
    }

    /**
     * One structured call. Returns the decoded object or throws.
     * @param array $schema a JSON schema built with obj()/str()/...
     */
    public static function ask(string $system, string $user, array $schema, string $effort = 'high', int $maxTokens = 16000): array
    {
        $key = Env::secret('OPENAI_API_KEY');
        if ($key === '') {
            throw new \RuntimeException('OPENAI_API_KEY is not set.');
        }
        $body = [
            'model' => Env::secret('OPENAI_MODEL', self::DEFAULT_MODEL),
            'instructions' => $system,
            'input' => $user,
            'reasoning' => ['effort' => $effort === 'xhigh' ? 'high' : $effort],
            // Reasoning tokens count against the limit.
            'max_output_tokens' => $maxTokens + 16000,
            'text' => ['format' => ['type' => 'json_schema', 'name' => 'answer', 'schema' => $schema, 'strict' => true]],
        ];
        $res = self::post('https://api.openai.com/v1/responses', $key, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'application/json', 600);

        if (($res['status'] ?? '') === 'incomplete') {
            throw new \RuntimeException('Answer incomplete (' . ($res['incomplete_details']['reason'] ?? 'unknown') . ')');
        }
        $text = '';
        foreach ($res['output'] ?? [] as $out) {
            if (($out['type'] ?? '') !== 'message') {
                continue;
            }
            foreach ($out['content'] ?? [] as $c) {
                if (($c['type'] ?? '') === 'refusal') {
                    throw new AiRefusal((string) ($c['refusal'] ?? 'refused'));
                }
                if (($c['type'] ?? '') === 'output_text') {
                    $text .= $c['text'];
                }
            }
        }
        $data = json_decode($text, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Could not parse the AI answer.');
        }
        return $data;
    }

    /** Voice note (Telegram OGG/Opus) to text. Language is detected automatically (DE/EN). */
    public static function transcribe(string $audio, string $filename = 'voice.ogg'): string
    {
        $key = Env::secret('OPENAI_API_KEY');
        if ($key === '') {
            throw new \RuntimeException('Voice messages are not set up yet (OPENAI_API_KEY missing).');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'axv');
        file_put_contents($tmp, $audio);
        try {
            $fields = [
                'model' => Env::secret('OPENAI_TRANSCRIBE_MODEL', 'gpt-4o-transcribe'),
                'file' => new \CURLFile($tmp, 'audio/ogg', $filename),
            ];
            $res = self::post('https://api.openai.com/v1/audio/transcriptions', $key, $fields, null, 300);
        } finally {
            @unlink($tmp);
        }
        return trim((string) ($res['text'] ?? ''));
    }

    private static function post(string $url, string $key, string|array $body, ?string $contentType, int $timeout): array
    {
        $headers = ['Authorization: Bearer ' . $key];
        if ($contentType) {
            $headers[] = 'Content-Type: ' . $contentType;
        }
        for ($attempt = 1; ; $attempt++) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 20,
            ]);
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            // Retry transient failures (network, rate limit, overload) twice.
            if (($raw === false || $code === 429 || $code >= 500) && $attempt < 3) {
                sleep(5 * $attempt);
                continue;
            }
            if ($raw === false) {
                throw new \RuntimeException('AI request failed: ' . $err);
            }
            $json = json_decode((string) $raw, true);
            if ($code >= 400) {
                $msg = is_array($json) ? ($json['error']['message'] ?? 'HTTP ' . $code) : 'HTTP ' . $code;
                throw new \RuntimeException('AI error: ' . $msg);
            }
            return is_array($json) ? $json : [];
        }
    }
}
