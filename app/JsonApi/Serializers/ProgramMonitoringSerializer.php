<?php

namespace App\JsonApi\Serializers;

use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Support\ApiFormat;

/** Dashboard Monitoring Program (FR-PRG-10). Atribut `monitoring` diisi ProgramMonitoringService. */
final class ProgramMonitoringSerializer
{
    /**
     * Bentuk JSON:API monitoring satu Program. Atribut `monitoring` harus sudah diisi
     * ProgramMonitoringService.
     */
    public static function program(Program $program): array
    {
        return [
            'type' => 'program-monitorings',
            'id' => (string) $program->getKey(),
            'attributes' => [
                'program_code' => $program->program_code,
                'name' => $program->name,
                'status' => $program->status,
                'target_amount' => $program->target_amount,
                'target_amount_formatted' => ApiFormat::rupiah($program->target_amount),
                ...self::metrics($program->monitoring),
            ],
            'relationships' => [
                'program' => self::toOne('programs', $program->id),
                'annual-goal' => self::toOne('annual-goals', $program->annual_goal_id),
                'program-cluster' => self::toOne('program-clusters', $program->cluster_id),
                'program-field' => self::toOne('program-fields', $program->field_id),
                'organization-unit' => self::toOne('organization-units', $program->organization_unit_id),
            ],
            'meta' => [
                'labels' => [
                    'annual_goal' => $program->annualGoal?->name,
                    'program_cluster' => $program->cluster?->name,
                    'program_field' => $program->field?->name,
                    'organization_unit' => $program->organizationUnit?->name,
                ],
            ],
        ];
    }

    /**
     * Bentuk JSON:API monitoring satu Campaign. Atribut `monitoring` harus sudah diisi
     * ProgramMonitoringService.
     */
    public static function campaign(ProgramCampaign $campaign): array
    {
        return [
            'type' => 'program-campaign-monitorings',
            'id' => (string) $campaign->getKey(),
            'attributes' => [
                'name' => $campaign->name,
                'status' => $campaign->status,
                'target_amount' => $campaign->target_amount,
                'target_amount_formatted' => ApiFormat::rupiah($campaign->target_amount),
                ...self::metrics($campaign->monitoring),
            ],
            'relationships' => [
                'program-campaign' => self::toOne('program-campaigns', $campaign->id),
                'program' => self::toOne('programs', $campaign->program_id),
            ],
        ];
    }

    /** Isi `meta.summary` dokumen collection. */
    public static function summary(array $summary): array
    {
        $goal = $summary['annual_goal'];

        return [
            'program_count' => $summary['program_count'],
            'annual_goal' => $goal === null ? null : [
                'id' => (string) $goal->id,
                'year' => $goal->year,
                'name' => $goal->name,
                'target_amount' => $goal->target_amount,
                'target_amount_formatted' => ApiFormat::rupiah($goal->target_amount),
            ],
            ...self::metrics($summary['metrics']),
        ];
    }

    /** Menambahkan versi `_formatted` (rupiah) untuk setiap angka berakhiran `_amount`. */
    private static function metrics(array $metrics): array
    {
        $attributes = [];

        foreach ($metrics as $key => $value) {
            $attributes[$key] = $value;

            if (str_ends_with($key, '_amount')) {
                $attributes["{$key}_formatted"] = ApiFormat::rupiah($value);
            }
        }

        return $attributes;
    }

    private static function toOne(string $type, ?int $id): array
    {
        return ['data' => $id ? ['type' => $type, 'id' => (string) $id] : null];
    }
}
