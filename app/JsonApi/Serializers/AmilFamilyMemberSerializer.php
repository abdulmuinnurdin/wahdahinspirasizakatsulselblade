<?php

namespace App\JsonApi\Serializers;

use App\Models\AmilFamilyMember\AmilFamilyMember;
use App\Support\ApiFormat;

final class AmilFamilyMemberSerializer
{
    public static function resource(AmilFamilyMember $member): array
    {
        return [
            'type' => 'amil-family-members',
            'id' => (string) $member->getKey(),
            'attributes' => [
                'amil_id' => $member->amil_id,
                'relationship_type' => $member->relationship_type,
                'name' => $member->name,
                'date_of_birth' => $member->date_of_birth?->toDateString(),
                'date_of_birth_formatted' => ApiFormat::date($member->date_of_birth),
                'notes' => $member->notes,
            ],
        ];
    }
}
