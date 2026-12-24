<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Trace ID proses yang sedang berjalan, untuk menghubungkan log, Audit Trail, dan job queue dari
 * satu request.
 */
final class TraceId
{
    private static ?string $current = null;

    public static function generate(): string
    {
        return self::$current = (string) Str::uuid();
    }

    public static function set(string $traceId): string
    {
        return self::$current = $traceId;
    }

    public static function current(): string
    {
        return self::$current ??= self::generate();
    }

    public static function clear(): void
    {
        self::$current = null;
    }
}
