<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\DonaturType\DonaturType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class DonaturTypeControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'donatur-type.view', 'donatur-type.create', 'donatur-type.update', 'donatur-type.manage',
    ];

    public function test_guest_cannot_list_donatur_types(): void
    {
        $this->getJson('/api/v1/donatur-types', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_donatur_type(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donatur-types', [
                'data' => ['type' => 'donatur-types', 'attributes' => ['name' => 'Individu']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertJsonPath('data.attributes.name', 'Individu');

        $this->assertDatabaseHas('donatur_types', ['name' => 'Individu']);
    }

    public function test_duplicate_name_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        DonaturType::factory()->create(['name' => 'Institusi']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donatur-types', [
                'data' => ['type' => 'donatur-types', 'attributes' => ['name' => 'Institusi']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/name');
    }

    public function test_authenticated_user_can_list_donatur_types(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        DonaturType::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donatur-types', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $donaturType = DonaturType::factory()->create(['is_active' => true]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/donatur-types/{$donaturType->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/donatur-types/{$donaturType->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);
    }

    /** Tanpa delete, konsisten dengan master data lain. */
    public function test_no_destroy_route_is_registered_for_donatur_types(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $donaturType = DonaturType::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/donatur-types/{$donaturType->id}", [], ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(405);

        $this->assertDatabaseHas('donatur_types', ['id' => $donaturType->id]);
    }

    public function test_user_without_permission_cannot_create_donatur_type(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donatur-types', [
                'data' => ['type' => 'donatur-types', 'attributes' => ['name' => 'Individu']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }
}
