<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * Pesan error/validasi API (field `detail`) ditampilkan halaman admin lewat toast,
 * jadi wajib ikut users.language — tidak boleh campuran bahasa (msd-laravel-i18n).
 */
class ApiLocaleTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private function postEmptyCountry(string $language)
    {
        $user = $this->userWithPermissions(['country.view', 'country.create']);
        $user->update(['language' => $language]);

        return $this->actingAs($user, 'sanctum')->postJson('/api/v1/countries', [
            'data' => ['type' => 'countries', 'attributes' => []],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);
    }

    public function test_validation_detail_is_indonesian_for_indonesian_user(): void
    {
        $response = $this->postEmptyCountry('id');

        $response->assertStatus(422);
        $this->assertStringContainsString('wajib diisi', $response->json('errors.0.detail'));
    }

    public function test_validation_detail_is_english_for_english_user(): void
    {
        $response = $this->postEmptyCountry('en');

        $response->assertStatus(422);
        $this->assertStringContainsString('is required', $response->json('errors.0.detail'));
    }

    public function test_session_authenticated_api_request_follows_user_language(): void
    {
        $user = $this->userWithPermissions(['country.view', 'country.create']);
        $user->update(['language' => 'en']);

        $response = $this->actingAs($user)->postJson('/api/v1/countries', [
            'data' => ['type' => 'countries', 'attributes' => []],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
        $this->assertStringContainsString('is required', $response->json('errors.0.detail'));
    }

    public function test_validation_detail_uses_translated_field_name_instead_of_raw_path(): void
    {
        $idDetails = collect($this->postEmptyCountry('id')->json('errors'))->pluck('detail')->implode(' | ');

        $this->assertStringContainsString('nama wajib diisi', strtolower($idDetails));
        $this->assertStringContainsString('kode wajib diisi', strtolower($idDetails));
        $this->assertStringNotContainsString('data.attributes', $idDetails);
    }

    public function test_english_validation_detail_uses_english_field_name(): void
    {
        $enDetails = collect($this->postEmptyCountry('en')->json('errors'))->pluck('detail')->implode(' | ');

        $this->assertStringContainsString('The name field is required.', $enDetails);
        $this->assertStringNotContainsString('data.attributes', $enDetails);
    }
}
