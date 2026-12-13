<?php

namespace Tests\Feature\Api\V1\Program;

use App\Models\AnnualGoal\AnnualGoal;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Program\Program;
use App\Models\ProgramCluster\ProgramCluster;
use App\Models\ProgramField\ProgramField;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** .prd/feature/16-program-management.md §3.7 — skema baru, menggantikan modul 'programs' lama. */
class ProgramControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'program.view', 'program.create', 'program.update', 'program.manage',
    ];

    private function basePayload(): array
    {
        return [
            'annual_goal_id' => AnnualGoal::factory()->create()->id,
            'cluster_id' => ProgramCluster::factory()->create()->id,
            'field_id' => ProgramField::factory()->create()->id,
            'organization_unit_id' => OrganizationUnit::factory()->create()->id,
            'name' => 'Bantuan Banjir Maros',
            'target_amount' => 50000000,
        ];
    }

    public function test_guest_cannot_list_programs(): void
    {
        $this->getJson('/api/v1/programs', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_program(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/programs', [
                'data' => ['type' => 'programs', 'attributes' => $this->basePayload()],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_program(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = ['data' => ['type' => 'programs', 'attributes' => $this->basePayload()]];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/programs', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.name', 'Bantuan Banjir Maros')
            ->assertJsonPath('data.attributes.status', 'draft');

        $this->assertDatabaseHas('programs', ['name' => 'Bantuan Banjir Maros']);
        $this->assertNotNull(Program::query()->first()->program_code);

        $this->recordApiExample('v1', 'Programs', 'Create Program', 'POST', '/api/v1/programs', $response, $payload);
    }

    public function test_authenticated_user_can_list_programs(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Program::factory()->create([
            'organization_unit_id' => OrganizationUnit::factory()->create()->id,
            'name' => 'Bantuan Banjir Maros',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/programs', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Programs', 'List Programs', 'GET', '/api/v1/programs', $response);
    }

    public function test_authenticated_user_can_update_program(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $program = Program::factory()->create([
            'organization_unit_id' => OrganizationUnit::factory()->create()->id,
            'name' => 'Bantuan Banjir Maros',
        ]);

        $payload = ['data' => ['type' => 'programs', 'attributes' => ['name' => 'Bantuan Banjir Maros Tahap 2']]];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/programs/{$program->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Bantuan Banjir Maros Tahap 2');

        $this->recordApiExample('v1', 'Programs', 'Update Program', 'PATCH', '/api/v1/programs/{id}', $response, $payload);
    }

    public function test_program_code_is_unique_and_auto_generated(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $first = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/programs', ['data' => ['type' => 'programs', 'attributes' => $this->basePayload()]], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $second = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/programs', ['data' => ['type' => 'programs', 'attributes' => $this->basePayload()]], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $this->assertNotSame(
            $first->json('data.attributes.program_code'),
            $second->json('data.attributes.program_code'),
        );
    }
}
