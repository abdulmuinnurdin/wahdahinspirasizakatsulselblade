<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\Program\Program;
use App\Models\ProgramField\ProgramField;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class ProgramControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'program.view', 'program.create', 'program.update', 'program.manage',
    ];

    public function test_guest_cannot_list_programs(): void
    {
        $this->getJson('/api/v1/programs', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_program(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $programField = ProgramField::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/programs', [
                'data' => [
                    'type' => 'programs',
                    'attributes' => ['program_field_id' => $programField->id, 'name' => 'Dai Quran'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_program(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programField = ProgramField::factory()->create();

        $payload = [
            'data' => [
                'type' => 'programs',
                'attributes' => ['program_field_id' => $programField->id, 'name' => 'Dai Quran'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/programs', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.relationships.program_field.data.id', (string) $programField->id);

        $this->assertDatabaseHas('programs', ['name' => 'Dai Quran', 'program_field_id' => $programField->id]);

        $this->recordApiExample('v1', 'Programs', 'Create Program', 'POST', '/api/v1/programs', $response, $payload);
    }

    public function test_authenticated_user_can_list_programs(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programField = ProgramField::factory()->create();
        Program::factory()->create(['program_field_id' => $programField->id, 'name' => 'Dai Quran']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/programs', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Programs', 'List Programs', 'GET', '/api/v1/programs', $response);
    }

    public function test_authenticated_user_can_show_program(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programField = ProgramField::factory()->create();
        $program = Program::factory()->create(['program_field_id' => $programField->id, 'name' => 'Dai Quran']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/programs/{$program->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $program->id);

        $this->recordApiExample('v1', 'Programs', 'Show Program', 'GET', '/api/v1/programs/{id}', $response);
    }

    public function test_authenticated_user_can_update_program(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programField = ProgramField::factory()->create();
        $program = Program::factory()->create(['program_field_id' => $programField->id, 'name' => 'Dai Quran']);

        $payload = [
            'data' => [
                'type' => 'programs',
                'attributes' => ['name' => 'Dai Quran Pedesaan'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/programs/{$program->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Dai Quran Pedesaan');

        $this->recordApiExample('v1', 'Programs', 'Update Program', 'PATCH', '/api/v1/programs/{id}', $response, $payload);
    }

    public function test_duplicate_name_within_same_program_field_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programField = ProgramField::factory()->create();
        Program::factory()->create(['program_field_id' => $programField->id, 'name' => 'Dai Quran']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/programs', [
                'data' => [
                    'type' => 'programs',
                    'attributes' => ['program_field_id' => $programField->id, 'name' => 'Dai Quran'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $program = Program::factory()->create(['is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/programs/{$program->id}/deactivate", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Programs', 'Deactivate Program', 'POST', '/api/v1/programs/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/programs/{$program->id}/activate", [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Programs', 'Activate Program', 'POST', '/api/v1/programs/{id}/activate', $activateResponse);
    }

    public function test_search_filter_matches_name(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programField = ProgramField::factory()->create();
        Program::factory()->create(['program_field_id' => $programField->id, 'name' => 'Dai Quran']);
        Program::factory()->create(['program_field_id' => $programField->id, 'name' => 'Tahfidz Center']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/programs?filter[search]=quran', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.name', 'Dai Quran');
    }
}
