<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\Occupation\Occupation;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class OccupationControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'occupation.view', 'occupation.create', 'occupation.update', 'occupation.manage',
    ];

    public function test_guest_cannot_list_occupations(): void
    {
        $this->getJson('/api/v1/occupations', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_occupation_with_entrepreneur_flag(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/occupations', [
                'data' => ['type' => 'occupations', 'attributes' => ['name' => 'Pengusaha', 'is_entrepreneur' => true]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.name', 'Pengusaha')
            ->assertJsonPath('data.attributes.is_entrepreneur', true);

        $this->assertDatabaseHas('occupations', ['name' => 'Pengusaha', 'is_entrepreneur' => true]);
    }

    /** FR-DNT-10: endpoint ini dipakai inline-add dari form Donatur, bukan hanya halaman Master Data. */
    public function test_search_filter_supports_occupation_autocomplete(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Occupation::factory()->create(['name' => 'Pegawai Negeri']);
        Occupation::factory()->create(['name' => 'Pegawai Swasta']);
        Occupation::factory()->create(['name' => 'Petani']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/occupations?filter[search]=Pegawai', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 2);
    }

    public function test_duplicate_name_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        Occupation::factory()->create(['name' => 'Petani']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/occupations', [
                'data' => ['type' => 'occupations', 'attributes' => ['name' => 'Petani']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/name');
    }

    public function test_user_without_permission_cannot_create_occupation(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/occupations', [
                'data' => ['type' => 'occupations', 'attributes' => ['name' => 'Petani']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }
}
