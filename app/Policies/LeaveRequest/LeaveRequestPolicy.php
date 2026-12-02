<?php

namespace App\Policies\LeaveRequest;

use App\Http\Services\LeaveRequestService;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\User;

/**
 * Dua lapis: permission generik untuk view/create, DAN resolveApprover (BR-LEAVE-02) untuk
 * approve/reject — bukan permission generik saja, karena approval hanya boleh dilakukan
 * atasan langsung di unit yang sama (atau fallback, lihat LeaveRequestService). Guard 'web'.
 */
class LeaveRequestPolicy
{
    private const GUARD = 'web';

    public function __construct(private readonly LeaveRequestService $service) {}

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('leave.view', self::GUARD);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionTo('leave.view', self::GUARD);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('leave.create', self::GUARD);
    }

    /** Dipakai untuk approve/reject. */
    public function manage(User $user, LeaveRequest $leaveRequest): bool
    {
        return $this->service->canApprove($leaveRequest, $user);
    }
}
