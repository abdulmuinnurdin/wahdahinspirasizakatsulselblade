<?php

namespace App\Policies\UserActivityLog;

use App\Models\User;

/**
 * Aktivitas user di menu Audit Trail (.prd/feature/09-audit-trail.md FR-ACT-06/07). Permission
 * sama dengan Perubahan Data (`audit-log.view`); scope unit diterapkan di
 * App\Http\Services\UserActivityLogService. Tidak ada create/update/delete (AC-ACT-10).
 */
class UserActivityLogPolicy
{
    private const GUARD = 'web';

    /** checkPermissionTo: permission yang belum di-seed berarti "tidak berhak", bukan exception. */
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('audit-log.view', self::GUARD);
    }
}
