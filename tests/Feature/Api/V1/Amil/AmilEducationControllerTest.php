<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Models\Amil\Amil;
use App\Models\AmilEducation\AmilEducation;
use App\Models\EducationLevel\EducationLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AmilEducationControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['amil.view', 'amil.create', 'amil.update', 'amil.manage'];

    public function test_authenticated_user_can_create_education(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $level = EducationLevel::factory()->create(['name' => 'S1']);

        $payload = [
            'data' => [
                'type' => 'amil-educations',
                'attributes' => ['education_level_id' => $level->id, 'institution_name' => 'Universitas Hasanuddin', 'graduation_year' => 2015],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/educations", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.education_level_name', 'S1')
            ->assertJsonPath('data.attributes.institution_name', 'Universitas Hasanuddin');

        $this->recordApiExample('v1', 'Amils', 'Create Amil Education', 'POST', '/api/v1/amils/{id}/educations', $response, $payload);
    }

    public function test_invalid_education_level_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/educations", [
                'data' => ['type' => 'amil-educations', 'attributes' => ['education_level_id' => 999999, 'institution_name' => 'X']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/education_level_id');
    }

    public function test_inactive_education_level_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $level = EducationLevel::factory()->create(['is_active' => false]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/educations", [
                'data' => ['type' => 'amil-educations', 'attributes' => ['education_level_id' => $level->id, 'institution_name' => 'X']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/education_level_id');
    }

    /** FR-EDU-02/Test Scenario PRD 04/05: nonaktifkan master tidak hapus histori yang sudah memakainya. */
    public function test_deactivating_education_level_keeps_existing_amil_education_intact(): void
    {
        $user = $this->userWithPermissions(array_merge(self::PERMISSIONS, ['education-level.view', 'education-level.manage']));
        $amil = Amil::factory()->create();
        $level = EducationLevel::factory()->create(['name' => 'S1', 'is_active' => true]);
        $education = AmilEducation::factory()->create(['amil_id' => $amil->id, 'education_level_id' => $level->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/education-levels/{$level->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('amil_educations', ['id' => $education->id, 'education_level_id' => $level->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.educations.0.id', $education->id)
            ->assertJsonPath('data.attributes.educations.0.education_level_name', 'S1');
    }

    public function test_authenticated_user_can_delete_education(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $education = AmilEducation::factory()->create(['amil_id' => $amil->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/amils/{$amil->id}/educations/{$education->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(204);
        $this->assertDatabaseMissing('amil_educations', ['id' => $education->id]);
    }
}
