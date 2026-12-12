<?php

namespace Tests\Feature\Api\V1\Program;

use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/**
 * AC-PRG-12 / BR-PRG-13: user scope Wilayah (Provinsi) A melihat Program & Campaign milik
 * unit Provinsi A beserta Gerai di bawahnya, dan tidak bisa membaca/mengubah/membuat apa
 * pun milik Provinsi B.
 */
class ProgramRegionalScopeTest extends TestCase
{
    use BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'program.view', 'program.create', 'program.update',
        'program-campaign.view', 'program-campaign.create', 'program-campaign.update',
    ];

    private array $provinceA;

    private array $provinceB;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provinceA = $this->createProvinceWithOutlets();
        $this->provinceB = $this->createProvinceWithOutlets();
        $this->user = $this->userWithProvinceScope($this->provinceA['unit'], self::PERMISSIONS);
    }

    private function headers(): array
    {
        return ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE];
    }

    private function outletUnit(Outlet $outlet): OrganizationUnit
    {
        return OrganizationUnit::query()->where('outlet_id', $outlet->id)->sole();
    }

    private function programIn(OrganizationUnit $unit): Program
    {
        return Program::factory()->create(['organization_unit_id' => $unit->id]);
    }

    public function test_program_list_shows_province_a_and_its_outlets_only(): void
    {
        $own = $this->programIn($this->provinceA['unit']);
        $ownOutlet = $this->programIn($this->outletUnit($this->provinceA['outlets'][1]));
        $this->programIn($this->provinceB['unit']);
        $this->programIn($this->outletUnit($this->provinceB['outlets'][0]));

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/programs', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('meta.total', 2);
        $this->assertEqualsCanonicalizing(
            [(string) $own->id, (string) $ownOutlet->id],
            collect($response->json('data'))->pluck('id')->all(),
        );
    }

    public function test_program_of_province_b_cannot_be_shown_or_updated(): void
    {
        $foreign = $this->programIn($this->provinceB['unit']);

        $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/programs/{$foreign->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);

        $this->actingAs($this->user, 'sanctum')
            ->patchJson("/api/v1/programs/{$foreign->id}", [
                'data' => ['type' => 'programs', 'attributes' => ['name' => 'Diambil alih']],
            ], $this->headers())
            ->assertStatus(403);
    }

    public function test_program_cannot_be_moved_to_province_b_unit(): void
    {
        $program = $this->programIn($this->provinceA['unit']);

        $this->actingAs($this->user, 'sanctum')
            ->patchJson("/api/v1/programs/{$program->id}", [
                'data' => ['type' => 'programs', 'attributes' => ['organization_unit_id' => $this->provinceB['unit']->id]],
            ], $this->headers())
            ->assertStatus(403);

        $this->assertSame($this->provinceA['unit']->id, $program->fresh()->organization_unit_id);
    }

    public function test_program_can_be_moved_within_province_a(): void
    {
        $program = $this->programIn($this->provinceA['unit']);
        $outletUnit = $this->outletUnit($this->provinceA['outlets'][0]);

        $this->actingAs($this->user, 'sanctum')
            ->patchJson("/api/v1/programs/{$program->id}", [
                'data' => ['type' => 'programs', 'attributes' => ['organization_unit_id' => $outletUnit->id]],
            ], $this->headers())
            ->assertStatus(200);

        $this->assertSame($outletUnit->id, $program->fresh()->organization_unit_id);
    }

    public function test_campaign_list_shows_only_campaigns_of_accessible_programs(): void
    {
        $own = ProgramCampaign::factory()->create([
            'program_id' => $this->programIn($this->outletUnit($this->provinceA['outlets'][0]))->id,
        ]);
        ProgramCampaign::factory()->create(['program_id' => $this->programIn($this->provinceB['unit'])->id]);

        $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/program-campaigns', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $own->id);
    }

    public function test_campaign_of_province_b_cannot_be_shown_or_updated(): void
    {
        $foreign = ProgramCampaign::factory()->create(['program_id' => $this->programIn($this->provinceB['unit'])->id]);

        $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/program-campaigns/{$foreign->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);

        $this->actingAs($this->user, 'sanctum')
            ->patchJson("/api/v1/program-campaigns/{$foreign->id}", [
                'data' => ['type' => 'program-campaigns', 'attributes' => ['name' => 'Diambil alih']],
            ], $this->headers())
            ->assertStatus(403);
    }

    public function test_campaign_can_be_created_under_province_a_program_but_not_province_b(): void
    {
        $own = $this->programIn($this->provinceA['unit']);
        $foreign = $this->programIn($this->provinceB['unit']);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/program-campaigns', [
                'data' => ['type' => 'program-campaigns', 'attributes' => ['program_id' => $own->id, 'name' => 'Kegiatan A']],
            ], $this->headers())
            ->assertStatus(201);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/program-campaigns', [
                'data' => ['type' => 'program-campaigns', 'attributes' => ['program_id' => $foreign->id, 'name' => 'Kegiatan B']],
            ], $this->headers())
            ->assertStatus(403);

        $this->assertDatabaseMissing('program_campaigns', ['name' => 'Kegiatan B']);
    }
}
