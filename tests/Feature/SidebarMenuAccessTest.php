<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SidebarMenuAccess;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Menu sidebar dan halamannya memakai Policy yang sama: menu tampil jika dan hanya jika halamannya boleh dibuka. */
class SidebarMenuAccessTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, list<string>}> route => permission minimal */
    public static function menuPermissions(): array
    {
        $menus = [
            'access.users' => ['user.view'],
            'access.roles' => ['role.view'],
            'access.user-accesses' => ['user-access.view'],
            'master-data.countries' => ['country.view'],
            'master-data.provinces' => ['province.view'],
            'master-data.cities' => ['city.view'],
            'master-data.outlets' => ['outlet.view'],
            'master-data.organization-units' => ['organization.view'],
            'master-data.positions' => ['position.view'],
            'master-data.employment-types' => ['employment-type.view'],
            'master-data.education-levels' => ['education-level.view'],
            'master-data.document-types' => ['document-type.view'],
            'master-data.donatur-types' => ['donatur-type.view'],
            'master-data.donatur-categories' => ['donatur-category.view'],
            'master-data.occupations' => ['occupation.view'],
            'master-data.business-fields' => ['business-field.view'],
            'master-data.payment-methods' => ['payment-method.view'],
            'master-data.receiving-accounts' => ['receiving-account.view'],
            'master-data.program-clusters' => ['program-cluster.view'],
            'master-data.program-fields' => ['program-field.view'],
            'master-data.asnaf-categories' => ['asnaf-category.view'],
            'master-data.fund-sources' => ['fund-source.view'],
            'master-data.distribution-types' => ['distribution-type.view'],
            'program.annual-goals' => ['annual-goal.view'],
            'program.programs' => ['program.view'],
            'program.campaigns' => ['program-campaign.view'],
            'program.disbursements' => ['program-disbursement.view'],
            'program.monitoring' => ['program.view', 'program-disbursement.view'],
            'penghimpunan.pundi.index' => ['zisco-container.view'],
            'penghimpunan.kotak-amal.index' => ['zisco-container.view'],
            'penghimpunan.pickup-schedules.index' => ['pickup-schedule.view'],
            'penghimpunan.program-transactions.index' => ['donation-transaction.view'],
            'penghimpunan.cancellation-requests.index' => ['donation-transaction.cancel-decide'],
            'penghimpunan.verifications.index' => ['donation-transaction.verify'],
            'administration.audit-logs' => ['audit-log.view'],
            'amil.index' => ['amil.view'],
            'donatur.index' => ['donatur.view'],
            'mustahik.index' => ['mustahik.view'],
            'hr.leave-requests' => ['leave.view'],
            'hr.leave-types' => ['leave-type.view'],
            'hr.attendances' => ['attendance.view'],
        ];

        return collect($menus)->map(fn (array $permissions, string $route) => [$route, $permissions])->all();
    }

    public function test_every_sidebar_menu_is_covered(): void
    {
        preg_match_all("/route\\('([^']+)'\\)/", file_get_contents(resource_path('views/partials/admin/sidebar.blade.php')), $matches);

        $sidebarRoutes = collect($matches[1])
            ->unique()
            ->filter(fn (string $name) => in_array('activity.page', Route::getRoutes()->getByName($name)?->gatherMiddleware() ?? [], true))
            ->reject(fn (string $name) => in_array($name, ['dashboard', 'profile.edit'], true))
            ->values()
            ->all();

        $this->assertEqualsCanonicalizing(array_keys(self::menuPermissions()), $sidebarRoutes);
        $this->assertEqualsCanonicalizing($sidebarRoutes, app(SidebarMenuAccess::class)->routes());
    }

    public function test_user_without_permission_sees_no_menu_and_cannot_open_any_page(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $dashboard = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        foreach (array_keys(self::menuPermissions()) as $route) {
            $dashboard->assertDontSee('href="'.route($route).'"', false);
            $this->actingAs($user)->get(route($route))->assertForbidden();
        }

        // Grup menu yang seluruh isinya tersembunyi ikut hilang (dikenali dari ikonnya).
        foreach (['supervisor_account', 'list', 'receipt', 'account_balance_wallet', 'verified_user', 'folder', 'event_available'] as $icon) {
            $dashboard->assertDontSee('<i class="material-icons">'.$icon.'</i>', false);
        }
    }

    /** @param list<string> $permissions */
    #[DataProvider('menuPermissions')]
    public function test_view_permission_shows_the_menu_and_opens_the_page(string $route, array $permissions): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        $this->actingAs($user)->get(route($route))
            ->assertOk()
            ->assertSee('href="'.route($route).'"', false);

        // Menu lain hanya tampil kalau halamannya memang boleh dibuka.
        $dashboard = $this->actingAs($user)->get(route('dashboard'))->getContent();
        foreach (self::menuPermissions() as [$otherRoute, $otherPermissions]) {
            $this->assertSame(
                array_diff($otherPermissions, $permissions) === [],
                str_contains($dashboard, 'href="'.route($otherRoute).'"'),
                "Menu [{$otherRoute}]",
            );
        }
    }

    /** Amil boleh mengajukan cuti / absen untuk dirinya sendiri tanpa izin lihat daftar. */
    public function test_self_service_hr_pages_open_with_create_permission_only(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        foreach (['leave.create' => 'hr.leave-requests', 'attendance.create' => 'hr.attendances'] as $permission => $route) {
            $user = User::factory()->create();
            $user->givePermissionTo($permission);

            $this->actingAs($user)->get(route($route))
                ->assertOk()
                ->assertSee('href="'.route($route).'"', false);
        }
    }

    public function test_amil_create_page_requires_create_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $viewer = User::factory()->create();
        $viewer->givePermissionTo('amil.view');
        $creator = User::factory()->create();
        $creator->givePermissionTo('amil.create');

        $this->actingAs($viewer)->get(route('amil.create'))->assertForbidden();
        $this->actingAs($viewer)->get(route('amil.index'))->assertOk()->assertDontSee('href="'.route('amil.create').'"', false);
        $this->actingAs($creator)->get(route('amil.create'))->assertOk();
    }

    public function test_dashboard_still_renders_before_permissions_are_seeded(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk();
    }
}
