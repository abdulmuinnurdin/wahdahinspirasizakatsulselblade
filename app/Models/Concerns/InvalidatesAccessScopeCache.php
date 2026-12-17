<?php

namespace App\Models\Concerns;

use App\Http\Services\OrganizationUnitAccessService;

/**
 * Dipakai model yang menentukan HASIL OrganizationUnitAccessService::accessibleUnitIds()
 * untuk semua user sekaligus (OrganizationUnit, OrganizationUnitClosure, AccessLevel):
 * setiap perubahan menaikkan versi cache scope global (versioned key, bukan Cache::tags(),
 * lihat skill msd-laravel-caching §5).
 *
 * Catatan: insert/delete massal lewat query builder (mis. OrganizationUnitService::reparent())
 * tidak memicu event model — jalur itu tetap ter-cover karena selalu diikuti save()
 * OrganizationUnit yang parent_id-nya berubah.
 */
trait InvalidatesAccessScopeCache
{
    protected static function bootInvalidatesAccessScopeCache(): void
    {
        static::saved(fn () => OrganizationUnitAccessService::bumpScopeCacheVersion());
        static::deleted(fn () => OrganizationUnitAccessService::bumpScopeCacheVersion());
    }
}
