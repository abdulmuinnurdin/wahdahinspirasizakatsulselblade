<?php

namespace App\JsonApi\Serializers;

use App\Models\DocumentType\DocumentType;

/** Mengubah jenis dokumen menjadi resource JSON:API bertipe `document-types`. */
final class DocumentTypeSerializer
{
    /** Bentuk JSON:API satu jenis dokumen. */
    public static function resource(DocumentType $documentType): array
    {
        return [
            'type' => 'document-types',
            'id' => (string) $documentType->getKey(),
            'attributes' => [
                'code' => $documentType->code,
                'name' => $documentType->name,
                'is_active' => $documentType->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $documentTypes): array
    {
        $result = [];

        foreach ($documentTypes as $documentType) {
            $result[] = self::resource($documentType);
        }

        return $result;
    }
}
