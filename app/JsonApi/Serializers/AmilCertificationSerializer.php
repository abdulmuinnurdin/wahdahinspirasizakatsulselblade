<?php

namespace App\JsonApi\Serializers;

use App\Models\AmilCertification\AmilCertification;

final class AmilCertificationSerializer
{
    public static function resource(AmilCertification $certification): array
    {
        return [
            'type' => 'amil-certifications',
            'id' => (string) $certification->getKey(),
            'attributes' => [
                'amil_id' => $certification->amil_id,
                'name' => $certification->name,
                'issuer' => $certification->issuer,
                'certificate_number' => $certification->certificate_number,
                'issued_at' => $certification->issued_at?->toDateString(),
                'expires_at' => $certification->expires_at?->toDateTimeString(),
                'document_id' => $certification->document_id,
            ],
        ];
    }
}
