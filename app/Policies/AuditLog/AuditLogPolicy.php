<?php

namespace App\Policies\AuditLog;

use App\Models\User;

/** BR-AUD-07: akses audit trail dibatasi permission khusus. */
class AuditLogPolicy
{
    private const GUARD = 'web';

    /**
     * checkPermissionTo (bukan hasPermissionTo): dipanggil juga oleh sidebar di setiap
     * halaman admin, jadi permission yang belum di-seed harus berarti "tidak berhak",
     * bukan exception yang menggagalkan render halaman lain.
     */
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('audit-log.view', self::GUARD);
    }

    /** §25 D-07: export Excel kedua tab Audit Trail. checkPermissionTo: dipakai juga oleh tombol di halaman. */
    public function export(User $user): bool
    {
        return $user->checkPermissionTo('audit-log.export', self::GUARD);
    }
}
