<?php

namespace App\JsonApi\Serializers;

use App\Models\ProgramCluster\ProgramCluster;

/** Mengubah cluster Program menjadi resource JSON:API bertipe `program-clusters`. */
final class ProgramClusterSerializer
{
    public static function resource(ProgramCluster $programCluster): array
    {
        return [
            'type' => 'program-clusters',
            'id' => (string) $programCluster->getKey(),
            'attributes' => [
                'name' => $programCluster->name,
                'is_active' => $programCluster->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $programClusters): array
    {
        $result = [];

        foreach ($programClusters as $programCluster) {
            $result[] = self::resource($programCluster);
        }

        return $result;
    }
}
