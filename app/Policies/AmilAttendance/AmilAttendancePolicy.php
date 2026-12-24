<?php

namespace App\Policies\AmilAttendance;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilAttendance\AmilAttendance;
use App\Models\User;

/**
 * BR-ATT-01: kepemilikan assignment dicek (pemilik sendiri ATAU admin dengan
 * `attendance.manage`), bukan hanya permission generik. Dua lapis
 * (msd-laravel-authorization §4): admin hanya boleh untuk assignment di unit dalam
 * scope-nya. Guard dipaksa 'web'.
 */
class AmilAttendancePolicy
{
    private const GUARD = 'web';

    public function __construct(private readonly OrganizationUnitAccessService $accessService) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('attendance.view', self::GUARD);
    }

    /** Halaman Absensi: juga untuk Amil yang hanya boleh absen (BR-ATT-01) dan admin pencatat. */
    public function openPage(User $user): bool
    {
        return $this->viewAny($user)
            || $user->checkPermissionTo('attendance.create', self::GUARD)
            || $user->checkPermissionTo('attendance.manage', self::GUARD);
    }

    public function view(User $user, AmilAttendance $attendance): bool
    {
        return $user->hasPermissionTo('attendance.view', self::GUARD)
            && $attendance->amilAssignment !== null
            && $this->accessService->canAccessAssignment($user, $attendance->amilAssignment);
    }

    public function checkIn(User $user, AmilAssignment $assignment): bool
    {
        return $this->canActOnAssignment($user, $assignment);
    }

    public function checkOut(User $user, AmilAssignment $assignment): bool
    {
        return $this->canActOnAssignment($user, $assignment);
    }

    public function recordNonAttendance(User $user, AmilAssignment $assignment): bool
    {
        return $this->canActOnAssignment($user, $assignment);
    }

    /**
     * Pengelola absensi boleh untuk assignment dalam scope-nya. Amil biasa hanya untuk assignment
     * miliknya sendiri.
     */
    private function canActOnAssignment(User $user, AmilAssignment $assignment): bool
    {
        if ($user->hasPermissionTo('attendance.manage', self::GUARD)
            && $this->accessService->canAccessAssignment($user, $assignment)) {
            return true;
        }

        if (! $user->hasPermissionTo('attendance.create', self::GUARD)) {
            return false;
        }

        $amil = $assignment->organizationMember?->amil;

        return $amil !== null && $amil->user_id === $user->id;
    }
}
