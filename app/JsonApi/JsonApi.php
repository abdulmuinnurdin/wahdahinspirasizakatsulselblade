<?php

namespace App\JsonApi;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/** Pembentuk dokumen dan response JSON:API. Semua response API disusun lewat class ini. */
final class JsonApi
{
    public const MEDIA_TYPE = 'application/vnd.api+json';

    public static function document(mixed $data, array $members = []): array
    {
        return ['jsonapi' => ['version' => '1.1'], 'data' => $data] + $members;
    }

    /** Dokumen meta-only (TANPA key 'data') — untuk state transisi sah tanpa resource, misal "2FA required". */
    public static function meta(array $meta): array
    {
        return ['jsonapi' => ['version' => '1.1'], 'meta' => $meta];
    }

    public static function response(array $document, int $status = 200, array $headers = []): JsonResponse
    {
        return response()->json($document, $status, ['Content-Type' => self::MEDIA_TYPE] + $headers);
    }

    /** Satu objek error JSON:API. Tanpa $code, kodenya dibuat dari $title (snake_case). */
    public static function error(int $status, string $title, ?string $detail = null, ?string $pointer = null, ?string $parameter = null, ?string $code = null): array
    {
        $error = ['status' => (string) $status, 'code' => $code ?? Str::snake($title), 'title' => $title];

        if ($detail !== null) {
            $error['detail'] = $detail;
        }
        if ($pointer !== null) {
            $error['source']['pointer'] = $pointer;
        }
        if ($parameter !== null) {
            $error['source']['parameter'] = $parameter;
        }

        return $error;
    }
}
