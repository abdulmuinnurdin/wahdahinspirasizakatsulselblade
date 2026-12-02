<?php

namespace App\JsonApi\Serializers;

use App\Models\OrganizationMember\OrganizationMember;

final class MembershipSerializer
{
    public static function resource(OrganizationMember $membership): array
    {
        return [
            'type' => 'organization-members',
            'id' => (string) $membership->getKey(),
            'attributes' => [
                'amil_id' => $membership->amil_id,
                'status' => $membership->status,
                'starts_at' => $membership->starts_at?->toDateString(),
                'ends_at' => $membership->ends_at?->toDateString(),
            ],
        ];
    }
}
