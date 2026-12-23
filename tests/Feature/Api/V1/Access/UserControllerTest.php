<?php

namespace Tests\Feature\Api\V1\Access;

use App\Models\Amil\Amil;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Models\ProgramDisbursementApproval\ProgramDisbursementApproval;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'user.view', 'user.create', 'user.update', 'user.manage',
    ];

    public function test_guest_cannot_list_users(): void
    {
        $this->getJson('/api/v1/users', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_user(): void
    {
        Permission::firstOrCreate(['name' => 'user.create', 'guard_name' => 'web']);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/users', [
                'data' => ['type' => 'users', 'attributes' => [
                    'name' => 'Budi', 'email' => 'budi@example.test', 'password' => 'password123',
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_create_user(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'data' => ['type' => 'users', 'attributes' => [
                    'name' => 'Budi Santoso', 'email' => 'budi@example.test', 'password' => 'password123',
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'users')
            ->assertJsonPath('data.attributes.name', 'Budi Santoso')
            ->assertJsonPath('data.attributes.email', 'budi@example.test');

        $this->assertDatabaseHas('users', ['email' => 'budi@example.test']);
        $this->assertNotSame('password123', User::where('email', 'budi@example.test')->value('password'));
    }

    public function test_duplicate_email_is_rejected_with_pointer(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        User::factory()->create(['email' => 'dup@example.test']);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'data' => ['type' => 'users', 'attributes' => [
                    'name' => 'Budi', 'email' => 'dup@example.test', 'password' => 'password123',
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/email');
    }

    public function test_authenticated_user_can_list_users(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/users', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, $response->json('meta.total'));
    }

    public function test_authenticated_user_can_show_user(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create(['email' => 'target@example.test']);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/users/{$target->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.email', 'target@example.test');
    }

    public function test_authenticated_user_can_update_user_without_changing_password(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create(['email' => 'target@example.test']);
        $originalPassword = $target->password;

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/users/{$target->id}", [
                'data' => ['type' => 'users', 'attributes' => ['name' => 'Updated Name']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Updated Name');

        $this->assertSame($originalPassword, $target->fresh()->password);
    }

    public function test_authenticated_user_can_delete_other_user(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create();

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/users/{$target->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(204)->assertNoContent();
        // §25 D-03: soft delete, baris tetap ada.
        $this->assertSoftDeleted($target);
    }

    public function test_deleted_user_is_not_listed_and_returns_404(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $target = User::factory()->create(['name' => 'Zainal Terhapus']);
        $target->delete();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/users', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonMissing(['name' => 'Zainal Terhapus']);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/users/{$target->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(404);
    }

    public function test_user_linked_to_amil_cannot_be_deleted(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/users/{$amil->user_id}", [], ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(409)
            ->assertJsonPath('errors.0.detail', __('errors.user.linked_to_amil'));

        $this->assertNotSoftDeleted($amil->user);
    }

    /** §25 D-10: pengaju, pencair, dan penyetuju SPP tetap boleh dihapus (hanya Amil yang 409). */
    public function test_user_recorded_in_program_disbursement_can_be_deleted(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $submitter = User::factory()->create();
        $disburser = User::factory()->create();
        $approver = User::factory()->create();
        $disbursement = ProgramDisbursement::factory()->create([
            'submitted_by' => $submitter->id,
            'disbursed_by' => $disburser->id,
            'status' => ProgramDisbursement::STATUS_DISBURSED,
            'disbursed_at' => now(),
        ]);
        ProgramDisbursementApproval::factory()->create([
            'disbursement_id' => $disbursement->id,
            'approver_user_id' => $approver->id,
        ]);

        foreach ([$submitter, $disburser, $approver] as $user) {
            $this->actingAs($admin, 'sanctum')
                ->deleteJson("/api/v1/users/{$user->id}", [], ['Accept' => self::MEDIA_TYPE])
                ->assertStatus(204);

            $this->assertSoftDeleted($user);
        }
    }

    public function test_user_cannot_delete_own_account(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/users/{$admin->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(409);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    /** §25 D-03 / ADR 0001: email Akun Terhapus tidak bisa dipakai lagi, pesan generik. */
    public function test_create_user_rejects_email_of_soft_deleted_user(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        User::factory()->create(['email' => 'lama@example.test'])->delete();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'data' => ['type' => 'users', 'attributes' => [
                    'name' => 'Pengganti', 'email' => 'lama@example.test', 'password' => 'password123',
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/email')
            ->assertJsonPath('errors.0.detail', 'Email sudah digunakan.');
        $this->assertSame(1, User::withTrashed()->where('email', 'lama@example.test')->count());
    }

    public function test_update_user_rejects_email_of_soft_deleted_user_in_english(): void
    {
        $admin = $this->userWithPermissions(self::PERMISSIONS);
        $admin->update(['language' => 'en']);
        $target = User::factory()->create();
        User::factory()->create(['email' => 'lama@example.test'])->delete();

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/users/{$target->id}", [
                'data' => ['type' => 'users', 'id' => (string) $target->id, 'attributes' => ['email' => 'lama@example.test']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.detail', 'The email has already been taken.');
    }
}
