<?php

namespace App\JsonApi\Serializers;

use App\Models\Program\Program;
use App\Support\ApiFormat;

/** Mengubah Program menjadi resource JSON:API bertipe `programs`. */
final class ProgramSerializer
{
    /** Bentuk JSON:API satu Program. */
    public static function resource(Program $program): array
    {
        return [
            'type' => 'programs',
            'id' => (string) $program->getKey(),
            'attributes' => [
                'program_code' => $program->program_code,
                'name' => $program->name,
                'description' => $program->description,
                'target_amount' => $program->target_amount,
                'target_amount_formatted' => ApiFormat::rupiah($program->target_amount),
                'status' => $program->status,
            ],
            'relationships' => [
                'annual-goal' => self::toOne('annual-goals', $program->annual_goal_id),
                'program-cluster' => self::toOne('program-clusters', $program->cluster_id),
                'program-field' => self::toOne('program-fields', $program->field_id),
                'donatur-category' => self::toOne('donatur-categories', $program->donatur_category_id),
                'organization-unit' => self::toOne('organization-units', $program->organization_unit_id),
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

    private static function toOne(string $type, ?int $id): array
    {
        return ['data' => $id ? ['type' => $type, 'id' => (string) $id] : null];
    }
}
