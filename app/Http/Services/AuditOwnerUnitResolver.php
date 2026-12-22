<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilAddress\AmilAddress;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilAttendance\AmilAttendance;
use App\Models\AmilCertification\AmilCertification;
use App\Models\AmilEducation\AmilEducation;
use App\Models\AmilEmployment\AmilEmployment;
use App\Models\AmilFamilyMember\AmilFamilyMember;
use App\Models\AmilTraining\AmilTraining;
use App\Models\Donatur\Donatur;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\Mustahik\Mustahik;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Unit Pemilik Log (.prd/feature/09-audit-trail.md BR-ACT-15, FR-ACT-09): unit Data Terkait
 * SAAT kejadian, atau unit assignment aktif Pelaku bila Data Terkait tidak punya unit.
 * Hasilnya disimpan sebagai snapshot di `audit_logs.organization_unit_id` dan tidak pernah
 * dihitung ulang, jadi log tidak ikut pindah bila datanya pindah unit.
 */
class AuditOwnerUnitResolver
{
    public function __construct(private ContextSwitchingService $contextSwitchingService) {}

    public function resolve(Model $record, ?User $actor): ?int
    {
        return $this->forRecord($record) ?? ($actor !== null ? $this->forActor($actor) : null);
    }

    /**
     * Aturan per model, eksplisit. Model lain memakai kolom `organization_unit_id` miliknya
     * bila ada (AmilAssignment, OrganizationMember, UserAccess, Program, ProgramDisbursement,
     * DonationTransaction, ZiscoContainer, dst.). User, Role, dan master data global tidak
     * punya unit, sehingga jatuh ke unit Pelaku.
     */
    public function forRecord(Model $record): ?int
    {
        $unitId = match (true) {
            $record instanceof OrganizationUnit => $record->getKey(),
            $record instanceof ProgramCampaign => $record->program?->organization_unit_id,
            $record instanceof Amil => $this->amilUnitId($record),
            $record instanceof AmilEmployment => $record->amil !== null ? $this->amilUnitId($record->amil) : null,
            // Data pendukung Amil (alamat, keluarga, pendidikan, sertifikasi, pelatihan) ikut unit Amil-nya.
            $record instanceof AmilAddress,
            $record instanceof AmilFamilyMember,
            $record instanceof AmilEducation,
            $record instanceof AmilCertification,
            $record instanceof AmilTraining => $record->amil !== null ? $this->amilUnitId($record->amil) : null,
            $record instanceof LeaveRequest => $record->amil !== null ? $this->amilUnitId($record->amil) : null,
            // Absensi milik satu Assignment: unitnya unit Assignment itu, bukan assignment primary Amil.
            $record instanceof AmilAttendance => $record->amilAssignment?->organization_unit_id,
            $record instanceof Donatur, $record instanceof Mustahik => $this->outletUnitId($record->outlet_id),
            default => $record->getAttributes()['organization_unit_id'] ?? null,
        };

        return $unitId !== null ? (int) $unitId : null;
    }

    /** Assignment aktif sesuai Context Switching: last_active_assignment_id yang masih valid, lalu primary. */
    public function forActor(User $actor): ?int
    {
        $assignment = $this->contextSwitchingService->resolveActiveAssignment($actor)['assignment'];

        return $assignment !== null ? (int) $assignment->organization_unit_id : null;
    }

    /** Amil tidak punya kolom unit: pakai assignment aktifnya, primary didahulukan. */
    private function amilUnitId(Amil $amil): ?int
    {
        $unitId = $amil->assignments()
            ->where('amil_assignments.status', AmilAssignment::STATUS_ACTIVE)
            ->orderByDesc('amil_assignments.is_primary')
            ->orderBy('amil_assignments.id')
            ->value('amil_assignments.organization_unit_id');

        return $unitId !== null ? (int) $unitId : null;
    }

    /** Donatur/Mustahik terikat Gerai: unitnya adalah Organization Unit bertipe outlet milik Gerai itu (sama dengan DonaturPolicy). */
    private function outletUnitId(int|string|null $outletId): ?int
    {
        if ($outletId === null) {
            return null;
        }

        $unitId = OrganizationUnit::query()
            ->where('unit_type', OrganizationUnit::TYPE_OUTLET)
            ->where('outlet_id', $outletId)
            ->orderBy('id')
            ->value('id');

        return $unitId !== null ? (int) $unitId : null;
    }
}
