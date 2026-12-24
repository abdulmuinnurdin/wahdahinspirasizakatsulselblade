<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\Position\Position;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class PositionControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'position.view', 'position.create', 'position.update', 'position.manage',
    ];

    public function test_guest_cannot_list_positions(): void
    {
        $this->getJson('/api/v1/positions', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_position(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = [
            'data' => [
                'type' => 'positions',
                'attributes' => ['code' => 'KETUA', 'name' => 'Ketua'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/positions', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'positions')
            ->assertJsonPath('data.attributes.code', 'KETUA');

        $this->assertDatabaseHas('positions', ['code' => 'KETUA', 'name' => 'Ketua']);

        $this->recordApiExample('v1', 'Positions', 'Create Position', 'POST', '/api/v1/positions', $response, $payload);
    }

    public function test_duplicate_code_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Position::factory()->create(['code' => 'KETUA']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/positions', [
                'data' => [
                    'type' => 'positions',
                    'attributes' => ['code' => 'KETUA', 'name' => 'Ketua Lain'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/code');
    }

    public function test_authenticated_user_can_list_positions(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Position::factory()->create(['code' => 'KETUA', 'name' => 'Ketua']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/positions', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Positions', 'List Positions', 'GET', '/api/v1/positions', $response);
    }

    public function test_authenticated_user_can_show_position(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $position = Position::factory()->create(['code' => 'KETUA', 'name' => 'Ketua']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/positions/{$position->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $position->id);

        $this->recordApiExample('v1', 'Positions', 'Show Position', 'GET', '/api/v1/positions/{id}', $response);
    }

    public function test_authenticated_user_can_update_position(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $position = Position::factory()->create(['code' => 'KETUA', 'name' => 'Ketua']);

        $payload = [
            'data' => [
                'type' => 'positions',
                'attributes' => ['name' => 'Ketua Umum'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/positions/{$position->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Ketua Umum');

        $this->recordApiExample('v1', 'Positions', 'Update Position', 'PATCH', '/api/v1/positions/{id}', $response, $payload);
    }

    public function test_default_page_size_follows_config(): void
    {
        config(['masterdata.page_size.positions' => 5]);

        $user = $this->userWithPermissions(self::PERMISSIONS);
        Position::factory()->count(7)->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/positions', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 7);
    }

    public function test_search_filter_matches_name_or_code(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Position::factory()->create(['code' => 'KETUA', 'name' => 'Ketua']);
        Position::factory()->create(['code' => 'BENDAHARA', 'name' => 'Bendahara']);
        Position::factory()->create(['code' => 'SEKRETARIS', 'name' => 'Sekretaris']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/positions?filter[search]=ketua', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.code', 'KETUA');

        $responseByCode = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/positions?filter[search]=BENDAHARA', ['Accept' => self::MEDIA_TYPE]);

        $responseByCode->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.code', 'BENDAHARA');
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $position = Position::factory()->create(['is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/positions/{$position->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Positions', 'Deactivate Position', 'POST', '/api/v1/positions/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/positions/{$position->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Positions', 'Activate Position', 'POST', '/api/v1/positions/{id}/activate', $activateResponse);
    }

    /** BR-POS-03: tidak ada endpoint hard delete untuk position (konsisten dengan master geografi lain). */
    public function test_no_destroy_route_is_registered_for_positions(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $position = Position::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/positions/{$position->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(405);

        $this->assertDatabaseHas('positions', ['id' => $position->id]);
    }

    /** BR-POS-04: position baru tanpa eligible_unit_types sama sekali = eligible di semua unit_type. */
    public function test_position_without_eligibility_rows_is_eligible_for_all_unit_types(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/positions', [
                'data' => [
                    'type' => 'positions',
                    'attributes' => ['code' => 'AMIL', 'name' => 'Amil'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.eligible_unit_types', []);

        $position = Position::query()->where('code', 'AMIL')->first();
        $this->assertTrue($position->isEligibleForUnitType('province'));
        $this->assertTrue($position->isEligibleForUnitType('outlet'));
    }

    /** BR-POS-04/AC-POS-05: create position dengan eligible_unit_types membatasi level yang boleh dipakai. */
    public function test_position_can_be_created_with_eligible_unit_types(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = [
            'data' => [
                'type' => 'positions',
                'attributes' => [
                    'code' => 'KOORDINATOR',
                    'name' => 'Koordinator',
                    'eligible_unit_types' => ['province', 'city'],
                ],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/positions', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.eligible_unit_types', ['city', 'province']);

        $position = Position::query()->where('code', 'KOORDINATOR')->first();
        $this->assertTrue($position->isEligibleForUnitType('province'));
        $this->assertTrue($position->isEligibleForUnitType('city'));
        $this->assertFalse($position->isEligibleForUnitType('country'));
        $this->assertFalse($position->isEligibleForUnitType('outlet'));

        $this->recordApiExample('v1', 'Positions', 'Create Position with Eligible Unit Types', 'POST', '/api/v1/positions', $response, $payload);
    }

    /** Update eligible_unit_types mengganti seluruh baris lama (sync), bukan menambah. */
    public function test_updating_eligible_unit_types_replaces_previous_rows(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $position = Position::factory()->create();
        $position->eligibleUnitTypes()->create(['unit_type' => 'country']);

        $payload = [
            'data' => [
                'type' => 'positions',
                'attributes' => ['eligible_unit_types' => ['outlet']],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/positions/{$position->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.eligible_unit_types', ['outlet']);

        $this->assertDatabaseMissing('position_eligible_unit_types', ['position_id' => $position->id, 'unit_type' => 'country']);
        $this->assertDatabaseHas('position_eligible_unit_types', ['position_id' => $position->id, 'unit_type' => 'outlet']);
    }

    /** Update dengan eligible_unit_types kosong = kembali eligible di semua unit_type. */
    public function test_updating_with_empty_eligible_unit_types_clears_restriction(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $position = Position::factory()->create();
        $position->eligibleUnitTypes()->create(['unit_type' => 'country']);

        $payload = [
            'data' => [
                'type' => 'positions',
                'attributes' => ['eligible_unit_types' => []],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/positions/{$position->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.eligible_unit_types', []);

        $this->assertDatabaseCount('position_eligible_unit_types', 0);
    }

    public function test_user_without_permission_cannot_create_position(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/positions', [
                'data' => [
                    'type' => 'positions',
                    'attributes' => ['code' => 'KETUA', 'name' => 'Ketua'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_invalid_unit_type_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/positions', [
                'data' => [
                    'type' => 'positions',
                    'attributes' => [
                        'code' => 'INVALID',
                        'name' => 'Invalid',
                        'eligible_unit_types' => ['planet'],
                    ],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/eligible_unit_types/0');
    }

    /** PRD 18 (docs/prd/feature/18-master-data-code-auto-generate.md) BR-CODE-04: flat, sequential polos. */
    public function test_next_code_endpoint_returns_sequential_code_without_prefix(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Position::factory()->create(['code' => '0001']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/positions/next-code', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.code', '0002');
    }
}
