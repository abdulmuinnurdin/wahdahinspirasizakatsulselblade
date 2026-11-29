<?php

namespace Tests\Support;

final class ApiExampleRecorder
{
    /** Nama key (case-insensitive, exact match) yang nilainya wajib di-redact, selaras app/Logging redaction rule. */
    private const REDACT_EXACT_KEYS = [
        'token', 'access_token', 'refresh_token', 'api_token', 'plain_text_token', 'api_key', 'pin',
        'password', 'password_confirmation', 'new_password', 'old_password', 'secret', 'client_secret', 'otp',
    ];

    /** Kata kunci (case-insensitive, substring) dengan risiko false-positive rendah, aman di-substring-match. */
    private const REDACT_SUBSTRING_KEYS = ['password', 'secret', 'otp', 'card_number', 'account_number'];

    /** @param array{method: string, uri: string, status: int, request: array|null, response: array{headers: array, body: mixed}, captured_by: string} $entry */
    public static function record(string $version, string $group, string $name, array $entry): void
    {
        $path = base_path("api-examples/{$version}.json");

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $handle = fopen($path, 'c+');

        if ($handle === false) {
            return;
        }

        flock($handle, LOCK_EX);

        $contents = stream_get_contents($handle) ?: '';
        $document = $contents !== '' ? (json_decode($contents, true) ?: []) : [];

        $document['version'] = $version;
        $document['generated_at'] = date('c');
        $document['examples'] ??= [];

        $key = "{$group} > {$name}";

        $document['examples'][$key] = [
            'group' => $group,
            'name' => $name,
            'method' => $entry['method'],
            'uri' => $entry['uri'],
            'status' => $entry['status'],
            'request' => self::redact($entry['request'] ?? null),
            'response' => [
                'headers' => $entry['response']['headers'] ?? [],
                'body' => self::redact($entry['response']['body'] ?? null),
            ],
            'captured_by' => $entry['captured_by'],
            'captured_at' => date('c'),
        ];

        ksort($document['examples']);

        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
    }

    private static function redact(mixed $data): mixed
    {
        if (! is_array($data)) {
            return $data;
        }

        $result = [];

        foreach ($data as $key => $value) {
            $result[$key] = is_string($key) && self::isSensitiveKey($key)
                ? '[REDACTED]'
                : self::redact($value);
        }

        return $result;
    }

    private static function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        if (in_array($normalized, self::REDACT_EXACT_KEYS, true)) {
            return true;
        }

        foreach (self::REDACT_SUBSTRING_KEYS as $needle) {
            if (str_contains($normalized, $needle)) {
                return true;
            }
        }

        return false;
    }
}
