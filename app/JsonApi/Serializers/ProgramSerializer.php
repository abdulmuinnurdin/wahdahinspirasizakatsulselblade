<?php

namespace App\JsonApi\Serializers;

use App\Models\Program\Program;

final class ProgramSerializer
{
    public static function resource(Program $program): array
    {
        return [
            'type' => 'programs',
            'id' => (string) $program->getKey(),
            'attributes' => [
                'name' => $program->name,
                'is_active' => $program->is_active,
            ],
            'relationships' => [
                'program_field' => [
                    'data' => $program->program_field_id ? ['type' => 'program-fields', 'id' => (string) $program->program_field_id] : null,
                ],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $programs): array
    {
        $result = [];

        foreach ($programs as $program) {
            $result[] = self::resource($program);
        }

        return $result;
    }
}
