<?php

namespace App\JsonApi\Serializers;

use App\Models\AnnualGoal\AnnualGoal;
use App\Support\ApiFormat;

final class AnnualGoalSerializer
{
    public static function resource(AnnualGoal $annualGoal): array
    {
        return [
            'type' => 'annual-goals',
            'id' => (string) $annualGoal->getKey(),
            'attributes' => [
                'year' => $annualGoal->year,
                'name' => $annualGoal->name,
                'target_amount' => $annualGoal->target_amount,
                'target_amount_formatted' => ApiFormat::rupiah($annualGoal->target_amount),
                'description' => $annualGoal->description,
                'status' => $annualGoal->status,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $annualGoals): array
    {
        $result = [];

        foreach ($annualGoals as $annualGoal) {
            $result[] = self::resource($annualGoal);
        }

        return $result;
    }
}
