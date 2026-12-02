<?php

namespace App\Policies\AmilAttendance;

use App\Models\AmilAssignment\AmilAssignment;
use App\Models\User;

/**
 * BR-ATT-01: kepemilikan assignment dicek (pemilik sendiri ATAU admin dengan
 * `attendance.manage`), bukan hanya permission generik. Guard dipaksa 'web'.
 */
class AmilAttendancePolicy
{
    private const GUARD = 'web';

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('attendance.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('attendance.view', self::GUARD);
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

    private function canActOnAssignment(User $user, AmilAssignment $assignment): bool
    {
        if ($user->hasPermissionTo('attendance.manage', self::GUARD)) {
            return true;
        }

        if (! $user->hasPermissionTo('attendance.create', self::GUARD)) {
            return false;
        }

        $amil = $assignment->organizationMember?->amil;

        return $amil !== null && $amil->user_id === $user->id;
    }
}
