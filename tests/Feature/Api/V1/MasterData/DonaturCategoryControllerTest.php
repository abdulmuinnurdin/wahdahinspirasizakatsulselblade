<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\DonaturCategory\DonaturCategory;
use App\Models\User;
use Database\Seeders\DonaturCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class DonaturCategoryControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'donatur-category.view', 'donatur-category.create', 'donatur-category.update', 'donatur-category.manage',
    ];

    public function test_guest_cannot_list_donatur_categories(): void
    {
        $this->getJson('/api/v1/donatur-categories', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_donatur_category(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donatur-categories', [
                'data' => [
                    'type' => 'donatur-categories',
                    'attributes' => ['name' => 'Infaq Terikat'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_donatur_category(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = [
            'data' => [
                'type' => 'donatur-categories',
                'attributes' => ['name' => 'Infaq Terikat'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donatur-categories', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'donatur-categories')
            ->assertJsonPath('data.attributes.name', 'Infaq Terikat');

        $this->assertDatabaseHas('donatur_categories', ['name' => 'Infaq Terikat']);

        $this->recordApiExample('v1', 'Donatur Categories', 'Create Donatur Category', 'POST', '/api/v1/donatur-categories', $response, $payload);
    }

    public function test_duplicate_name_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        DonaturCategory::factory()->create(['name' => 'Infaq Terikat']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donatur-categories', [
                'data' => [
                    'type' => 'donatur-categories',
                    'attributes' => ['name' => 'Infaq Terikat'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/name');
    }

    public function test_authenticated_user_can_list_donatur_categories(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        DonaturCategory::factory()->create(['name' => 'Infaq Terikat']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donatur-categories', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Donatur Categories', 'List Donatur Categories', 'GET', '/api/v1/donatur-categories', $response);
    }

    public function test_authenticated_user_can_show_donatur_category(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $donaturCategory = DonaturCategory::factory()->create(['name' => 'Infaq Terikat']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/donatur-categories/{$donaturCategory->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $donaturCategory->id);

        $this->recordApiExample('v1', 'Donatur Categories', 'Show Donatur Category', 'GET', '/api/v1/donatur-categories/{id}', $response);
    }

    public function test_authenticated_user_can_update_donatur_category(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $donaturCategory = DonaturCategory::factory()->create(['name' => 'Infaq Terikat']);

        $payload = [
            'data' => [
                'type' => 'donatur-categories',
                'attributes' => ['name' => 'Wakaf'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/donatur-categories/{$donaturCategory->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Wakaf');

        $this->recordApiExample('v1', 'Donatur Categories', 'Update Donatur Category', 'PATCH', '/api/v1/donatur-categories/{id}', $response, $payload);
    }

    public function test_default_page_size_follows_config(): void
    {
        config(['masterdata.page_size.donatur_categories' => 5]);

        $user = $this->userWithPermissions(self::PERMISSIONS);
        DonaturCategory::factory()->count(7)->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donatur-categories', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 7);
    }

    public function test_search_filter_matches_name(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        DonaturCategory::factory()->create(['name' => 'Infaq Terikat']);
        DonaturCategory::factory()->create(['name' => 'Zakat']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donatur-categories?filter[search]=terikat', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.name', 'Infaq Terikat');
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $donaturCategory = DonaturCategory::factory()->create(['is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/donatur-categories/{$donaturCategory->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Donatur Categories', 'Deactivate Donatur Category', 'POST', '/api/v1/donatur-categories/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/donatur-categories/{$donaturCategory->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Donatur Categories', 'Activate Donatur Category', 'POST', '/api/v1/donatur-categories/{id}/activate', $activateResponse);
    }

    public function test_seeder_fills_fund_type_for_initial_categories(): void
    {
        $this->seed(DonaturCategorySeeder::class);
        $this->seed(DonaturCategorySeeder::class);

        $this->assertSame(
            ['Infaq Terikat' => 'infaq_restricted', 'Infaq Tidak Terikat' => 'infaq_unrestricted', 'Zakat' => 'zakat'],
            DonaturCategory::query()->orderBy('name')->pluck('fund_type', 'name')->all(),
        );
    }

    public function test_fund_type_category_cannot_be_deactivated(): void
    {
        $this->seed(DonaturCategorySeeder::class);
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $zakat = DonaturCategory::query()->where('fund_type', DonaturCategory::FUND_TYPE_ZAKAT)->firstOrFail();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/donatur-categories/{$zakat->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $response->assertStatus(409)
            ->assertJsonPath('errors.0.status', '409')
            ->assertJsonPath('errors.0.detail', __('errors.donatur.category_fund_type_cannot_deactivate'));
        $this->assertTrue($zakat->fresh()->is_active);

        $this->recordApiExample('v1', 'Donatur Categories', 'Deactivate Fund Type Donatur Category (409)', 'POST', '/api/v1/donatur-categories/{id}/deactivate', $response);
    }

    public function test_fund_type_category_cannot_be_deactivated_through_update(): void
    {
        $this->seed(DonaturCategorySeeder::class);
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $zakat = DonaturCategory::query()->where('fund_type', DonaturCategory::FUND_TYPE_ZAKAT)->firstOrFail();

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/donatur-categories/{$zakat->id}", [
                'data' => [
                    'type' => 'donatur-categories',
                    'id' => (string) $zakat->id,
                    'attributes' => ['name' => 'Zakat', 'is_active' => false],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(409);
        $this->assertTrue($zakat->fresh()->is_active);
    }

    public function test_fund_type_category_can_still_be_renamed(): void
    {
        $this->seed(DonaturCategorySeeder::class);
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $zakat = DonaturCategory::query()->where('fund_type', DonaturCategory::FUND_TYPE_ZAKAT)->firstOrFail();

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/donatur-categories/{$zakat->id}", [
                'data' => [
                    'type' => 'donatur-categories',
                    'id' => (string) $zakat->id,
                    'attributes' => ['name' => 'Zakat Maal', 'is_active' => true],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('data.attributes.fund_type', 'zakat');

        $this->assertDatabaseHas('donatur_categories', ['id' => $zakat->id, 'name' => 'Zakat Maal', 'fund_type' => 'zakat']);
    }

    public function test_fund_type_cannot_be_set_from_api(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donatur-categories', [
                'data' => [
                    'type' => 'donatur-categories',
                    'attributes' => ['name' => 'Wakaf', 'fund_type' => 'zakat'],
                ],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)->assertJsonPath('data.attributes.fund_type', null);
        $this->assertDatabaseHas('donatur_categories', ['name' => 'Wakaf', 'fund_type' => null]);
    }

    public function test_seeder_creates_initial_categories_idempotently(): void
    {
        $this->seed(DonaturCategorySeeder::class);
        $this->seed(DonaturCategorySeeder::class);

        $this->assertSame(
            ['Infaq Terikat', 'Infaq Tidak Terikat', 'Zakat'],
            DonaturCategory::query()->where('is_active', true)->orderBy('name')->pluck('name')->all(),
        );
    }

    public function test_user_without_manage_permission_cannot_deactivate(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = $this->userWithPermissions(['donatur-category.view', 'donatur-category.update']);
        $donaturCategory = DonaturCategory::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/donatur-categories/{$donaturCategory->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ])
            ->assertStatus(403);

        $this->assertTrue($donaturCategory->fresh()->is_active);
    }
}
