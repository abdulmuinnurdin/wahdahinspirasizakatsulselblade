<?php

namespace Tests\Feature\Administration;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** Halaman Administration -> Audit Trail (.prd/issues/09-audit-trail/01-scope-unit-audit.md). */
class AuditLogControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    public function test_user_without_permission_gets_forbidden_on_audit_page(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('administration.audit-logs'))
            ->assertForbidden();
    }

    public function test_user_with_permission_can_open_audit_page_and_sees_the_menu(): void
    {
        $user = $this->userWithPermissions(['audit-log.view']);

        $this->actingAs($user)
            ->get(route('administration.audit-logs'))
            ->assertOk()
            ->assertSee(route('administration.audit-logs'), false);
    }

    public function test_sidebar_hides_audit_menu_for_user_without_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('administration.audit-logs'), false);
    }

    /** Permission belum di-seed sama sekali tidak boleh membuat halaman lain gagal render. */
    public function test_sidebar_renders_when_audit_permission_is_not_seeded(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('administration.audit-logs'), false);
    }
}
