<?php

namespace App\JsonApi\Serializers;

use App\Models\LeaveRequest\LeaveRequest;
use App\Support\ApiFormat;

/** Mengubah pengajuan cuti menjadi resource JSON:API bertipe `leave-requests`. */
final class LeaveRequestSerializer
{
    /** Bentuk JSON:API satu pengajuan cuti. */
    public static function resource(LeaveRequest $leaveRequest): array
    {
        return [
            'type' => 'leave-requests',
            'id' => (string) $leaveRequest->getKey(),
            'attributes' => [
                'amil_id' => $leaveRequest->amil_id,
                'amil_name' => $leaveRequest->relationLoaded('amil') ? $leaveRequest->amil?->full_name : null,
                'leave_type_id' => $leaveRequest->leave_type_id,
                'leave_type_name' => $leaveRequest->relationLoaded('leaveType') ? $leaveRequest->leaveType?->name : null,
                'start_date' => $leaveRequest->start_date?->toDateString(),
                'start_date_formatted' => ApiFormat::date($leaveRequest->start_date),
                'end_date' => $leaveRequest->end_date?->toDateString(),
                'end_date_formatted' => ApiFormat::date($leaveRequest->end_date),
                'status' => $leaveRequest->status,
                'approver_user_id' => $leaveRequest->approver_user_id,
                'approver_name' => $leaveRequest->relationLoaded('approver') ? $leaveRequest->approver?->name : null,
                'reason' => $leaveRequest->reason,
                'rejection_reason' => $leaveRequest->rejection_reason,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $leaveRequests): array
    {
        $result = [];

        foreach ($leaveRequests as $leaveRequest) {
            $result[] = self::resource($leaveRequest);
        }

        return $result;
    }
}
