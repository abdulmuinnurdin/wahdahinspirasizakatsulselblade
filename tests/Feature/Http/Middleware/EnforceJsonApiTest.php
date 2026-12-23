<?php

namespace Tests\Feature\Http\Middleware;

use App\Http\Middleware\EnforceJsonApi;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EnforceJsonApiTest extends TestCase
{
    private const MEDIA_TYPE = 'application/vnd.api+json';

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(EnforceJsonApi::class)->group(function () {
            Route::get('/api/test-enforce-json-api/document', fn () => response()->json(['data' => null]));
            Route::get('/api/test-enforce-json-api/download', fn () => response('%PDF-1.7', 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="kwitansi.pdf"',
            ]));
            Route::get('/api/test-enforce-json-api/inline', fn () => response('png', 200, [
                'Content-Type' => 'image/png',
                'Content-Disposition' => 'inline; filename="ktp.png"',
            ]));
        });
    }

    public function test_json_responses_get_json_api_media_type(): void
    {
        $this->get('/api/test-enforce-json-api/document')->assertHeader('Content-Type', self::MEDIA_TYPE);
    }

    public function test_file_download_keeps_its_own_content_type(): void
    {
        $this->get('/api/test-enforce-json-api/download')
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('kwitansi.pdf');
    }

    public function test_inline_file_preview_keeps_its_own_content_type(): void
    {
        $this->get('/api/test-enforce-json-api/inline')->assertHeader('Content-Type', 'image/png');
    }
}
