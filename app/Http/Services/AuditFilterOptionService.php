<?php

namespace App\Http\Services;

use App\Models\AuditLog\AuditLog;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use App\Support\AuditSubjectLabel;
use Illuminate\Support\Collection;

/**
 * Pilihan dropdown filter halaman Audit Trail (FR-ACT-06, FR-AUD-03). Dihitung di server
 * karena user yang berhak membuka Audit Trail belum tentu punya `user.view` atau
 * `organization.view` untuk memanggil endpoint daftar User/Organization Unit. Pilihan
 * dibatasi scope viewer, sama seperti baris log yang boleh ia lihat (BR-ACT-15).
 */
class AuditFilterOptionService
{
    public function __construct(private OrganizationUnitAccessService $accessService) {}

    /**
     * User dalam scope viewer, termasuk Akun Terhapus (§25 D-03) supaya log mereka tetap bisa
     * difilter. Penanda "(dihapus)" ditambahkan di label.
     *
     * @return Collection<int, array{id: int, name: string}>
     */
    public function users(User $viewer): Collection
    {
        return $this->accessService->scopeUserQuery(User::withTrashed(), $viewer)
            ->orderBy('name')
            ->get(['id', 'name', 'deleted_at'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->trashed() ? $user->name.' '.__('administration.audit_logs.deleted_marker') : $user->name,
            ]);
    }

    /** @return Collection<int, array{id: int, name: string}> */
    public function organizationUnits(User $viewer): Collection
    {
        $query = OrganizationUnit::query()->orderBy('name');

        if (! $this->accessService->hasAllScope($viewer)) {
            $query->whereIn('id', $this->accessService->accessibleUnitIds($viewer)->all());
        }

        return $query->get(['id', 'name'])->map(fn (OrganizationUnit $unit) => ['id' => $unit->id, 'name' => $unit->name]);
    }

    /**
     * Modul (auditable_type) yang pernah tercatat di Perubahan Data. audit_logs bervolume rendah
     * (§15), jadi DISTINCT di sini tetap ringan.
     *
     * @return Collection<int, array{value: string, label: string}>
     */
    public function modules(): Collection
    {
        return AuditLog::query()
            ->distinct()
            ->pluck('auditable_type')
            ->filter()
            ->map(fn (string $type) => ['value' => $type, 'label' => AuditSubjectLabel::for($type)])
            ->sortBy('label')
            ->values();
    }
}
