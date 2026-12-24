<?php

namespace App\JsonApi\Serializers;

use App\Models\Document\Document;
use App\Support\ApiFormat;

/** Mengubah dokumen menjadi resource JSON:API bertipe `documents`. */
final class DocumentSerializer
{
    /** Bentuk JSON:API satu dokumen. */
    public static function resource(Document $document): array
    {
        return [
            'type' => 'documents',
            'id' => (string) $document->getKey(),
            'attributes' => [
                'document_type_id' => $document->document_type_id,
                'document_type_name' => $document->documentType?->name,
                'original_name' => $document->original_name,
                'mime_type' => $document->mime_type,
                'size' => $document->size,
                'expires_at' => $document->expires_at?->toDateTimeString(),
                'expires_at_formatted' => ApiFormat::date($document->expires_at),
            ],
        ];
    }
}
