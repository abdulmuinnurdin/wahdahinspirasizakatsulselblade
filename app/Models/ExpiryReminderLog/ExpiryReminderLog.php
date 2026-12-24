<?php

namespace App\Models\ExpiryReminderLog;

use Database\Factories\ExpiryReminderLog\ExpiryReminderLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Catatan reminder kedaluwarsa yang sudah terkirim, supaya satu data tidak diingatkan dua kali. */
#[Fillable(['source_type', 'source_id', 'reminded_at'])]
class ExpiryReminderLog extends Model
{
    /** @use HasFactory<ExpiryReminderLogFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'reminded_at' => 'datetime',
        ];
    }

    public static function alreadySent(string $sourceType, int $sourceId): bool
    {
        return self::query()->where('source_type', $sourceType)->where('source_id', $sourceId)->exists();
    }
}
