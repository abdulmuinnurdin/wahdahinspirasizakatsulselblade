<?php

namespace App\JsonApi\Serializers;

use App\Models\AmilTraining\AmilTraining;
use App\Support\ApiFormat;

/** Mengubah pelatihan Amil menjadi resource JSON:API bertipe `amil-trainings`. */
final class AmilTrainingSerializer
{
    /** Bentuk JSON:API satu pelatihan Amil. */
    public static function resource(AmilTraining $training): array
    {
        return [
            'type' => 'amil-trainings',
            'id' => (string) $training->getKey(),
            'attributes' => [
                'amil_id' => $training->amil_id,
                'name' => $training->name,
                'organizer' => $training->organizer,
                'start_date' => $training->start_date?->toDateString(),
                'start_date_formatted' => ApiFormat::date($training->start_date),
                'end_date' => $training->end_date?->toDateString(),
                'end_date_formatted' => ApiFormat::date($training->end_date),
                'expires_at' => $training->expires_at?->toDateTimeString(),
                'expires_at_formatted' => ApiFormat::date($training->expires_at),
                'certificate_number' => $training->certificate_number,
                'document_id' => $training->document_id,
            ],
        ];
    }
}
