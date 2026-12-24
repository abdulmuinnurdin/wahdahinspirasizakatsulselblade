<?php

namespace App\JsonApi\Serializers;

use App\Models\OrganizationMember\OrganizationMember;
use App\Support\ApiFormat;

/** Mengubah keanggotaan Amil menjadi resource JSON:API bertipe `organization-members`. */
final class MembershipSerializer
{
    /** Bentuk JSON:API satu keanggotaan Amil. */
    public static function resource(OrganizationMember $membership): array
    {
        return [
            'type' => 'organization-members',
            'id' => (string) $membership->getKey(),
            'attributes' => [
                'amil_id' => $membership->amil_id,
                'status' => $membership->status,
                'starts_at' => $membership->starts_at?->toDateString(),
                'starts_at_formatted' => ApiFormat::date($membership->starts_at),
                'ends_at' => $membership->ends_at?->toDateString(),
                'ends_at_formatted' => ApiFormat::date($membership->ends_at),
            ],
        ];
    }
}
