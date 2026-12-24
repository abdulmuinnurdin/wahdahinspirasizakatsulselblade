<?php

namespace Tests\Feature\Api\V1\Program;

use App\Models\AnnualGoal\AnnualGoal;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Program\Program;
use App\Models\ProgramCluster\ProgramCluster;
use App\Models\ProgramField\ProgramField;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** docs/prd/feature/16-program-management.md §3.7 — skema baru, menggantikan modul 'programs' lama. */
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
            'donatur_category_id' => DonaturCategory::factory()->create()->id,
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

    private function postProgram(array $attributes)
    {
        return $this->postJson('/api/v1/programs', [
            'data' => ['type' => 'programs', 'attributes' => $attributes],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);
    }

    private function patchProgram(Program $program, array $attributes)
    {
        return $this->patchJson("/api/v1/programs/{$program->id}", [
            'data' => ['type' => 'programs', 'id' => (string) $program->id, 'attributes' => $attributes],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);
    }

    /** AC-PRG-18: Program disimpan dengan satu Kategori Donatur aktif. */
    public function test_program_is_created_with_donatur_category(): void
    {
        $this->actingAs($this->userWithPermissions(self::PERMISSIONS), 'sanctum');
        $payload = $this->basePayload();

        $this->postProgram($payload)
            ->assertStatus(201)
            ->assertJsonPath('data.relationships.donatur-category.data.type', 'donatur-categories')
            ->assertJsonPath('data.relationships.donatur-category.data.id', (string) $payload['donatur_category_id']);

        $this->assertDatabaseHas('programs', ['donatur_category_id' => $payload['donatur_category_id']]);
    }

    public function test_program_without_or_with_inactive_donatur_category_is_rejected(): void
    {
        $this->actingAs($this->userWithPermissions(self::PERMISSIONS), 'sanctum');

        $withoutCategory = $this->basePayload();
        unset($withoutCategory['donatur_category_id']);

        $inactive = DonaturCategory::factory()->create(['is_active' => false]);

        foreach ([$withoutCategory, ['donatur_category_id' => $inactive->id] + $this->basePayload()] as $payload) {
            $this->postProgram($payload)
                ->assertStatus(422)
                ->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_category_id');
        }
    }

    /** Kategori yang sudah dinonaktifkan boleh dipertahankan, tapi tidak boleh dipilih sebagai kategori baru. */
    public function test_update_keeps_inactive_category_but_rejects_new_inactive_one(): void
    {
        $this->actingAs($this->userWithPermissions(self::PERMISSIONS), 'sanctum');
        $current = DonaturCategory::factory()->create();
        $otherInactive = DonaturCategory::factory()->create(['is_active' => false]);
        $program = Program::factory()->create(['donatur_category_id' => $current->id]);

        $current->update(['is_active' => false]);

        $this->patchProgram($program, ['donatur_category_id' => $current->id, 'name' => 'Nama Baru'])
            ->assertStatus(200);

        $this->patchProgram($program, ['donatur_category_id' => $otherInactive->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_category_id');
    }

    /** AC-PRG-19: Program lama tanpa kategori tetap bisa dibaca dan diedit sebagian. */
    public function test_legacy_program_without_category_can_be_shown_and_partially_updated(): void
    {
        $this->actingAs($this->userWithPermissions(self::PERMISSIONS), 'sanctum');
        $program = Program::factory()->create(['donatur_category_id' => null]);

        $this->getJson("/api/v1/programs/{$program->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('data.relationships.donatur-category.data', null);

        $this->patchProgram($program, ['name' => 'Program Lama'])->assertStatus(200);

        $this->patchProgram($program, ['donatur_category_id' => null])->assertStatus(422);
    }
}
