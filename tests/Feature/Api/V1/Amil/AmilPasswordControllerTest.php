<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Models\Amil\Amil;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AmilPasswordControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['amil.view', 'amil.manage'];

    public function test_admin_can_reset_password_of_related_user(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/amils/{$amil->id}/password", [
                'password' => 'new-secret-password',
                'password_confirmation' => 'new-secret-password',
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200);

        $amil->user->refresh();
        $this->assertTrue(Hash::check('new-secret-password', $amil->user->password));
    }

    public function test_reset_password_requires_confirmation_to_match(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/amils/{$amil->id}/password", [
                'password' => 'new-secret-password',
                'password_confirmation' => 'different-password',
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    public function test_reset_password_requires_amil_manage_permission(): void
    {
        $user = $this->userWithPermissions(['amil.view']);
        Permission::firstOrCreate(['name' => 'amil.manage', 'guard_name' => 'web']);
        $amil = Amil::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/amils/{$amil->id}/password", [
                'password' => 'new-secret-password',
                'password_confirmation' => 'new-secret-password',
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }
}
