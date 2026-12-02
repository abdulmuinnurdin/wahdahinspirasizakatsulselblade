<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Models\Amil\Amil;
use App\Models\AmilTraining\AmilTraining;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AmilTrainingControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['amil.view', 'amil.create', 'amil.update', 'amil.manage'];

    public function test_authenticated_user_can_create_training(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $payload = [
            'data' => [
                'type' => 'amil-trainings',
                'attributes' => ['name' => 'Pelatihan Amil', 'organizer' => 'WIZ', 'start_date' => '2024-01-01'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/trainings", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.name', 'Pelatihan Amil');

        $this->recordApiExample('v1', 'Amils', 'Create Amil Training', 'POST', '/api/v1/amils/{id}/trainings', $response, $payload);
    }

    public function test_end_date_before_start_date_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/trainings", [
                'data' => ['type' => 'amil-trainings', 'attributes' => [
                    'name' => 'X', 'organizer' => 'Y', 'start_date' => '2024-01-10', 'end_date' => '2024-01-01',
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    public function test_authenticated_user_can_delete_training(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $training = AmilTraining::factory()->create(['amil_id' => $amil->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/amils/{$amil->id}/trainings/{$training->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(204);
    }
}
