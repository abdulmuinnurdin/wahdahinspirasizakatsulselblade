<?php

namespace Tests\Feature\Api\V1\Mustahik;

use App\Models\Mustahik\Mustahik;
use App\Models\Outlet\Outlet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/**
 * BR-MHK-09 / AC-MHK-13: user scope Provinsi A melihat & mengelola Mustahik di seluruh
 * Kota/Gerai Provinsi A, dan TIDAK bisa menyentuh Mustahik Provinsi B lewat endpoint apa pun.
 */
class MustahikRegionalScopeTest extends TestCase
{
    use BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'mustahik.view', 'mustahik.create', 'mustahik.update', 'mustahik.manage',
    ];

    private function headers(): array
    {
        return ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE];
    }

    private function payload(Outlet $outlet, array $overrides = []): array
    {
        $city = $outlet->city;

        return array_merge([
            'name' => 'Budi Santoso',
            'ktp_address' => 'Jl. KTP No. 1',
            'domicile_address' => 'Jl. Domisili No. 2',
            'country_id' => $city->province->country_id,
            'province_id' => $city->province_id,
            'city_id' => $city->id,
            'district_name' => 'Kecamatan Test',
            'village_name' => 'Kelurahan Test',
            'domicile_status' => 'tetap',
            'outlet_id' => $outlet->id,
            'phone' => '081234567890',
        ], $overrides);
    }

    public function test_province_scoped_user_sees_all_mustahiks_in_own_province_but_not_other_province(): void
    {
        $provinceA = $this->createProvinceWithOutlets(2);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);

        $inCityA1 = Mustahik::factory()->forOutlet($provinceA['outlets'][0])->create();
        $inCityA2 = Mustahik::factory()->forOutlet($provinceA['outlets'][1])->create();
        $inProvinceB = Mustahik::factory()->forOutlet($provinceB['outlets'][0])->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/mustahiks', ['Accept' => self::MEDIA_TYPE]);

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
        Mustahik::factory()->forOutlet($provinceB['outlets'][0])->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/mustahiks?filter[province_id]='.$provinceB['province']->id, ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 0);
    }

    public function test_province_scoped_user_cannot_show_mustahik_in_other_province(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $mustahik = Mustahik::factory()->forOutlet($provinceB['outlets'][0])->create();

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/mustahiks/{$mustahik->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_province_scoped_user_cannot_update_mustahik_in_other_province(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $mustahik = Mustahik::factory()->forOutlet($provinceB['outlets'][0])->create(['name' => 'Asli']);

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/mustahiks/{$mustahik->id}", [
                'data' => ['type' => 'mustahiks', 'id' => (string) $mustahik->id, 'attributes' => ['name' => 'Diubah']],
            ], $this->headers())
            ->assertStatus(403);

        $this->assertDatabaseHas('mustahiks', ['id' => $mustahik->id, 'name' => 'Asli']);
    }

    public function test_province_scoped_user_cannot_transition_status_of_mustahik_in_other_province(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $mustahik = Mustahik::factory()->forOutlet($provinceB['outlets'][0])->create(['status' => Mustahik::STATUS_ACTIVE]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/mustahiks/{$mustahik->id}/deactivate", [], $this->headers())
            ->assertStatus(403);

        $this->assertDatabaseHas('mustahiks', ['id' => $mustahik->id, 'status' => Mustahik::STATUS_ACTIVE]);
    }

    public function test_province_scoped_user_cannot_download_private_photo_of_mustahik_in_other_province(): void
    {
        Storage::fake('local');

        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $mustahik = Mustahik::factory()->forOutlet($provinceB['outlets'][0])->create([
            'home_photo_path' => 'mustahiks/home/secret.jpg',
            'home_photo_disk' => 'local',
            'home_photo_original_name' => 'secret.jpg',
        ]);
        Storage::disk('local')->put('mustahiks/home/secret.jpg', 'x');

        $this->actingAs($user, 'sanctum')
            ->get("/api/v1/mustahiks/{$mustahik->id}/home-photo/download", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_province_scoped_user_can_create_mustahik_in_any_outlet_of_own_province(): void
    {
        $provinceA = $this->createProvinceWithOutlets(2);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/mustahiks', [
                'data' => ['type' => 'mustahiks', 'attributes' => $this->payload($provinceA['outlets'][1])],
            ], $this->headers())
            ->assertStatus(201);
    }

    public function test_province_scoped_user_cannot_create_mustahik_in_other_province_outlet(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/mustahiks', [
                'data' => ['type' => 'mustahiks', 'attributes' => $this->payload($provinceB['outlets'][0])],
            ], $this->headers())
            ->assertStatus(403);

        $this->assertDatabaseCount('mustahiks', 0);
    }

    /** IDOR: Mustahik milik scope sendiri tidak boleh dipindah ke Gerai di luar scope lewat update. */
    public function test_province_scoped_user_cannot_move_mustahik_to_other_province_outlet(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $mustahik = Mustahik::factory()->forOutlet($provinceA['outlets'][0])->create();
        $target = $provinceB['outlets'][0];

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/mustahiks/{$mustahik->id}", [
                'data' => [
                    'type' => 'mustahiks',
                    'id' => (string) $mustahik->id,
                    'attributes' => [
                        'country_id' => $target->city->province->country_id,
                        'province_id' => $target->city->province_id,
                        'city_id' => $target->city_id,
                        'outlet_id' => $target->id,
                    ],
                ],
            ], $this->headers())
            ->assertStatus(403);

        $this->assertDatabaseHas('mustahiks', ['id' => $mustahik->id, 'outlet_id' => $provinceA['outlets'][0]->id]);
    }

    public function test_province_scoped_user_can_move_mustahik_between_outlets_of_own_province(): void
    {
        $provinceA = $this->createProvinceWithOutlets(2);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $mustahik = Mustahik::factory()->forOutlet($provinceA['outlets'][0])->create();
        $target = $provinceA['outlets'][1];

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/mustahiks/{$mustahik->id}", [
                'data' => [
                    'type' => 'mustahiks',
                    'id' => (string) $mustahik->id,
                    'attributes' => ['city_id' => $target->city_id, 'outlet_id' => $target->id],
                ],
            ], $this->headers())
            ->assertStatus(200);

        $this->assertDatabaseHas('mustahiks', ['id' => $mustahik->id, 'outlet_id' => $target->id]);
    }

    /** AC-MHK-09: nik/no_kk/phone sama dengan Mustahik lain tetap diterima (tanpa unique check). */
    public function test_duplicate_nik_no_kk_and_phone_are_accepted(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], self::PERMISSIONS);
        $payload = $this->payload($provinceA['outlets'][0], [
            'nik' => '7371000000000001',
            'no_kk' => '7371000000000002',
        ]);

        foreach ([1, 2] as $attempt) {
            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/mustahiks', [
                    'data' => ['type' => 'mustahiks', 'attributes' => $payload],
                ], $this->headers())
                ->assertStatus(201);
        }

        $this->assertDatabaseCount('mustahiks', 2);
    }
}
