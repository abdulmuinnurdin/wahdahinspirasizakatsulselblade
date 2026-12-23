<?php

namespace App\Policies\LeaveRequest;

use App\Http\Services\LeaveRequestService;
use App\Http\Services\OrganizationUnitAccessService;
use App\Models\Amil\Amil;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\User;

/**
 * Dua lapis: permission generik untuk view/create, DAN resolveApprover (BR-LEAVE-02) untuk
 * approve/reject — bukan permission generik saja, karena approval hanya boleh dilakukan
 * atasan langsung di unit yang sama (atau fallback, lihat LeaveRequestService). Scope
 * Organization Unit: data cuti hanya untuk Amil dalam scope viewer, atau milik viewer
 * sendiri (msd-laravel-authorization §4). Guard 'web'.
 */
class LeaveRequestPolicy
{
    private const GUARD = 'web';

    public function __construct(
        private readonly LeaveRequestService $service,
        private readonly OrganizationUnitAccessService $accessService,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('leave.view', self::GUARD);
    }

    /** Halaman Pengajuan Cuti: juga untuk Amil yang hanya boleh mengajukan cuti. */
    public function openPage(User $user): bool
    {
        return $this->viewAny($user) || $user->checkPermissionTo('leave.create', self::GUARD);
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->hasPermissionTo('leave.view', self::GUARD)
            && $this->accessService->canAccessAmilRecord($user, $leaveRequest->amil);
    }

    /** Mengajukan cuti atas nama $amil. */
    public function create(User $user, Amil $amil): bool
    {
        return $user->hasPermissionTo('leave.create', self::GUARD)
            && $this->accessService->canAccessAmilRecord($user, $amil);
    }

    /** Menarik kembali (hapus) pengajuan. */
    public function delete(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->hasPermissionTo('leave.create', self::GUARD)
            && $this->accessService->canAccessAmilRecord($user, $leaveRequest->amil);
    }

    /** Dipakai untuk approve/reject. */
    public function manage(User $user, LeaveRequest $leaveRequest): bool
    {
        return $this->service->canApprove($leaveRequest, $user);
    }
}
