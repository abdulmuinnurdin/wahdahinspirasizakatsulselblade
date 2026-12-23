<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_update_profile(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'New Name',
                'email' => $user->email,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'New Name']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.profile.updated', 'subject_user_id' => $user->id]);
    }

    public function test_guest_cannot_access_profile_edit(): void
    {
        $this->get(route('profile.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_upload_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('avatar.jpg', 800, 800);

        $this->actingAs($user)
            ->post(route('profile.avatar.update'), ['avatar' => $file])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status');

        $user->refresh();

        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
    }

    public function test_avatar_upload_rejects_disallowed_mime(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $this->actingAs($user)
            ->post(route('profile.avatar.update'), ['avatar' => $file])
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->refresh()->avatar_path);
    }

    public function test_replacing_avatar_deletes_old_file(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('first.jpg', 800, 800),
        ]);

        $oldPath = $user->refresh()->avatar_path;

        $this->actingAs($user)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('second.jpg', 800, 800),
        ]);

        $user->refresh();

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($user->avatar_path);
    }

    public function test_authenticated_user_can_remove_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('avatar.jpg', 800, 800),
        ]);

        $path = $user->refresh()->avatar_path;

        $this->actingAs($user)
            ->delete(route('profile.avatar.destroy'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status');

        $this->assertNull($user->refresh()->avatar_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_user_cannot_upload_avatar_without_authentication(): void
    {
        $this->post(route('profile.avatar.update'), [])
            ->assertRedirect(route('login'));
    }

    /** §25 D-03 / ADR 0001: ubah profil tidak boleh memakai email Akun Terhapus. */
    public function test_update_profile_rejects_email_of_soft_deleted_user(): void
    {
        $user = User::factory()->create(['email' => 'saya@example.test']);
        User::factory()->create(['email' => 'lama@example.test'])->delete();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), ['name' => $user->name, 'email' => 'lama@example.test'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['email' => 'Email sudah digunakan.']);

        $this->assertSame('saya@example.test', $user->fresh()->email);
    }
}
