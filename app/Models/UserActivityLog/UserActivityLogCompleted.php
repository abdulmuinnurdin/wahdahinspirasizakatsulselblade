<?php

namespace App\Models\UserActivityLog;

use LogicException;

/**
 * Model baca untuk arsip aktivitas user (`user_activity_logs_completed`, FR-ACT-08 /
 * BR-ACT-13). Turunan UserActivityLog supaya konstanta, relasi, dan cast sama. READ-ONLY:
 * create/update/delete lewat model ditolak. Baris arsip hanya ditulis oleh
 * App\Http\Services\AuditArchiveService lewat query builder.
 */
class UserActivityLogCompleted extends UserActivityLog
{
    protected $table = 'user_activity_logs_completed';

    public $incrementing = false;

    protected static function booted(): void
    {
        $readOnly = fn () => throw new LogicException('user_activity_logs_completed is read-only (BR-ACT-13).');

        static::creating($readOnly);
        static::updating($readOnly);
        static::deleting($readOnly);
    }

    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'archived_at' => 'datetime',
        ];
    }
}
