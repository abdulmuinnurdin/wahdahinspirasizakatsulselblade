<?php

namespace Tests\Feature\Api\V1\Donatur;

use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\DonaturType\DonaturType;
use App\Models\Outlet\Outlet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/**
 * BR-DNT-13 / AC-DNT-14: user scope Provinsi A melihat & mengelola Donatur di seluruh
 * Kota/Gerai Provinsi A, dan TIDAK bisa menyentuh Donatur Provinsi B lewat endpoint apa pun.
 */
class DonaturRegionalScopeTest extends TestCase
{
    use BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'donatur.view', 'donatur.create', 'donatur.update', 'donatur.manage',
    ];

    private function headers(): array
    {
        return ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE];
    }

    private function payload(Outlet $outlet): array
    {
        $city = $outlet->city;

        return [
            'donatur_type_id' => DonaturType::factory()->create()->id,
            'donatur_category_ids' => [DonaturCategory::factory()->create()->id],
            'name' => 'Budi Santoso',
            'address' => 'Jl. Merdeka No. 1',
            'phone' => '081234567890',
            'country_id' => $city->province->country_id,
            'province_id' => $city->province_id,
            'city_id' => $city->id,
            'outlet_id' => $outlet->id,
        ];
    }

    public function test_province_scoped_user_sees_all_donaturs_in_own_province_but_not_other_province(): void
    {
        $provinceA = $this->createProvinceWithOutlets(2);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);

        $inCityA1 = Donatur::factory()->forOutlet($provinceA['outlets'][0])->create();
        $inCityA2 = Donatur::factory()->forOutlet($provinceA['outlets'][1])->create();
        $inProvinceB = Donatur::factory()->forOutlet($provinceB['outlets'][0])->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donaturs', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('meta.total', 2);
        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains((string) $inCityA1->id));
        $this->assertTrue($ids->contains((string) $inCityA2->id));
        $this->assertFalse($ids->contains((string) $inProvinceB->id));
    }

    public function test_filtering_by_other_province_returns_empty_instead_of_leaking(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        Donatur::factory()->forOutlet($provinceB['outlets'][0])->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donaturs?filter[province_id]='.$provinceB['province']->id, ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 0);
    }

    public function test_province_scoped_user_cannot_show_donatur_in_other_province(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $donatur = Donatur::factory()->forOutlet($provinceB['outlets'][0])->create();

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/donaturs/{$donatur->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_province_scoped_user_cannot_update_donatur_in_other_province(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $donatur = Donatur::factory()->forOutlet($provinceB['outlets'][0])->create(['name' => 'Asli']);

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/donaturs/{$donatur->id}", [
                'data' => ['type' => 'donaturs', 'id' => (string) $donatur->id, 'attributes' => ['name' => 'Diubah']],
            ], $this->headers())
            ->assertStatus(403);

        $this->assertDatabaseHas('donaturs', ['id' => $donatur->id, 'name' => 'Asli']);
    }

    public function test_province_scoped_user_cannot_transition_status_of_donatur_in_other_province(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $donatur = Donatur::factory()->forOutlet($provinceB['outlets'][0])->create(['status' => Donatur::STATUS_ACTIVE]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/donaturs/{$donatur->id}/block", [], $this->headers())
            ->assertStatus(403);

        $this->assertDatabaseHas('donaturs', ['id' => $donatur->id, 'status' => Donatur::STATUS_ACTIVE]);
    }

    public function test_province_scoped_user_cannot_download_private_photo_of_donatur_in_other_province(): void
    {
        Storage::fake('local');

        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $donatur = Donatur::factory()->forOutlet($provinceB['outlets'][0])->create([
            'ktp_photo_path' => 'donaturs/ktp/secret.jpg',
            'ktp_photo_disk' => 'local',
            'ktp_photo_original_name' => 'secret.jpg',
        ]);
        Storage::disk('local')->put('donaturs/ktp/secret.jpg', 'x');

        $this->actingAs($user, 'sanctum')
            ->get("/api/v1/donaturs/{$donatur->id}/ktp-photo/download", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_province_scoped_user_can_create_donatur_in_any_outlet_of_own_province(): void
    {
        $provinceA = $this->createProvinceWithOutlets(2);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donaturs', [
                'data' => ['type' => 'donaturs', 'attributes' => $this->payload($provinceA['outlets'][1])],
            ], $this->headers())
            ->assertStatus(201);
    }

    public function test_province_scoped_user_cannot_create_donatur_in_other_province_outlet(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donaturs', [
                'data' => ['type' => 'donaturs', 'attributes' => $this->payload($provinceB['outlets'][0])],
            ], $this->headers())
            ->assertStatus(403);

        $this->assertDatabaseCount('donaturs', 0);
    }

    /** IDOR: Donatur milik scope sendiri tidak boleh dipindah ke Gerai di luar scope lewat update. */
    public function test_province_scoped_user_cannot_move_donatur_to_other_province_outlet(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $donatur = Donatur::factory()->forOutlet($provinceA['outlets'][0])->create();
        $target = $provinceB['outlets'][0];

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/donaturs/{$donatur->id}", [
                'data' => [
                    'type' => 'donaturs',
                    'id' => (string) $donatur->id,
                    'attributes' => [
                        'country_id' => $target->city->province->country_id,
                        'province_id' => $target->city->province_id,
                        'city_id' => $target->city_id,
                        'outlet_id' => $target->id,
                    ],
                ],
            ], $this->headers())
            ->assertStatus(403);

        $this->assertDatabaseHas('donaturs', ['id' => $donatur->id, 'outlet_id' => $provinceA['outlets'][0]->id]);
    }

    public function test_province_scoped_user_can_move_donatur_between_outlets_of_own_province(): void
    {
        $provinceA = $this->createProvinceWithOutlets(2);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $donatur = Donatur::factory()->forOutlet($provinceA['outlets'][0])->create();
        $target = $provinceA['outlets'][1];

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/donaturs/{$donatur->id}", [
                'data' => [
                    'type' => 'donaturs',
                    'id' => (string) $donatur->id,
                    'attributes' => ['city_id' => $target->city_id, 'outlet_id' => $target->id],
                ],
            ], $this->headers())
            ->assertStatus(200);

        $this->assertDatabaseHas('donaturs', ['id' => $donatur->id, 'outlet_id' => $target->id]);
    }

    /** AC-DNT-08: Foto KTP tersimpan di disk privat, bisa diunduh lewat route ber-authorization oleh user se-scope. */
    public function test_ktp_photo_is_stored_privately_and_downloadable_by_user_in_scope(): void
    {
        Storage::fake('local');

        $provinceA = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $donatur = Donatur::factory()->forOutlet($provinceA['outlets'][0])->create();

        $this->actingAs($user, 'sanctum')
            ->post("/api/v1/donaturs/{$donatur->id}/ktp-photo", [
                'ktp_photo' => UploadedFile::fake()->image('ktp.jpg', 100, 100)->size(200),
            ], ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('data.attributes.ktp_photo.has_file', true);

        $donatur->refresh();
        $this->assertSame('local', $donatur->ktp_photo_disk);
        Storage::disk('local')->assertExists($donatur->ktp_photo_path);

        $this->actingAs($user, 'sanctum')
            ->get("/api/v1/donaturs/{$donatur->id}/ktp-photo/download", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200);
    }

    /** BR-DNT-10 / AC-DNT-10: NIK sama dengan Donatur lain tetap diterima (tanpa unique check). */
    public function test_duplicate_nik_is_accepted(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $outlet = $provinceA['outlets'][0];

        foreach ([1, 2] as $attempt) {
            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/donaturs', [
                    'data' => ['type' => 'donaturs', 'attributes' => $this->payload($outlet) + ['nik' => '7371000000000001']],
                ], $this->headers())
                ->assertStatus(201);
        }

        $this->assertDatabaseCount('donaturs', 2);
    }
}
