<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\BusinessField\BusinessField;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class BusinessFieldControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'business-field.view', 'business-field.create', 'business-field.update', 'business-field.manage',
    ];

    public function test_guest_cannot_list_business_fields(): void
    {
        $this->getJson('/api/v1/business-fields', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_business_field(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/business-fields', [
                'data' => ['type' => 'business-fields', 'attributes' => ['name' => 'Kuliner']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.name', 'Kuliner');

        $this->assertDatabaseHas('business_fields', ['name' => 'Kuliner']);
    }

    public function test_duplicate_name_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        BusinessField::factory()->create(['name' => 'Retail']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/business-fields', [
                'data' => ['type' => 'business-fields', 'attributes' => ['name' => 'Retail']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/name');
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $businessField = BusinessField::factory()->create(['is_active' => true]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/business-fields/{$businessField->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);
    }

    public function test_user_without_permission_cannot_list_business_fields(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/business-fields', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }
}
