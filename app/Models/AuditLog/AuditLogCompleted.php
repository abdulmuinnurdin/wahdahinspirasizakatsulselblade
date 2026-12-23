<?php

namespace App\Models\AuditLog;

use LogicException;

/**
 * Model baca untuk arsip Audit Trail (`audit_logs_completed`, FR-ACT-08 / BR-ACT-13).
 *
 * Turunan AuditLog supaya relasi, cast, AuditLogSerializer, dan penyembunyian data sensitif
 * (AuditSensitiveData) dipakai apa adanya untuk arsip. READ-ONLY: create/update/delete lewat
 * model ditolak. Baris arsip hanya ditulis oleh App\Http\Services\AuditArchiveService lewat
 * query builder.
 */
class AuditLogCompleted extends AuditLog
{
    protected $table = 'audit_logs_completed';

    public $incrementing = false;

    protected static function booted(): void
    {
        $readOnly = fn () => throw new LogicException('audit_logs_completed is read-only (BR-ACT-13).');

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
