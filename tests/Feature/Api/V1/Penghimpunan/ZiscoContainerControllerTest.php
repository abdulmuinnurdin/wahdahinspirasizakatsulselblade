<?php

namespace Tests\Feature\Api\V1\Penghimpunan;

use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AuditLog\AuditLog;
use App\Models\Donatur\Donatur;
use App\Models\DonaturType\DonaturType;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-03/04, BR-PHM-01/05–08, FR-PHM-12. */
class ZiscoContainerControllerTest extends TestCase
{
    use BuildsRegionalScope, GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'zisco-container.view', 'zisco-container.create', 'zisco-container.update', 'zisco-container.manage',
        'donatur.view',
    ];

    private function headers(): array
    {
        return ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE];
    }

    private function payload(array $attributes, ?int $id = null): array
    {
        $data = ['type' => 'zisco-containers', 'attributes' => $attributes];

        if ($id !== null) {
            $data['id'] = (string) $id;
        }

        return ['data' => $data];
    }

    /**
     * Provinsi (scope user) dengan satu Gerai di bawahnya, plus provinsi lain di luar scope.
     *
     * @return array{province: OrganizationUnit, outlet: OrganizationUnit, otherProvince: OrganizationUnit, otherOutlet: OrganizationUnit, donatur: Donatur, otherDonatur: Donatur}
     */
    private function hierarchy(): array
    {
        $first = $this->createProvinceWithOutlets(1);
        $second = $this->createProvinceWithOutlets(1);

        $individual = DonaturType::factory()->create(['name' => DonaturType::NAME_INDIVIDUAL]);

        return [
            'province' => $first['unit'],
            'outlet' => OrganizationUnit::query()->where('outlet_id', $first['outlets'][0]->id)->firstOrFail(),
            'otherProvince' => $second['unit'],
            'otherOutlet' => OrganizationUnit::query()->where('outlet_id', $second['outlets'][0]->id)->firstOrFail(),
            'donatur' => Donatur::factory()->forOutlet($first['outlets'][0])->create(['donatur_type_id' => $individual->id]),
            'otherDonatur' => Donatur::factory()->forOutlet($second['outlets'][0])->create(['donatur_type_id' => $individual->id]),
        ];
    }

    private function amilAssignedTo(OrganizationUnit $unit, ?User $user = null, bool $primary = false): Amil
    {
        $amil = Amil::factory()->create($user ? ['user_id' => $user->id] : []);
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        AmilAssignment::factory()->create([
            'organization_member_id' => $member->id,
            'organization_unit_id' => $unit->id,
            'is_primary' => $primary,
        ]);

        return $amil;
    }

    private function create(User $user, array $attributes)
    {
        return $this->actingAs($user, 'sanctum')->postJson('/api/v1/zisco-containers', $this->payload($attributes), $this->headers());
    }

    public function test_guest_cannot_list(): void
    {
        $this->getJson('/api/v1/zisco-containers', ['Accept' => self::MEDIA_TYPE])->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $units = $this->hierarchy();

        $this->create(User::factory()->create(), [
            'type' => 'pundi', 'donatur_id' => $units['donatur']->id, 'organization_unit_id' => $units['outlet']->id, 'placed_at' => now()->toDateString(),
        ])->assertStatus(403);
    }

    public function test_create_pundi_with_defaults_and_audit(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($units['outlet']);
        $payload = $this->payload([
            'type' => 'pundi', 'donatur_id' => $units['donatur']->id, 'organization_unit_id' => $units['outlet']->id,
            'placed_at' => now()->toDateString(), 'preferred_amil_id' => $amil->id, 'location_note' => 'Di meja kasir',
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/zisco-containers', $payload, $this->headers());

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'zisco-containers')
            ->assertJsonPath('data.attributes.type', 'pundi')
            ->assertJsonPath('data.attributes.code', 'PS-000001')
            ->assertJsonPath('data.attributes.status', 'active')
            ->assertJsonPath('data.attributes.pickup_interval_days', 30)
            ->assertJsonPath('data.relationships.donatur.data.id', (string) $units['donatur']->id)
            ->assertJsonPath('data.relationships.preferred-amil.data.id', (string) $amil->id)
            ->assertJsonFragment(['type' => 'amils', 'id' => (string) $amil->id, 'attributes' => ['code' => $amil->code, 'full_name' => $amil->full_name]]);
        $this->assertNotEmpty($response->json('data.attributes.url_key'));

        $container = ZiscoContainer::query()->findOrFail($response->json('data.id'));
        $this->assertSame($user->id, $container->created_by);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'zisco_container.created',
            'auditable_type' => ZiscoContainer::class,
            'auditable_id' => $container->id,
            'organization_unit_id' => $units['outlet']->id,
        ]);

        $this->recordApiExample('v1', 'Zisco Containers', 'Create Pundi Sedekah', 'POST', '/api/v1/zisco-containers', $response, $payload);
    }

    public function test_codes_are_sequential_per_type(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $mosque = Donatur::factory()->create([
            'donatur_type_id' => DonaturType::factory()->create(['name' => 'Masjid'])->id,
            'outlet_id' => $units['donatur']->outlet_id,
        ]);
        $base = ['organization_unit_id' => $units['outlet']->id, 'placed_at' => now()->toDateString()];

        $codes = [
            $this->create($user, $base + ['type' => 'pundi', 'donatur_id' => $units['donatur']->id])->assertStatus(201)->json('data.attributes.code'),
            $this->create($user, $base + ['type' => 'kotak_amal', 'donatur_id' => $mosque->id])->assertStatus(201)->json('data.attributes.code'),
            $this->create($user, $base + ['type' => 'pundi', 'donatur_id' => $units['donatur']->id])->assertStatus(201)->json('data.attributes.code'),
            $this->create($user, $base + ['type' => 'kotak_amal', 'donatur_id' => $mosque->id])->assertStatus(201)->json('data.attributes.code'),
        ];

        $this->assertSame(['PS-000001', 'KA-000001', 'PS-000002', 'KA-000002'], $codes);
    }

    public function test_kotak_amal_cannot_be_placed_with_individual_donatur(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);

        $this->create($user, [
            'type' => 'kotak_amal', 'donatur_id' => $units['donatur']->id, 'organization_unit_id' => $units['outlet']->id, 'placed_at' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_id');

        $this->assertDatabaseCount('zisco_containers', 0);
    }

    public function test_create_kotak_amal_with_non_individual_donatur(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $shop = Donatur::factory()->create([
            'donatur_type_id' => DonaturType::factory()->create(['name' => 'Toko/Warung'])->id,
            'outlet_id' => $units['donatur']->outlet_id,
        ]);
        $payload = $this->payload([
            'type' => 'kotak_amal', 'donatur_id' => $shop->id, 'organization_unit_id' => $units['outlet']->id,
            'placed_at' => now()->toDateString(), 'pickup_interval_days' => 14,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/zisco-containers', $payload, $this->headers());

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.code', 'KA-000001')
            ->assertJsonPath('data.attributes.pickup_interval_days', 14);

        $this->recordApiExample('v1', 'Zisco Containers', 'Create Kotak Amal', 'POST', '/api/v1/zisco-containers', $response, $payload);
    }

    public function test_donatur_outside_scope_is_rejected(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);

        $this->create($user, [
            'type' => 'pundi', 'donatur_id' => $units['otherDonatur']->id, 'organization_unit_id' => $units['outlet']->id, 'placed_at' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_id');
    }

    public function test_unit_outside_scope_is_rejected(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);

        $this->create($user, [
            'type' => 'pundi', 'donatur_id' => $units['donatur']->id, 'organization_unit_id' => $units['otherProvince']->id, 'placed_at' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonPath('errors.0.source.pointer', '/data/attributes/organization_unit_id');
    }

    public function test_unit_defaults_to_active_assignment_and_is_required_without_one(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $attributes = ['type' => 'pundi', 'donatur_id' => $units['donatur']->id, 'placed_at' => now()->toDateString()];

        $this->create($user, $attributes)
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/organization_unit_id');

        $this->amilAssignedTo($units['outlet'], $user, primary: true);

        $this->create($user->fresh(), $attributes)
            ->assertStatus(201)
            ->assertJsonPath('data.relationships.organization-unit.data.id', (string) $units['outlet']->id);
    }

    public function test_collector_must_be_active_in_owning_unit_or_below(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $outsider = $this->amilAssignedTo($units['otherOutlet']);
        $outletAmil = $this->amilAssignedTo($units['outlet']);
        $base = ['type' => 'pundi', 'donatur_id' => $units['donatur']->id, 'placed_at' => now()->toDateString()];

        $this->create($user, $base + ['organization_unit_id' => $units['outlet']->id, 'preferred_amil_id' => $outsider->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/preferred_amil_id');

        // Amil di Gerai boleh menjadi Petugas Langganan Pundi milik Provinsi di atasnya.
        $this->create($user, $base + ['organization_unit_id' => $units['province']->id, 'preferred_amil_id' => $outletAmil->id])
            ->assertStatus(201);

        // Sebaliknya tidak: unit pemilik Gerai, assignment Amil sudah berakhir.
        AmilAssignment::query()->update(['status' => AmilAssignment::STATUS_ENDED]);
        $this->create($user, $base + ['organization_unit_id' => $units['outlet']->id, 'preferred_amil_id' => $outletAmil->id])
            ->assertStatus(422);
    }

    public function test_placed_at_cannot_be_in_the_future_and_interval_min_one(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $base = ['type' => 'pundi', 'donatur_id' => $units['donatur']->id, 'organization_unit_id' => $units['outlet']->id];

        $this->create($user, $base + ['placed_at' => now()->addDay()->toDateString()])->assertStatus(422);
        $this->create($user, $base + ['placed_at' => now()->toDateString(), 'pickup_interval_days' => 0])->assertStatus(422);
    }

    public function test_collector_options_lists_amils_in_unit_and_descendants(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $provinceAmil = $this->amilAssignedTo($units['province']);
        $outletAmil = $this->amilAssignedTo($units['outlet']);
        $this->amilAssignedTo($units['otherOutlet']);

        $response = $this->actingAs($user, 'sanctum')->getJson(
            "/api/v1/zisco-containers/collector-options?filter[organization_unit_id]={$units['province']->id}",
            ['Accept' => self::MEDIA_TYPE]
        );

        $response->assertStatus(200)->assertJsonCount(2, 'data');
        $this->assertEqualsCanonicalizing(
            [(string) $provinceAmil->id, (string) $outletAmil->id],
            collect($response->json('data'))->pluck('id')->all()
        );
        $this->recordApiExample('v1', 'Zisco Containers', 'List Collector Options', 'GET', '/api/v1/zisco-containers/collector-options?filter[organization_unit_id]={unit_id}', $response);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/zisco-containers/collector-options?filter[organization_unit_id]={$units['outlet']->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $outletAmil->id);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/zisco-containers/collector-options?filter[organization_unit_id]={$units['otherProvince']->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(422);
    }

    public function test_list_is_scoped_and_filterable(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $pundi = ZiscoContainer::factory()->create(['organization_unit_id' => $units['outlet']->id, 'donatur_id' => $units['donatur']->id]);
        $kotak = ZiscoContainer::factory()->kotakAmal()->create(['organization_unit_id' => $units['outlet']->id]);
        ZiscoContainer::factory()->create(['organization_unit_id' => $units['otherOutlet']->id]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/zisco-containers', ['Accept' => self::MEDIA_TYPE]);
        $response->assertStatus(200)->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 2);
        $this->recordApiExample('v1', 'Zisco Containers', 'List Zisco Containers', 'GET', '/api/v1/zisco-containers', $response);

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/zisco-containers?filter[type]=kotak_amal', ['Accept' => self::MEDIA_TYPE])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $kotak->id);

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/zisco-containers?filter[search]='.urlencode($units['donatur']->name), ['Accept' => self::MEDIA_TYPE])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $pundi->id)
            ->assertJsonFragment(['type' => 'donaturs', 'id' => (string) $units['donatur']->id]);

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/zisco-containers?filter[status]=bogus', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(422);
    }

    public function test_show_outside_scope_is_forbidden(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $mine = ZiscoContainer::factory()->create(['organization_unit_id' => $units['outlet']->id]);
        $other = ZiscoContainer::factory()->create(['organization_unit_id' => $units['otherOutlet']->id]);

        $response = $this->actingAs($user, 'sanctum')->getJson("/api/v1/zisco-containers/{$mine->id}", ['Accept' => self::MEDIA_TYPE]);
        $response->assertStatus(200)->assertJsonPath('data.id', (string) $mine->id);
        $this->recordApiExample('v1', 'Zisco Containers', 'Show Zisco Container', 'GET', '/api/v1/zisco-containers/{id}', $response);

        $this->actingAs($user, 'sanctum')->getJson("/api/v1/zisco-containers/{$other->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_update_only_changes_interval_collector_and_location_note(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $container = ZiscoContainer::factory()->create(['organization_unit_id' => $units['outlet']->id]);
        $amil = $this->amilAssignedTo($units['outlet']);
        $payload = $this->payload(['pickup_interval_days' => 15, 'preferred_amil_id' => $amil->id, 'location_note' => 'Teras rumah'], $container->id);

        $response = $this->actingAs($user, 'sanctum')->patchJson("/api/v1/zisco-containers/{$container->id}", $payload, $this->headers());
        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.pickup_interval_days', 15)
            ->assertJsonPath('data.attributes.location_note', 'Teras rumah')
            ->assertJsonPath('data.relationships.preferred-amil.data.id', (string) $amil->id);
        $this->assertDatabaseHas('audit_logs', ['event' => 'zisco_container.updated', 'auditable_id' => $container->id]);
        $this->recordApiExample('v1', 'Zisco Containers', 'Update Zisco Container', 'PATCH', '/api/v1/zisco-containers/{id}', $response, $payload);

        foreach (['donatur_id' => $units['donatur']->id, 'organization_unit_id' => $units['province']->id, 'status' => 'withdrawn', 'type' => 'kotak_amal'] as $field => $value) {
            $this->actingAs($user, 'sanctum')
                ->patchJson("/api/v1/zisco-containers/{$container->id}", $this->payload([$field => $value], $container->id), $this->headers())
                ->assertStatus(422);
        }

        $outsider = $this->amilAssignedTo($units['otherOutlet']);
        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/zisco-containers/{$container->id}", $this->payload(['preferred_amil_id' => $outsider->id], $container->id), $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/preferred_amil_id');
    }

    public function test_withdraw_requires_note_and_cannot_return_to_active(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $container = ZiscoContainer::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/zisco-containers/{$container->id}/withdraw", $this->payload([], $container->id), $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/status_note');

        $payload = $this->payload(['status_note' => 'Donatur pindah rumah'], $container->id);
        $response = $this->actingAs($user, 'sanctum')->postJson("/api/v1/zisco-containers/{$container->id}/withdraw", $payload, $this->headers());
        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.status', 'withdrawn')
            ->assertJsonPath('data.attributes.status_note', 'Donatur pindah rumah');
        $this->assertNotNull($response->json('data.attributes.status_changed_at'));
        $this->recordApiExample('v1', 'Zisco Containers', 'Withdraw Zisco Container', 'POST', '/api/v1/zisco-containers/{id}/withdraw', $response, $payload);

        $audit = AuditLog::query()->where('event', 'zisco_container.status_changed')->firstOrFail();
        $this->assertSame('Donatur pindah rumah', $audit->reason);
        $this->assertSame($container->organization_unit_id, $audit->organization_unit_id);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/zisco-containers/{$container->id}/mark-lost", $payload, $this->headers())
            ->assertStatus(409);
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/zisco-containers/{$container->id}/withdraw", $payload, $this->headers())
            ->assertStatus(409);
        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/zisco-containers/{$container->id}", $this->payload(['pickup_interval_days' => 10], $container->id), $this->headers())
            ->assertStatus(409);

        $this->assertSame(ZiscoContainer::STATUS_WITHDRAWN, $container->fresh()->status);
    }

    public function test_mark_lost(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $container = ZiscoContainer::factory()->kotakAmal()->create();
        $payload = $this->payload(['status_note' => 'Kotak rusak terkena banjir'], $container->id);

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/v1/zisco-containers/{$container->id}/mark-lost", $payload, $this->headers());

        $response->assertStatus(200)->assertJsonPath('data.attributes.status', 'lost_damaged');
        $this->recordApiExample('v1', 'Zisco Containers', 'Mark Zisco Container Lost or Damaged', 'POST', '/api/v1/zisco-containers/{id}/mark-lost', $response, $payload);
    }

    public function test_status_change_requires_manage_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = $this->userWithPermissions(['zisco-container.view', 'zisco-container.update']);
        $container = ZiscoContainer::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/zisco-containers/{$container->id}/withdraw", $this->payload(['status_note' => 'x'], $container->id), $this->headers())
            ->assertStatus(403);
    }

    public function test_update_outside_scope_is_forbidden(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $other = ZiscoContainer::factory()->create(['organization_unit_id' => $units['otherOutlet']->id]);

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/zisco-containers/{$other->id}", $this->payload(['pickup_interval_days' => 10], $other->id), $this->headers())
            ->assertStatus(403);
    }

    public function test_super_admin_role_gets_zisco_container_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        foreach (['zisco-container.view', 'zisco-container.create', 'zisco-container.update', 'zisco-container.manage'] as $permission) {
            $this->assertTrue($user->hasPermissionTo($permission, 'web'), $permission);
        }
    }
}
