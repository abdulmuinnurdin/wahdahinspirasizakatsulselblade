<?php

namespace Tests\Feature\Api\V1\Donatur;

use App\Models\AuditLog\AuditLog;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\DonaturType\DonaturType;
use App\Models\Occupation\Occupation;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class DonaturControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'donatur.view', 'donatur.create', 'donatur.update', 'donatur.manage',
    ];

    /**
     * Scoping Donatur (BR-DNT-13) ditentukan lewat Organization Unit bertipe outlet yang
     * outlet_id-nya sama dengan outlet geografi — bukan outlet mentah saja. Helper ini
     * membangun hierarki Negara->Provinsi->Kota->Gerai SEKALIGUS Organization Unit-nya,
     * supaya user dengan scope ALL (GrantsFullAccess) atau scope spesifik bisa melihatnya.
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

    private function donaturPayload(Outlet $outlet, array $overrides = []): array
    {
        $city = $outlet->city;
        $donaturType = DonaturType::factory()->create();

        return array_merge([
            'donatur_type_id' => $donaturType->id,
            'donatur_category_ids' => [DonaturCategory::factory()->create()->id],
            'name' => 'Budi Santoso',
            'address' => 'Jl. Merdeka No. 1',
            'phone' => '081234567890',
            'email' => 'budi@example.com',
            'country_id' => $city->province->country_id,
            'province_id' => $city->province_id,
            'city_id' => $city->id,
            'outlet_id' => $outlet->id,
        ], $overrides);
    }

    public function test_guest_cannot_list_donaturs(): void
    {
        $this->getJson('/api/v1/donaturs', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_donatur_with_auto_generated_code_and_active_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donaturs', [
                'data' => ['type' => 'donaturs', 'attributes' => $this->donaturPayload($outlet)],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.attributes.status', 'active')
            ->assertJsonPath('data.attributes.name', 'Budi Santoso');

        $donaturCode = $response->json('data.attributes.donatur_code');
        $this->assertNotEmpty($donaturCode);
        $this->assertDatabaseHas('donaturs', ['donatur_code' => $donaturCode, 'status' => 'active']);
    }

    /** BR-DNT-12: Gerai wajib. */
    public function test_create_without_outlet_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $payload = $this->donaturPayload($outlet);
        unset($payload['outlet_id']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donaturs', [
                'data' => ['type' => 'donaturs', 'attributes' => $payload],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/outlet_id');
    }

    /** BR-DNT-03-05: province_id harus konsisten dengan outlet_id (lewat city). */
    public function test_create_with_inconsistent_geography_hierarchy_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $otherProvince = Province::factory()->create();

        $payload = $this->donaturPayload($outlet, ['province_id' => $otherProvince->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donaturs', [
                'data' => ['type' => 'donaturs', 'attributes' => $payload],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/province_id');
    }

    /** BR-DNT-01: donatur_type_id harus mengacu ke DonaturType yang aktif. */
    public function test_create_with_inactive_donatur_type_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $inactiveDonaturType = DonaturType::factory()->create(['is_active' => false]);

        $payload = $this->donaturPayload($outlet, ['donatur_type_id' => $inactiveDonaturType->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donaturs', [
                'data' => ['type' => 'donaturs', 'attributes' => $payload],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_type_id');
    }

    /** BR-DNT-09: business_field_id wajib jika Pekerjaan bertipe pengusaha. */
    public function test_create_with_entrepreneur_occupation_without_business_field_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $occupation = Occupation::factory()->create(['is_entrepreneur' => true]);

        $payload = $this->donaturPayload($outlet, ['occupation_id' => $occupation->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donaturs', [
                'data' => ['type' => 'donaturs', 'attributes' => $payload],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/business_field_id');
    }

    /** nik tersimpan sebagai ciphertext, tapi akses lewat model mengembalikan plaintext. */
    public function test_nik_is_encrypted_at_rest_but_decrypted_via_model(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donaturs', [
                'data' => ['type' => 'donaturs', 'attributes' => $this->donaturPayload($outlet, ['nik' => '3171234567890001'])],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)->assertJsonPath('data.attributes.nik', '3171234567890001');

        $donatur = Donatur::query()->findOrFail($response->json('data.id'));
        $this->assertNotEquals('3171234567890001', $donatur->getRawOriginal('nik'));
        $this->assertSame('3171234567890001', $donatur->nik);
    }

    public function test_authenticated_user_can_list_and_filter_donaturs_by_outlet(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outletA = $this->createOutletWithOrganizationUnit();
        $outletB = $this->createOutletWithOrganizationUnit();

        Donatur::factory()->forOutlet($outletA)->create();
        Donatur::factory()->forOutlet($outletB)->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donaturs?filter[outlet_id]='.$outletA->id, ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('meta.total', 1);
    }

    public function test_search_filter_matches_name_email_or_phone(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();

        Donatur::factory()->forOutlet($outlet)->create(['name' => 'Siti Aminah', 'email' => 'siti@example.com']);
        Donatur::factory()->forOutlet($outlet)->create(['name' => 'Joko Widodo', 'email' => 'joko@example.com']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donaturs?filter[search]=siti@example.com', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.name', 'Siti Aminah');
    }

    /** User tanpa access scope sama sekali melihat list kosong (bukan 403, bukan semua data). */
    public function test_user_without_any_organization_unit_scope_sees_empty_list(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->givePermissionTo(self::PERMISSIONS);

        $outlet = $this->createOutletWithOrganizationUnit();
        Donatur::factory()->forOutlet($outlet)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donaturs', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 0);
    }

    public function test_status_transitions_block_deactivate_activate(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $donatur = Donatur::factory()->forOutlet($outlet)->create(['status' => Donatur::STATUS_ACTIVE]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/donaturs/{$donatur->id}/block", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.attributes.status', 'blocked');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/donaturs/{$donatur->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.attributes.status', 'active');
    }

    /** Tanpa delete, konsisten dengan master data lain (BR-DNT-07). */
    public function test_no_destroy_route_is_registered_for_donaturs(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $donatur = Donatur::factory()->forOutlet($outlet)->create();

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/donaturs/{$donatur->id}", [], ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(405);

        $this->assertDatabaseHas('donaturs', ['id' => $donatur->id]);
    }

    public function test_user_without_permission_cannot_create_donatur(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $outlet = $this->createOutletWithOrganizationUnit();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donaturs', [
                'data' => ['type' => 'donaturs', 'attributes' => $this->donaturPayload($outlet)],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    /**
     * OQ-DNT-08: transisi status (block/activate/deactivate) dibatasi ke permission
     * `donatur.manage` secara khusus — `donatur.update` saja tidak cukup.
     */
    public function test_user_with_update_but_without_manage_permission_cannot_transition_status(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = $this->userWithPermissions(['donatur.view', 'donatur.update']);
        $outlet = $this->createOutletWithOrganizationUnit();
        $donatur = Donatur::factory()->forOutlet($outlet)->create(['status' => Donatur::STATUS_ACTIVE]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/donaturs/{$donatur->id}/block", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ])
            ->assertStatus(403);

        $donatur->update(['status' => Donatur::STATUS_BLOCKED]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/donaturs/{$donatur->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ])
            ->assertStatus(403);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/donaturs/{$donatur->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ])
            ->assertStatus(403);
    }

    /** §7 PRD: create Donatur WAJIB tercatat di audit_logs (skill msd-laravel-audit-trail). */
    public function test_creating_donatur_writes_audit_log(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donaturs', [
                'data' => ['type' => 'donaturs', 'attributes' => $this->donaturPayload($outlet)],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $donaturId = $response->json('data.id');

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Donatur::class,
            'auditable_id' => $donaturId,
            'event' => 'donatur.created',
        ]);

        $log = AuditLog::query()->where('auditable_id', $donaturId)->latest('id')->first();
        $this->assertNull($log->old_values);
        $this->assertSame('Budi Santoso', $log->new_values['name']);
    }

    /** update() hanya mencatat field yang benar-benar berubah (old/new sinkron). */
    public function test_updating_donatur_writes_audit_log_with_only_changed_fields(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $donatur = Donatur::factory()->forOutlet($outlet)->create(['name' => 'Nama Lama']);

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/donaturs/{$donatur->id}", [
                'data' => ['type' => 'donaturs', 'attributes' => ['name' => 'Nama Baru']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200);

        $log = AuditLog::query()->where('auditable_id', $donatur->id)
            ->where('event', 'donatur.updated')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame(['name' => 'Nama Lama'], $log->old_values);
        $this->assertSame(['name' => 'Nama Baru'], $log->new_values);
    }

    /** BR-DNT-14: transisi status WAJIB tercatat di audit_logs. */
    public function test_status_transition_writes_audit_log(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutletWithOrganizationUnit();
        $donatur = Donatur::factory()->forOutlet($outlet)->create(['status' => Donatur::STATUS_ACTIVE]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/donaturs/{$donatur->id}/block", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ])
            ->assertStatus(200);

        $log = AuditLog::query()->where('auditable_id', $donatur->id)
            ->where('event', 'donatur.status_changed')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame(['status' => 'active'], $log->old_values);
        $this->assertSame(['status' => 'blocked'], $log->new_values);
    }

    /** AC-DNT-02: filter Negara saja, dan kombinasi Provinsi + Gerai. */
    public function test_list_can_be_filtered_by_country_only(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outletA = $this->createOutletWithOrganizationUnit();
        $outletB = $this->createOutletWithOrganizationUnit();

        Donatur::factory()->forOutlet($outletA)->create();
        Donatur::factory()->forOutlet($outletB)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donaturs?filter[country_id]='.$outletA->city->province->country_id, ['Accept' => self::MEDIA_TYPE])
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

        $match = Donatur::factory()->forOutlet($outletA)->create();
        Donatur::factory()->forOutlet($siblingOutlet)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donaturs?filter[province_id]='.$outletA->city->province_id.'&filter[outlet_id]='.$outletA->id, ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $match->id);
    }
}
