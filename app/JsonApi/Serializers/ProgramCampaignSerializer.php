<?php

namespace App\JsonApi\Serializers;

use App\Models\ProgramCampaign\ProgramCampaign;
use App\Support\ApiFormat;

/** Mengubah Campaign menjadi resource JSON:API bertipe `program-campaigns`. */
final class ProgramCampaignSerializer
{
    /** Bentuk JSON:API satu Campaign. */
    public static function resource(ProgramCampaign $campaign): array
    {
        return [
            'type' => 'program-campaigns',
            'id' => (string) $campaign->getKey(),
            'attributes' => [
                'name' => $campaign->name,
                'start_date' => $campaign->start_date?->toDateString(),
                'start_date_formatted' => ApiFormat::date($campaign->start_date),
                'end_date' => $campaign->end_date?->toDateString(),
                'end_date_formatted' => ApiFormat::date($campaign->end_date),
                'target_amount' => $campaign->target_amount,
                'target_amount_formatted' => ApiFormat::rupiah($campaign->target_amount),
                'description' => $campaign->description,
                'status' => $campaign->status,
            ],
            'relationships' => [
                'program' => ['data' => ['type' => 'programs', 'id' => (string) $campaign->program_id]],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $campaigns): array
    {
        $result = [];

        foreach ($campaigns as $campaign) {
            $result[] = self::resource($campaign);
        }

        return $result;
    }
}
