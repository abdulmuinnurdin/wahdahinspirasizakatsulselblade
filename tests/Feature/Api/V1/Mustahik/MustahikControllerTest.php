<?php

namespace Tests\Feature\Api\V1\Mustahik;

use App\Models\AccessLevel\AccessLevel;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Mustahik\Mustahik;
use App\Models\Occupation\Occupation;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class MustahikControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'mustahik.view', 'mustahik.create', 'mustahik.update', 'mustahik.manage',
    ];

    /**
     * Scoping Mustahik (BR-MHK-09) ditentukan lewat Organization Unit bertipe outlet yang
     * outlet_id-nya sama dengan outlet geografi, persis pola DonaturControllerTest.
     */
    private function createOutletWithOrganizationUnit(): Outlet
    {
        $country = Country::factory()->create();
        $province = Province::factory()->create(['country_id' => $country->id]);
        $city = City::factory()->create(['province_id' => $province->id]);
        $outlet = Outlet::factory()->create(['city_id' => $city->id]);

        OrganizationUnit::factory()->create([
            'unit_type' => OrganizationUnit::TYPE_OUTLET,
            'outlet_id' => $outlet->id,
            'country_id' => null,
        ]);

        return $outlet;
    }

    private function mustahikPayload(Outlet $outlet, array $overrides = []): array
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

    public function test_guest_cannot_list_mustahiks(): void
    {
        $this->getJson('/api/v1/mustahiks', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_mustahik_with_auto_generated_code_and_active_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $payload = ['data' => ['type' => 'mustahiks', 'attributes' => $this->mustahikPayload($outlet)]];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/mustahiks', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.attributes.status', 'active')
            ->assertJsonPath('data.attributes.name', 'Budi Santoso');

        $mustahikCode = $response->json('data.attributes.mustahik_code');
        $this->assertNotEmpty($mustahikCode);
        $this->assertStringStartsWith('MHK-', $mustahikCode);
        $this->assertDatabaseHas('mustahiks', ['mustahik_code' => $mustahikCode, 'status' => 'active']);

        $this->recordApiExample('v1', 'Mustahiks', 'Create Mustahik', 'POST', '/api/v1/mustahiks', $response, $payload);
    }

    /** BR-MHK-12/AC-MHK-17: domicile_status wajib. */
    public function test_create_without_domicile_status_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $payload = $this->mustahikPayload($outlet);
        unset($payload['domicile_status']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/mustahiks', [
                'data' => ['type' => 'mustahiks', 'attributes' => $payload],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/domicile_status');
    }

    /** AC-MHK-12: Gerai wajib. */
    public function test_create_without_outlet_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $payload = $this->mustahikPayload($outlet);
        unset($payload['outlet_id']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/mustahiks', [
                'data' => ['type' => 'mustahiks', 'attributes' => $payload],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/outlet_id');
    }

    /** BR-MHK-01: province_id harus konsisten dengan outlet_id (lewat city). */
    public function test_create_with_inconsistent_geography_hierarchy_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $otherProvince = Province::factory()->create();

        $payload = $this->mustahikPayload($outlet, ['province_id' => $otherProvince->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/mustahiks', [
                'data' => ['type' => 'mustahiks', 'attributes' => $payload],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/province_id');
    }

    /** BR-MHK-08: business_field_id wajib jika Pekerjaan bertipe pengusaha. */
    public function test_create_with_entrepreneur_occupation_without_business_field_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $occupation = Occupation::factory()->create(['is_entrepreneur' => true]);

        $payload = $this->mustahikPayload($outlet, ['occupation_id' => $occupation->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/mustahiks', [
                'data' => ['type' => 'mustahiks', 'attributes' => $payload],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/business_field_id');
    }

    /** nik/no_kk/phone tersimpan sebagai ciphertext, tapi akses lewat model mengembalikan plaintext (BR-MHK-05/06). */
    public function test_nik_no_kk_and_phone_are_encrypted_at_rest_but_decrypted_via_model(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/mustahiks', [
                'data' => ['type' => 'mustahiks', 'attributes' => $this->mustahikPayload($outlet, [
                    'nik' => '3171234567890001',
                    'no_kk' => '3171234567890002',
                    'phone' => '081234567890',
                ])],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.nik', '3171234567890001')
            ->assertJsonPath('data.attributes.no_kk', '3171234567890002')
            ->assertJsonPath('data.attributes.phone', '081234567890');

        $mustahik = Mustahik::query()->findOrFail($response->json('data.id'));
        $this->assertNotEquals('3171234567890001', $mustahik->getRawOriginal('nik'));
        $this->assertNotEquals('3171234567890002', $mustahik->getRawOriginal('no_kk'));
        $this->assertNotEquals('081234567890', $mustahik->getRawOriginal('phone'));
        $this->assertSame('3171234567890001', $mustahik->nik);
        $this->assertSame('3171234567890002', $mustahik->no_kk);
        $this->assertSame('081234567890', $mustahik->phone);
    }

    /** BR-MHK-07/AC-MHK-15: total_family_income = jumlah 4 kolom sumber, tanpa input manual. */
    public function test_total_family_income_is_auto_calculated_on_create_and_update(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/mustahiks', [
                'data' => ['type' => 'mustahiks', 'attributes' => $this->mustahikPayload($outlet, [
                    'primary_income' => 1000000,
                    'additional_income' => 200000,
                    'spouse_income' => 300000,
                    'family_member_income' => 50000,
                ])],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.total_family_income', '1550000.00')
            ->assertJsonPath('data.attributes.total_family_income_formatted', 'Rp. 1.550.000,-');

        $mustahikId = $response->json('data.id');
        $updatePayload = ['data' => ['type' => 'mustahiks', 'attributes' => ['spouse_income' => 0]]];

        $updateResponse = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/mustahiks/{$mustahikId}", $updatePayload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $updateResponse->assertStatus(200)->assertJsonPath('data.attributes.total_family_income', '1250000.00');

        $this->recordApiExample('v1', 'Mustahiks', 'Update Mustahik', 'PATCH', '/api/v1/mustahiks/{id}', $updateResponse, $updatePayload);
    }

    /** total_family_income read-only, tidak bisa diubah manual lewat update (BR-MHK-07). */
    public function test_total_family_income_cannot_be_set_manually_via_update(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $mustahik = Mustahik::factory()->forOutlet($outlet)->create();

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/mustahiks/{$mustahik->id}", [
                'data' => ['type' => 'mustahiks', 'attributes' => ['total_family_income' => 99999999]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/total_family_income');
    }

    public function test_authenticated_user_can_list_and_filter_mustahiks_by_outlet(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outletA = $this->createOutletWithOrganizationUnit();
        $outletB = $this->createOutletWithOrganizationUnit();

        Mustahik::factory()->forOutlet($outletA)->create();
        Mustahik::factory()->forOutlet($outletB)->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/mustahiks?filter[outlet_id]='.$outletA->id, ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Mustahiks', 'List Mustahiks', 'GET', '/api/v1/mustahiks', $response);
    }

    public function test_authenticated_user_can_show_mustahik(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $mustahik = Mustahik::factory()->forOutlet($outlet)->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/mustahiks/{$mustahik->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('data.id', (string) $mustahik->id);

        $this->recordApiExample('v1', 'Mustahiks', 'Show Mustahik', 'GET', '/api/v1/mustahiks/{id}', $response);
    }

    /** FR-MHK-01/AC-MHK-02: search teks bebas pakai name/mustahik_code. */
    public function test_search_filter_matches_name_or_mustahik_code(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();

        $target = Mustahik::factory()->forOutlet($outlet)->create(['name' => 'Siti Aminah']);
        Mustahik::factory()->forOutlet($outlet)->create(['name' => 'Joko Widodo']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/mustahiks?filter[search]=Siti', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.name', 'Siti Aminah');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/mustahiks?filter[search]='.$target->mustahik_code, ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);
    }

    /** BR-MHK-09/AC-MHK-13: user tanpa access scope sama sekali melihat list kosong. */
    public function test_user_without_any_organization_unit_scope_sees_empty_list(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->givePermissionTo(self::PERMISSIONS);

        $outlet = $this->createOutletWithOrganizationUnit();
        Mustahik::factory()->forOutlet($outlet)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/mustahiks', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 0);
    }

    public function test_status_transitions_activate_and_deactivate(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $mustahik = Mustahik::factory()->forOutlet($outlet)->create(['status' => Mustahik::STATUS_ACTIVE]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/mustahiks/{$mustahik->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $deactivateResponse->assertStatus(200)->assertJsonPath('data.attributes.status', 'inactive');
        $this->recordApiExample('v1', 'Mustahiks', 'Deactivate Mustahik', 'POST', '/api/v1/mustahiks/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/mustahiks/{$mustahik->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $activateResponse->assertStatus(200)->assertJsonPath('data.attributes.status', 'active');
        $this->recordApiExample('v1', 'Mustahiks', 'Activate Mustahik', 'POST', '/api/v1/mustahiks/{id}/activate', $activateResponse);
    }

    /** BR-MHK-04/AC-MHK-16: tanpa delete, hanya soft-deactivate lewat status. */
    public function test_no_destroy_route_is_registered_for_mustahiks(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $mustahik = Mustahik::factory()->forOutlet($outlet)->create();

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/mustahiks/{$mustahik->id}", [], ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(405);

        $this->assertDatabaseHas('mustahiks', ['id' => $mustahik->id]);
    }

    public function test_user_without_permission_cannot_create_mustahik(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $outlet = $this->createOutletWithOrganizationUnit();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/mustahiks', [
                'data' => ['type' => 'mustahiks', 'attributes' => $this->mustahikPayload($outlet)],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    /** BR-MHK-13: transisi status dibatasi ke permission mustahik.manage, update saja tidak cukup. */
    public function test_user_with_update_but_without_manage_permission_cannot_transition_status(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = $this->userWithPermissions(['mustahik.view', 'mustahik.update']);
        $outlet = $this->createOutletWithOrganizationUnit();
        $mustahik = Mustahik::factory()->forOutlet($outlet)->create(['status' => Mustahik::STATUS_ACTIVE]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/mustahiks/{$mustahik->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ])
            ->assertStatus(403);
    }

    /** BR-MHK-11/AC-MHK-07: seluruh foto privat, tersimpan di disk, tidak ada URL publik langsung. */
    public function test_photo_uploads_are_stored_on_private_disk(): void
    {
        Storage::fake('local');

        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $mustahik = Mustahik::factory()->forOutlet($outlet)->create();

        $recordNames = [
            'home_photo' => 'Upload Home Photo Mustahik',
            'profile_photo' => 'Upload Profile Photo Mustahik',
            'ktp_photo' => 'Upload Ktp Photo Mustahik',
            'kk_photo' => 'Upload Kk Photo Mustahik',
        ];

        foreach (['home-photo' => 'home_photo', 'profile-photo' => 'profile_photo', 'ktp-photo' => 'ktp_photo', 'kk-photo' => 'kk_photo'] as $endpoint => $field) {
            $file = UploadedFile::fake()->image($field.'.jpg', 100, 100)->size(200);

            $response = $this->actingAs($user, 'sanctum')
                ->post("/api/v1/mustahiks/{$mustahik->id}/{$endpoint}", [$field => $file], ['Accept' => self::MEDIA_TYPE]);

            $response->assertStatus(200)->assertJsonPath("data.attributes.{$field}.has_file", true);

            $this->recordApiExample(
                'v1',
                'Mustahiks',
                $recordNames[$field],
                'POST',
                "/api/v1/mustahiks/{id}/{$endpoint}",
                $response,
                [$field => '(binary file)'],
            );
        }

        $mustahik->refresh();
        Storage::disk('local')->assertExists($mustahik->home_photo_path);
        Storage::disk('local')->assertExists($mustahik->profile_photo_path);
        Storage::disk('local')->assertExists($mustahik->ktp_photo_path);
        Storage::disk('local')->assertExists($mustahik->kk_photo_path);
        $this->assertSame('local', $mustahik->home_photo_disk);
    }

    /** IDOR guard: user di outlet lain tidak bisa download foto privat Mustahik ini. */
    public function test_user_from_other_outlet_cannot_download_private_photo(): void
    {
        Storage::fake('local');

        $owner = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $mustahik = Mustahik::factory()->forOutlet($outlet)->create();

        $file = UploadedFile::fake()->image('ktp.jpg', 100, 100)->size(200);
        $this->actingAs($owner, 'sanctum')
            ->post("/api/v1/mustahiks/{$mustahik->id}/ktp-photo", ['ktp_photo' => $file], ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200);

        $this->seed(RolesAndPermissionsSeeder::class);
        $otherUser = User::factory()->create();
        // Guard dipaksa eksplisit 'web' — actingAs(..., 'sanctum') di atas mengubah
        // default guard resolution untuk sisa test (msd-laravel-authorization skill §1).
        $otherUser->givePermissionTo(
            Permission::whereIn('name', self::PERMISSIONS)->where('guard_name', 'web')->get(),
        );
        // Scope-nya outlet lain, bukan ALL (beda dari GrantsFullAccess).
        $otherOutlet = $this->createOutletWithOrganizationUnit();
        UserAccess::factory()->create([
            'user_id' => $otherUser->id,
            'access_level_id' => AccessLevel::query()->firstOrCreate(
                ['code' => AccessLevel::LOCAL],
                ['name' => AccessLevel::LOCAL],
            )->id,
            'organization_unit_id' => OrganizationUnit::query()->where('outlet_id', $otherOutlet->id)->value('id'),
        ]);

        $this->actingAs($otherUser, 'sanctum')
            ->get("/api/v1/mustahiks/{$mustahik->id}/ktp-photo/download", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    /** AC-MHK-01: filter Negara saja, dan kombinasi Provinsi + Gerai. */
    public function test_list_can_be_filtered_by_country_only(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outletA = $this->createOutletWithOrganizationUnit();
        $outletB = $this->createOutletWithOrganizationUnit();

        Mustahik::factory()->forOutlet($outletA)->create();
        Mustahik::factory()->forOutlet($outletB)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/mustahiks?filter[country_id]='.$outletA->city->province->country_id, ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_list_can_be_filtered_by_province_and_outlet_combination(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outletA = $this->createOutletWithOrganizationUnit();
        $siblingOutlet = Outlet::factory()->create(['city_id' => $outletA->city_id]);
        OrganizationUnit::factory()->create([
            'unit_type' => OrganizationUnit::TYPE_OUTLET,
            'outlet_id' => $siblingOutlet->id,
            'country_id' => null,
        ]);

        $match = Mustahik::factory()->forOutlet($outletA)->create();
        Mustahik::factory()->forOutlet($siblingOutlet)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/mustahiks?filter[province_id]='.$outletA->city->province_id.'&filter[outlet_id]='.$outletA->id, ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $match->id);
    }
}
