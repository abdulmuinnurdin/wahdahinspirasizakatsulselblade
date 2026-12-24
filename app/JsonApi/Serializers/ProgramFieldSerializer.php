<?php

namespace App\JsonApi\Serializers;

use App\Models\ProgramField\ProgramField;

/** Mengubah bidang Program menjadi resource JSON:API bertipe `program-fields`. */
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
