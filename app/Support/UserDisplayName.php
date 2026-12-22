<?php

namespace App\Support;

use App\Models\User;

/**
 * Nama user siap tampil: Akun Terhapus diberi penanda "(dihapus)"/"(deleted)" yang sama
 * dengan Audit Trail (§25 D-03, D-10), supaya pengaju/penyetuju/pencair yang sudah dihapus
 * tetap terbaca, bukan null. Relasinya harus dimuat dengan `withTrashed()` + kolom
 * `deleted_at`, kalau tidak user terhapus terbaca null dan penandanya tidak bisa ditentukan.
 */
final class UserDisplayName
{
    public static function of(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        return $user->trashed()
            ? $user->name.' '.__('administration.audit_logs.deleted_marker')
            : $user->name;
    }
}
