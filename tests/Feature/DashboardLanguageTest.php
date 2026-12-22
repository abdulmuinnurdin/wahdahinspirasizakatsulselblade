<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman dashboard + chrome admin (sidebar & navbar) wajib tampil penuh
 * dalam satu bahasa sesuai users.language — tidak boleh campuran
 * Indonesia/Inggris (msd-laravel-i18n §3).
 */
class DashboardLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_fully_in_indonesian_for_indonesian_user(): void
    {
        $user = $this->userSeeingAllMenus('id');

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSeeText('Navigasi Utama')
            ->assertSeeText('Navigasi Operasional')
            ->assertSeeText('Akses')
            ->assertSeeText('Pengguna')
            ->assertSeeText('Peran')
            ->assertSeeText('Hak Akses Pengguna')
            ->assertSeeText('Profil Saya')
            ->assertSeeText('Keluar')
            ->assertDontSeeText('Main Navigation')
            ->assertDontSeeText('Operation Navigation')
            ->assertDontSeeText('Update Profile')
            ->assertDontSeeText('Logout');
    }

    public function test_dashboard_renders_fully_in_english_for_english_user(): void
    {
        $user = $this->userSeeingAllMenus('en');

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSeeText('Main Navigation')
            ->assertSeeText('Operation Navigation')
            ->assertSeeText('User Access')
            ->assertSeeText('My Profile')
            ->assertSeeText('Donor Data')
            ->assertDontSeeText('Donatur')
            ->assertSeeText('Logout')
            ->assertDontSeeText('Navigasi Utama')
            ->assertDontSeeText('Hak Akses Pengguna')
            ->assertDontSeeText('Profil Saya')
            ->assertDontSeeText('Selamat datang');
    }

    /** Label menu hanya tampil untuk pemegang izinnya, jadi dipakai super-admin. */
    private function userSeeingAllMenus(string $language): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create(['language' => $language]);
        $user->assignRole('super-admin');

        return $user;
    }
}
