<?php

namespace Tests\Feature\Api\V1\Program;

use App\Models\AnnualGoal\AnnualGoal;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** docs/prd/feature/16-program-management.md §2.1 — Goals Tahunan, landing page pilih tahun. */
class AnnualGoalControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'annual-goal.view', 'annual-goal.create', 'annual-goal.update', 'annual-goal.manage',
    ];

    public function test_guest_cannot_list_annual_goals(): void
    {
        $this->getJson('/api/v1/annual-goals', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_annual_goal(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/annual-goals', [
                'data' => [
                    'type' => 'annual-goals',
                    'attributes' => ['year' => 2026, 'name' => 'Goals 2026'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_annual_goal(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = [
            'data' => [
                'type' => 'annual-goals',
                'attributes' => ['year' => 2026, 'name' => 'Goals 2026', 'target_amount' => 1000000000],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/annual-goals', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.year', 2026)
            ->assertJsonPath('data.attributes.status', 'draft');

        $this->assertDatabaseHas('annual_goals', ['year' => 2026, 'name' => 'Goals 2026']);

        $this->recordApiExample('v1', 'Annual Goals', 'Create Annual Goal', 'POST', '/api/v1/annual-goals', $response, $payload);
    }

    public function test_duplicate_year_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        AnnualGoal::factory()->create(['year' => 2026]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/annual-goals', [
                'data' => [
                    'type' => 'annual-goals',
                    'attributes' => ['year' => 2026, 'name' => 'Goals 2026 Duplikat'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    public function test_list_filtered_by_year_only_returns_matching_year(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        AnnualGoal::factory()->create(['year' => 2026]);
        AnnualGoal::factory()->create(['year' => 2027]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/annual-goals?filter[year]=2026', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.year', 2026);

        $this->recordApiExample('v1', 'Annual Goals', 'List Annual Goals by Year', 'GET', '/api/v1/annual-goals', $response);
    }

    public function test_authenticated_user_can_update_annual_goal_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $annualGoal = AnnualGoal::factory()->create(['year' => 2026, 'status' => AnnualGoal::STATUS_DRAFT]);

        $payload = [
            'data' => [
                'type' => 'annual-goals',
                'attributes' => ['status' => 'active'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/annual-goals/{$annualGoal->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.status', 'active');

        $this->recordApiExample('v1', 'Annual Goals', 'Update Annual Goal', 'PATCH', '/api/v1/annual-goals/{id}', $response, $payload);
    }
}
