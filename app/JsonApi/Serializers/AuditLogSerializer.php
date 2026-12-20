<?php

namespace App\JsonApi\Serializers;

use App\Models\AuditLog\AuditLog;
use App\Support\ApiFormat;
use App\Support\AuditSensitiveData;

final class AuditLogSerializer
{
    public static function resource(AuditLog $log): array
    {
        return [
            'type' => 'audit-logs',
            'id' => (string) $log->getKey(),
            'attributes' => [
                'actor_id' => $log->actor_id,
                'actor_name' => $log->actor_name,
                'subject_user_id' => $log->subject_user_id,
                'subject_user_name' => $log->subject_user_name,
                'organization_unit_id' => $log->organization_unit_id,
                'organization_unit_name' => $log->organizationUnit?->name,
                'event' => $log->event,
                'auditable_type' => $log->auditable_type,
                'auditable_id' => $log->auditable_id,
                'old_values' => AuditSensitiveData::strip($log->old_values),
                'new_values' => AuditSensitiveData::strip($log->new_values),
                'sensitive_changes' => AuditSensitiveData::notes(
                    $log->old_values, $log->new_values, (int) $log->auditable_id, $log->actor_name,
                ),
                'reason' => $log->reason,
                'ip_address' => $log->ip_address,
                'trace_id' => $log->trace_id,
                'created_at' => $log->created_at?->toDateTimeString(),
                'created_at_formatted' => ApiFormat::datetime($log->created_at),
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $logs): array
    {
        $result = [];

        foreach ($logs as $log) {
            $result[] = self::resource($log);
        }

        return $result;
    }
}
