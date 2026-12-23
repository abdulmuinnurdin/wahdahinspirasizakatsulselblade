<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * Halaman admin yang sebelumnya masih punya teks hardcoded wajib tampil
 * dalam satu bahasa sesuai users.language (msd-laravel-i18n §3).
 */
class AdminPagesLanguageTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    public function test_roles_page_permission_category_labels_follow_indonesian_locale(): void
    {
        $user = $this->userWithPermissions(['role.view']);
        $user->update(['language' => 'id']);

        $this->actingAs($user)
            ->get(route('access.roles'))
            ->assertOk()
            ->assertSee('"categoryAccess":"Akses \u0026 Peran"', false)
            ->assertSee('"categoryOther":"Lainnya"', false)
            ->assertDontSee("label: 'Access & Roles'", false);
    }

    public function test_leave_request_page_id_labels_follow_indonesian_locale(): void
    {
        $user = $this->userWithPermissions(['leave.view']);
        $user->update(['language' => 'id']);

        $this->actingAs($user)
            ->get(route('hr.leave-requests'))
            ->assertOk()
            ->assertSeeText('ID Amil')
            ->assertSeeText('ID Jenis Cuti')
            ->assertDontSee('>Amil ID<', false);
    }

    public function test_not_found_page_follows_indonesian_locale(): void
    {
        $user = User::factory()->create(['language' => 'id']);

        $this->actingAs($user)
            ->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSeeText('Halaman Tidak Ditemukan')
            ->assertDontSeeText('Page Not Found');
    }
}
