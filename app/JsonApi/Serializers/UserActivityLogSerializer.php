<?php

namespace App\JsonApi\Serializers;

use App\Models\UserActivityLog\UserActivityLog;
use App\Support\ApiFormat;
use App\Support\AuditSubjectLabel;
use App\Support\UserActivityDescription;

/**
 * Aktivitas user (docs/prd/feature/09-audit-trail.md FR-ACT-06/07). `email_hash` sengaja tidak
 * dikirim: hanya untuk mengelompokkan login gagal di sisi server (BR-ACT-05). Relasi `user`
 * dan `organizationUnit` wajib sudah di-eager load oleh pemanggil.
 */
final class UserActivityLogSerializer
{
    /** Bentuk JSON:API satu Aktivitas user (Audit Trail). */
    public static function resource(UserActivityLog $log): array
    {
        return [
            'type' => 'user-activity-logs',
            'id' => (string) $log->getKey(),
            'attributes' => [
                'user_id' => $log->user_id,
                'user_name' => $log->user_name,
                'user_deleted' => UserActivityDescription::isDeleted($log->user),
                'user_display_name' => UserActivityDescription::actorName($log),
                'actor_type' => $log->actor_type,
                'organization_unit_id' => $log->organization_unit_id,
                'organization_unit_name' => $log->organizationUnit?->name,
                'category' => $log->category,
                'category_label' => UserActivityDescription::categoryLabel($log->category),
                'activity' => $log->activity,
                'activity_description' => UserActivityDescription::sentence($log),
                'menu_key' => $log->menu_key,
                'menu_label' => UserActivityDescription::menuLabel($log->menu_key),
                'route' => $log->route,
                'http_method' => $log->http_method,
                'subject_type' => $log->subject_type,
                'subject_type_label' => AuditSubjectLabel::for($log->subject_type),
                'subject_id' => $log->subject_id,
                'subject_label' => UserActivityDescription::subjectLabel($log),
                'result' => $log->result,
                'result_label' => UserActivityDescription::resultLabel($log->result),
                'status_code' => $log->status_code,
                'channel' => $log->channel,
                'metadata' => $log->metadata,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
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
