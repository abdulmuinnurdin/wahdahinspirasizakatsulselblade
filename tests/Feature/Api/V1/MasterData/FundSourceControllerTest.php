<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\FundSource\FundSource;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class FundSourceControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'fund-source.view', 'fund-source.create', 'fund-source.update', 'fund-source.manage',
    ];

    public function test_guest_cannot_list_fund_sources(): void
    {
        $this->getJson('/api/v1/fund-sources', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_fund_source(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/fund-sources', [
                'data' => [
                    'type' => 'fund-sources',
                    'attributes' => ['name' => 'Pendistribusian'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_fund_source(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = [
            'data' => [
                'type' => 'fund-sources',
                'attributes' => ['name' => 'Pendistribusian'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/fund-sources', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'fund-sources')
            ->assertJsonPath('data.attributes.name', 'Pendistribusian');

        $this->assertDatabaseHas('fund_sources', ['name' => 'Pendistribusian']);

        $this->recordApiExample('v1', 'Fund Sources', 'Create Fund Source', 'POST', '/api/v1/fund-sources', $response, $payload);
    }

    public function test_duplicate_name_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        FundSource::factory()->create(['name' => 'Pendistribusian']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/fund-sources', [
                'data' => [
                    'type' => 'fund-sources',
                    'attributes' => ['name' => 'Pendistribusian'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/name');
    }

    public function test_authenticated_user_can_list_fund_sources(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        FundSource::factory()->create(['name' => 'Pendistribusian']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/fund-sources', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Fund Sources', 'List Fund Sources', 'GET', '/api/v1/fund-sources', $response);
    }

    public function test_authenticated_user_can_show_fund_source(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $fundSource = FundSource::factory()->create(['name' => 'Pendistribusian']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/fund-sources/{$fundSource->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $fundSource->id);

        $this->recordApiExample('v1', 'Fund Sources', 'Show Fund Source', 'GET', '/api/v1/fund-sources/{id}', $response);
    }

    public function test_authenticated_user_can_update_fund_source(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $fundSource = FundSource::factory()->create(['name' => 'Pendistribusian']);

        $payload = [
            'data' => [
                'type' => 'fund-sources',
                'attributes' => ['name' => 'Pendayagunaan'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/fund-sources/{$fundSource->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Pendayagunaan');

        $this->recordApiExample('v1', 'Fund Sources', 'Update Fund Source', 'PATCH', '/api/v1/fund-sources/{id}', $response, $payload);
    }

    public function test_default_page_size_follows_config(): void
    {
        config(['masterdata.page_size.fund_sources' => 5]);

        $user = $this->userWithPermissions(self::PERMISSIONS);
        FundSource::factory()->count(7)->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/fund-sources', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 7);
    }

    public function test_search_filter_matches_name(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        FundSource::factory()->create(['name' => 'Pendistribusian']);
        FundSource::factory()->create(['name' => 'Pendayagunaan']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/fund-sources?filter[search]=distribusi', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.name', 'Pendistribusian');
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $fundSource = FundSource::factory()->create(['is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/fund-sources/{$fundSource->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Fund Sources', 'Deactivate Fund Source', 'POST', '/api/v1/fund-sources/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/fund-sources/{$fundSource->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Fund Sources', 'Activate Fund Source', 'POST', '/api/v1/fund-sources/{id}/activate', $activateResponse);
    }
}
