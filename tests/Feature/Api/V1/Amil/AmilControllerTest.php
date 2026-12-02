<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Http\Services\MembershipService;
use App\Models\Amil\Amil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AmilControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['amil.view', 'amil.create', 'amil.update', 'amil.manage'];

    public function test_guest_cannot_list_amils(): void
    {
        $this->getJson('/api/v1/amils', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_amil(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $targetUser = User::factory()->create();

        $payload = [
            'data' => [
                'type' => 'amils',
                'attributes' => [
                    'user_id' => $targetUser->id,
                    'code' => 'AMIL-0001',
                    'full_name' => 'Budi Santoso',
                ],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Location')
            ->assertJsonPath('data.attributes.code', 'AMIL-0001')
            ->assertJsonPath('data.attributes.full_name', 'Budi Santoso');

        $this->assertDatabaseHas('amils', ['user_id' => $targetUser->id, 'code' => 'AMIL-0001']);

        $this->recordApiExample('v1', 'Amils', 'Create Amil', 'POST', '/api/v1/amils', $response, $payload);
    }

    /** AC-AMIL-03/BR-AMIL-04: amil+membership satu transaction — gagal membership = amil ikut rollback, bukan tersimpan separuh. */
    public function test_amil_creation_rolls_back_when_membership_creation_fails(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $targetUser = User::factory()->create();

        $this->mock(MembershipService::class, function ($mock) {
            $mock->shouldReceive('create')->once()->andThrow(new \RuntimeException('simulated membership failure'));
        });

        $payload = [
            'data' => [
                'type' => 'amils',
                'attributes' => [
                    'user_id' => $targetUser->id,
                    'code' => 'AMIL-ROLLBACK',
                    'full_name' => 'Gagal Atomic',
                    'create_membership' => true,
                ],
            ],
        ];

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(500);

        $this->assertDatabaseMissing('amils', ['code' => 'AMIL-ROLLBACK']);
    }

    /** BR-AMIL-01/03: satu user maksimal satu amils. */
    public function test_user_cannot_have_two_amil_profiles(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $targetUser = User::factory()->create();
        Amil::factory()->create(['user_id' => $targetUser->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', [
                'data' => [
                    'type' => 'amils',
                    'attributes' => ['user_id' => $targetUser->id, 'code' => 'AMIL-0002', 'full_name' => 'Budi Lain'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/user_id');
    }

    public function test_authenticated_user_can_list_amils(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Amil::factory()->create(['full_name' => 'Budi Santoso']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/amils', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Amils', 'List Amils', 'GET', '/api/v1/amils', $response);
    }

    public function test_authenticated_user_can_show_amil_with_nested_relations(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $amil->id)
            ->assertJsonPath('data.attributes.addresses', [])
            ->assertJsonPath('data.attributes.family_members', []);

        $this->recordApiExample('v1', 'Amils', 'Show Amil', 'GET', '/api/v1/amils/{id}', $response);
    }

    public function test_authenticated_user_can_update_amil(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create(['full_name' => 'Budi Santoso']);

        $payload = [
            'data' => ['type' => 'amils', 'attributes' => ['full_name' => 'Budi Santoso Updated']],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/amils/{$amil->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.full_name', 'Budi Santoso Updated');

        $this->recordApiExample('v1', 'Amils', 'Update Amil', 'PATCH', '/api/v1/amils/{id}', $response, $payload);
    }

    public function test_no_destroy_route_is_registered_for_amils(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/amils/{$amil->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(405);
    }

    public function test_user_without_permission_cannot_create_amil(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $targetUser = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/amils', [
                'data' => ['type' => 'amils', 'attributes' => ['user_id' => $targetUser->id, 'code' => 'AMIL-0001', 'full_name' => 'Budi']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }
}
