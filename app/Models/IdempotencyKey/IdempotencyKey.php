<?php

namespace App\Models\IdempotencyKey;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Response tersimpan per Idempotency-Key, supaya request yang diulang client tidak membuat data
 * ganda.
 */
#[Fillable(['key', 'user_id', 'request_hash', 'status', 'response_status', 'response_body', 'response_location', 'expires_at'])]
class IdempotencyKey extends Model
{
    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    protected function casts(): array
    {
        return [
            // Response bisa memuat data pribadi yang di tabel asalnya dienkripsi.
            'response_body' => 'encrypted',
            'response_status' => 'integer',
            'expires_at' => 'datetime',
        ];
    }
}
