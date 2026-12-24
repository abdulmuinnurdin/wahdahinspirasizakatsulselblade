<?php

namespace App\JsonApi\Serializers;

use App\Models\AmilCertification\AmilCertification;
use App\Support\ApiFormat;

/** Mengubah sertifikasi Amil menjadi resource JSON:API bertipe `amil-certifications`. */
final class AmilCertificationSerializer
{
    /** Bentuk JSON:API satu sertifikasi Amil. */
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
                'issued_at_formatted' => ApiFormat::date($certification->issued_at),
                'expires_at' => $certification->expires_at?->toDateTimeString(),
                'expires_at_formatted' => ApiFormat::date($certification->expires_at),
                'document_id' => $certification->document_id,
            ],
        ];
    }
}
