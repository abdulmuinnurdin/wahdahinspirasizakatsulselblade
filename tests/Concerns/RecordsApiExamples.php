<?php

namespace Tests\Concerns;

use Illuminate\Testing\TestResponse;
use Tests\Support\ApiExampleRecorder;

trait RecordsApiExamples
{
    /**
     * Rekam contoh request+response nyata dari hasil eksekusi test ke api-examples/{version}.json.
     * Hanya aktif saat RECORD_API_EXAMPLES=true, supaya `php artisan test` normal tidak menulis file
     * setiap kali jalan. Jalankan: RECORD_API_EXAMPLES=true php artisan test --filter=Api
     *
     * @param  array|null  $requestBody  Body request yang dikirim (data.attributes dsb), null kalau tanpa body.
     */
    protected function recordApiExample(
        string $version,
        string $group,
        string $name,
        string $method,
        string $uri,
        TestResponse $response,
        ?array $requestBody = null,
    ): TestResponse {
        if (! filter_var(env('RECORD_API_EXAMPLES', false), FILTER_VALIDATE_BOOLEAN)) {
            return $response;
        }

        ApiExampleRecorder::record($version, $group, $name, [
            'method' => $method,
            'uri' => $uri,
            'status' => $response->getStatusCode(),
            'request' => $requestBody,
            'response' => [
                'headers' => ['Content-Type' => $response->headers->get('Content-Type')],
                'body' => $response->getContent() !== '' ? $response->json() : null,
            ],
            'captured_by' => static::class.'::'.$this->name(),
        ]);

        return $response;
    }
}
