<?php

namespace App\JsonApi\Serializers;

use App\Models\ProgramField\ProgramField;

final class ProgramFieldSerializer
{
    public static function resource(ProgramField $programField): array
    {
        return [
            'type' => 'program-fields',
            'id' => (string) $programField->getKey(),
            'attributes' => [
                'name' => $programField->name,
                'is_active' => $programField->is_active,
            ],
            'relationships' => [
                'program_cluster' => [
                    'data' => $programField->program_cluster_id ? ['type' => 'program-clusters', 'id' => (string) $programField->program_cluster_id] : null,
                ],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $programFields): array
    {
        $result = [];

        foreach ($programFields as $programField) {
            $result[] = self::resource($programField);
        }

        return $result;
    }
}
