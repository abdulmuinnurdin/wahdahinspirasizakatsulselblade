<?php

namespace App\Policies\AuditLog;

use App\Models\User;

/** BR-AUD-07: akses audit trail dibatasi permission khusus. */
class AuditLogPolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('audit-log.view', self::GUARD);
    }

    public function export(User $user): bool
    {
        return $user->hasPermissionTo('audit-log.export', self::GUARD);
    }
}
