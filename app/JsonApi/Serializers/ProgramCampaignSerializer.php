<?php

namespace App\JsonApi\Serializers;

use App\Models\ProgramCampaign\ProgramCampaign;

final class ProgramCampaignSerializer
{
    public static function resource(ProgramCampaign $campaign): array
    {
        return [
            'type' => 'program-campaigns',
            'id' => (string) $campaign->getKey(),
            'attributes' => [
                'name' => $campaign->name,
                'start_date' => $campaign->start_date?->toDateString(),
                'end_date' => $campaign->end_date?->toDateString(),
                'target_amount' => $campaign->target_amount,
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
