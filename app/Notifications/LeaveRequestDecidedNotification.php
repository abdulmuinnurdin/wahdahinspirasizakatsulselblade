<?php

namespace App\Notifications;

use App\Models\LeaveRequest\LeaveRequest;

/** Cuti disetujui/ditolak → user Amil pemohon (PRD 21). Data disalin saat dibuat, bukan model. */
class LeaveRequestDecidedNotification extends InAppNotification
{
    public int $leaveRequestId;

    public string $status;

    public string $leaveTypeName;

    public string $startDate;

    public string $endDate;

    public string $approverName;

    public ?string $rejectionReason;

    public function __construct(LeaveRequest $leaveRequest, ?int $actorId = null)
    {
        parent::__construct($actorId);

        $leaveRequest->loadMissing('leaveType', 'approver');
        $this->leaveRequestId = $leaveRequest->id;
        $this->status = $leaveRequest->status;
        $this->leaveTypeName = (string) $leaveRequest->leaveType?->name;
        $this->startDate = $leaveRequest->start_date->toDateString();
        $this->endDate = $leaveRequest->end_date->toDateString();
        $this->approverName = (string) $leaveRequest->approver?->name;
        $this->rejectionReason = $leaveRequest->rejection_reason;
    }

    public function notificationType(): string
    {
        return $this->status === LeaveRequest::STATUS_APPROVED ? 'leave.approved' : 'leave.rejected';
    }

    protected function title(): array
    {
        return ['key' => 'notification.'.$this->notificationType().'_title'];
    }

    protected function body(): array
    {
        return ['key' => 'notification.'.$this->notificationType().'_body', 'params' => [
            'type' => $this->leaveTypeName,
            'start' => ['date' => $this->startDate],
            'end' => ['date' => $this->endDate],
            'approver' => $this->approverName,
            'reason' => (string) $this->rejectionReason,
        ]];
    }

    protected function resource(): ?array
    {
        return ['type' => 'leave-requests', 'id' => $this->leaveRequestId];
    }

    protected function link(): ?array
    {
        return ['route' => 'hr.leave-requests'];
    }
}
