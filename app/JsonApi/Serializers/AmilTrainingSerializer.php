<?php

namespace App\JsonApi\Serializers;

use App\Models\AmilTraining\AmilTraining;

final class AmilTrainingSerializer
{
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
                'end_date' => $training->end_date?->toDateString(),
                'expires_at' => $training->expires_at?->toDateTimeString(),
                'certificate_number' => $training->certificate_number,
                'document_id' => $training->document_id,
            ],
        ];
    }
}
