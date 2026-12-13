<?php

namespace Tests\Feature\Api\V1\Administration;

use App\Http\Services\AuditService;
use App\Models\Amil\Amil;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AuditLogControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    public function test_guest_cannot_list_audit_logs(): void
    {
        $this->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_list_audit_logs(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_authenticated_user_can_list_audit_logs(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        $amil = Amil::factory()->create();
        app(AuditService::class)->log('amil.created', $amil, null, ['full_name' => $amil->full_name]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.event', 'amil.created');
    }

    public function test_can_filter_by_event(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);
        $amilA = Amil::factory()->create();
        $amilB = Amil::factory()->create();
        app(AuditService::class)->log('amil.created', $amilA, null, []);
        app(AuditService::class)->log('amil.updated', $amilB, [], []);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs?filter[event]=amil.created', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_no_store_route_is_registered(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/audit-logs', [], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(405);
    }
}
