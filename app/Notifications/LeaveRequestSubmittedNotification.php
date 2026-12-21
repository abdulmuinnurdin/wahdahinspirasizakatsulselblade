<?php

namespace App\Notifications;

use App\Models\LeaveRequest\LeaveRequest;

/** Pengajuan cuti baru → approver (PRD 21 Q3). Data disalin saat dibuat, bukan model. */
class LeaveRequestSubmittedNotification extends InAppNotification
{
    public int $leaveRequestId;

    public string $amilName;

    public string $leaveTypeName;

    public string $startDate;

    public string $endDate;

    public function __construct(LeaveRequest $leaveRequest, ?int $actorId = null)
    {
        parent::__construct($actorId);

        $leaveRequest->loadMissing('amil', 'leaveType');
        $this->leaveRequestId = $leaveRequest->id;
        $this->amilName = (string) $leaveRequest->amil?->full_name;
        $this->leaveTypeName = (string) $leaveRequest->leaveType?->name;
        $this->startDate = $leaveRequest->start_date->toDateString();
        $this->endDate = $leaveRequest->end_date->toDateString();
    }

    public function notificationType(): string
    {
        return 'leave.submitted';
    }

    protected function title(): array
    {
        return ['key' => 'notification.leave.submitted_title'];
    }

    protected function body(): array
    {
        return ['key' => 'notification.leave.submitted_body', 'params' => [
            'amil' => $this->amilName,
            'type' => $this->leaveTypeName,
            'start' => ['date' => $this->startDate],
            'end' => ['date' => $this->endDate],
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
