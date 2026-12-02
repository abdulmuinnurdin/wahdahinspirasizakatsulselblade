<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Retry manual dengan backoff+jitter untuk deadlock/lock-timeout (kode 1213/1205), BUKAN
 * argumen $attempts bawaan Laravel (itu retry tanpa delay). Lihat skill
 * msd-laravel-db-transaction §2-3. Nilai dari config('db-transaction.*'), bukan hardcode.
 */
final class TransactionRetry
{
    public static function run(callable $callback): mixed
    {
        $maxAttempts = config('db-transaction.attempts');
        $retryableCodes = config('db-transaction.retryable_error_codes');

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction($callback);
            } catch (QueryException $e) {
                $errorCode = (int) ($e->errorInfo[1] ?? 0);
                $isRetryable = in_array($errorCode, $retryableCodes, true);

                if (! $isRetryable || $attempt === $maxAttempts) {
                    throw $e;
                }

                $minMs = config('db-transaction.backoff_min_ms');
                $maxMs = config('db-transaction.backoff_max_ms');

                usleep(random_int($minMs * 1000, $maxMs * 1000) * $attempt);
            }
        }

        return null;
    }
}
