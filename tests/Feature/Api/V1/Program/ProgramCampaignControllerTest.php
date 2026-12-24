<?php

namespace Tests\Feature\Api\V1\Program;

use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** docs/prd/feature/16-program-management.md §3.8, FR-PRG-04 — Campaign/Kegiatan di bawah Program. */
class ProgramCampaignControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'program-campaign.view', 'program-campaign.create', 'program-campaign.update',
    ];

    private function headers(): array
    {
        return ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE];
    }

    private function payload(array $attributes): array
    {
        return ['data' => ['type' => 'program-campaigns', 'attributes' => $attributes]];
    }

    public function test_guest_cannot_list_campaigns(): void
    {
        $this->getJson('/api/v1/program-campaigns', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_campaign(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $program = Program::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/program-campaigns', $this->payload([
                'program_id' => $program->id, 'name' => 'Distribusi Sembako',
            ]), $this->headers())
            ->assertStatus(403);
    }

    public function test_authenticated_user_can_create_campaign_with_default_status_and_audit(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $program = Program::factory()->create();

        $payload = $this->payload([
            'program_id' => $program->id,
            'name' => 'Distribusi Sembako Ramadhan',
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-30',
            'target_amount' => 25000000,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/program-campaigns', $payload, $this->headers());

        $response->assertStatus(201)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'program-campaigns')
            ->assertJsonPath('data.attributes.name', 'Distribusi Sembako Ramadhan')
            ->assertJsonPath('data.attributes.start_date', '2026-03-01')
            ->assertJsonPath('data.attributes.start_date_formatted', '1 Maret 2026')
            ->assertJsonPath('data.attributes.target_amount', '25000000.00')
            ->assertJsonPath('data.attributes.target_amount_formatted', 'Rp. 25.000.000,-')
            ->assertJsonPath('data.attributes.status', ProgramCampaign::STATUS_PLANNED)
            ->assertJsonPath('data.relationships.program.data.id', (string) $program->id);

        $campaign = ProgramCampaign::query()->sole();
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'program_campaign.created',
            'auditable_type' => ProgramCampaign::class,
            'auditable_id' => $campaign->id,
        ]);

        $this->recordApiExample('v1', 'Program Campaigns', 'Create Program Campaign', 'POST', '/api/v1/program-campaigns', $response, $payload);
    }

    public function test_create_without_program_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/program-campaigns', $this->payload(['name' => 'Tanpa Program']), $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/program_id');
    }

    public function test_end_date_before_start_date_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $program = Program::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/program-campaigns', $this->payload([
                'program_id' => $program->id,
                'name' => 'Salah Tanggal',
                'start_date' => '2026-03-10',
                'end_date' => '2026-03-01',
            ]), $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/end_date');
    }

    public function test_invalid_status_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $program = Program::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/program-campaigns', $this->payload([
                'program_id' => $program->id, 'name' => 'Status Aneh', 'status' => 'approved',
            ]), $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/status');
    }

    public function test_list_can_be_filtered_by_program_and_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $programA = Program::factory()->create();
        $programB = Program::factory()->create();
        ProgramCampaign::factory()->create(['program_id' => $programA->id, 'status' => ProgramCampaign::STATUS_ONGOING]);
        ProgramCampaign::factory()->create(['program_id' => $programA->id, 'status' => ProgramCampaign::STATUS_COMPLETED]);
        ProgramCampaign::factory()->create(['program_id' => $programB->id, 'status' => ProgramCampaign::STATUS_ONGOING]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/program-campaigns?filter[program_id]={$programA->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('meta.total', 2);

        $this->recordApiExample('v1', 'Program Campaigns', 'List Program Campaigns', 'GET', '/api/v1/program-campaigns?filter[program_id]={id}', $response);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/program-campaigns?filter[program_id]={$programA->id}&filter[status]=ongoing", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_search_filter_matches_name(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        ProgramCampaign::factory()->create(['name' => 'Distribusi Sembako']);
        ProgramCampaign::factory()->create(['name' => 'Beasiswa Santri']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/program-campaigns?filter[search]=sembako', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.name', 'Distribusi Sembako');
    }

    public function test_authenticated_user_can_show_campaign(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $campaign = ProgramCampaign::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/program-campaigns/{$campaign->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('data.id', (string) $campaign->id);

        $this->recordApiExample('v1', 'Program Campaigns', 'Show Program Campaign', 'GET', '/api/v1/program-campaigns/{id}', $response);
    }

    public function test_authenticated_user_can_update_campaign_and_change_is_audited(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $campaign = ProgramCampaign::factory()->create(['status' => ProgramCampaign::STATUS_PLANNED]);

        $payload = $this->payload(['name' => 'Nama Baru', 'status' => ProgramCampaign::STATUS_ONGOING]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/program-campaigns/{$campaign->id}", $payload, $this->headers());

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Nama Baru')
            ->assertJsonPath('data.attributes.status', ProgramCampaign::STATUS_ONGOING);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'program_campaign.updated',
            'auditable_id' => $campaign->id,
        ]);

        $this->recordApiExample('v1', 'Program Campaigns', 'Update Program Campaign', 'PATCH', '/api/v1/program-campaigns/{id}', $response, $payload);
    }

    public function test_partial_update_end_date_before_stored_start_date_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $campaign = ProgramCampaign::factory()->create(['start_date' => '2026-05-10', 'end_date' => '2026-05-20']);

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/program-campaigns/{$campaign->id}", $this->payload(['end_date' => '2026-05-01']), $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/end_date');
    }

    public function test_campaign_cannot_be_moved_to_another_program(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $campaign = ProgramCampaign::factory()->create();
        $otherProgram = Program::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/program-campaigns/{$campaign->id}", $this->payload(['program_id' => $otherProgram->id]), $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/program_id');

        $this->assertSame($campaign->program_id, $campaign->fresh()->program_id);
    }
}
