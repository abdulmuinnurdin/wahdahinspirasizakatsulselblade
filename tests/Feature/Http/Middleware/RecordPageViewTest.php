<?php

namespace Tests\Feature\Http\Middleware;

use App\Http\Middleware\RecordPageView;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Donatur\Donatur;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use App\Support\AuditMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Concerns\CapturesLogChannels;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** .prd/feature/09-audit-trail.md FR-ACT-03, BR-ACT-03/04/06, AC-ACT-03. */
class RecordPageViewTest extends TestCase
{
    use CapturesLogChannels, GrantsFullAccess, RefreshDatabase;

    /**
     * Permission yang dicek halaman sidebar saat render (tombol Tambah, Policy create),
     * supaya setiap menu terbuka 200 untuk user uji.
     */
    private const SIDEBAR_PERMISSIONS = [
        'donation-transaction.create',
        'donation-transaction.cancel-decide',
        'donation-transaction.verify',
        'donatur.create',
        'pickup-schedule.view',
        'pickup-schedule.assign',
        'audit-log.view',
    ];

    /** Route halaman ber-auth yang ditautkan dari sidebar (menu demo admin-ui yang publik diabaikan). */
    private function sidebarPageRoutes(): array
    {
        preg_match_all(
            "/route\\('([^']+)'\\)/",
            file_get_contents(resource_path('views/partials/admin/sidebar.blade.php')),
            $matches,
        );

        return collect($matches[1])
            ->unique()
            ->filter(fn (string $name) => in_array('activity.page', Route::getRoutes()->getByName($name)?->gatherMiddleware() ?? [], true))
            ->values()
            ->all();
    }

    public function test_each_sidebar_menu_records_exactly_one_page_view_with_its_menu_key(): void
    {
        $user = $this->userWithPermissions(self::SIDEBAR_PERMISSIONS);
        $menus = app(AuditMenu::class);
        $routes = $this->sidebarPageRoutes();
        $this->assertGreaterThan(30, count($routes), 'Sidebar menu routes could not be collected.');

        foreach ($routes as $routeName) {
            $before = UserActivityLog::query()->count();

            $this->actingAs($user)->get(route($routeName))->assertOk();

            $this->assertSame($before + 1, UserActivityLog::query()->count(), "Menu [{$routeName}] must record exactly one page view.");
            $log = UserActivityLog::query()->latest('id')->first();
            $this->assertSame($menus->menuKeyFor($routeName), $log->menu_key, "Menu [{$routeName}] recorded a wrong menu_key.");
            $this->assertSame('page_view', $log->category);
            $this->assertSame(RecordPageView::ACTIVITY, $log->activity);
            $this->assertSame($user->id, $log->user_id);
        }
    }

    public function test_page_view_stores_route_pattern_method_and_status(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('master-data.countries').'?search=rahasia')->assertOk();

        $this->assertDatabaseHas('user_activity_logs', [
            'user_id' => $user->id,
            'menu_key' => 'master-data.countries',
            'route' => '/master-data/countries',
            'http_method' => 'GET',
            'status_code' => 200,
            'result' => 'success',
            'channel' => 'web',
            'subject_type' => null,
        ]);
    }

    public function test_detail_page_stores_bound_model_as_subject_without_encrypted_url(): void
    {
        $user = $this->userWithPermissions(['donatur.view']);
        $donatur = Donatur::factory()->forOutlet($this->createOutletWithOrganizationUnit())->create();
        $token = $donatur->encryptedRouteKey();

        $this->actingAs($user)->get('/donatur/'.$token)->assertOk();

        // Halaman detail juga menulis `record.viewed` (RecordDetailView); di sini hanya akses menu.
        $log = UserActivityLog::query()->where('category', 'page_view')->sole();
        $this->assertSame('donatur.index', $log->menu_key);
        $this->assertSame(Donatur::class, $log->subject_type);
        $this->assertSame($donatur->id, (int) $log->subject_id);
        $this->assertSame('/donatur/{donatur}', $log->route);
        $this->assertStringNotContainsString($token, json_encode($log->getAttributes()));
    }

    public function test_ajax_get_records_no_page_view(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $this->actingAs($user)->get(route('dashboard'), ['Accept' => 'application/json'])->assertOk();

        $this->assertDatabaseCount('user_activity_logs', 0);
    }

    public function test_prefetch_and_head_requests_record_no_page_view(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'), ['Sec-Purpose' => 'prefetch'])->assertOk();
        $this->actingAs($user)->call('HEAD', route('dashboard'))->assertOk();

        $this->assertDatabaseCount('user_activity_logs', 0);
    }

    public function test_write_request_records_no_page_view(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), []);

        $this->assertDatabaseMissing('user_activity_logs', ['category' => 'page_view']);
    }

    public function test_non_successful_page_records_no_page_view(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/donatur/not-a-valid-token')->assertNotFound();

        $this->assertDatabaseCount('user_activity_logs', 0);
    }

    public function test_guest_redirected_to_login_records_no_page_view(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->assertDatabaseCount('user_activity_logs', 0);
    }

    public function test_api_and_health_check_record_no_page_view(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/countries');
        $this->get('/up')->assertOk();

        $this->assertDatabaseCount('user_activity_logs', 0);
    }

    public function test_route_without_menu_mapping_is_recorded_with_route_name(): void
    {
        config(['audit.menus' => []]);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('hr.leave-types'))->assertOk();

        $this->assertDatabaseHas('user_activity_logs', ['menu_key' => 'hr.leave-types', 'activity' => 'page.viewed']);
    }

    public function test_logger_storage_failure_does_not_break_page(): void
    {
        $this->captureLogChannels('urgent');
        $user = User::factory()->create();
        Schema::drop('user_activity_logs');

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertLogged('urgent', 'error', '[UserActivityLogger] => RECORD');
    }

    public function test_unexpected_failure_in_middleware_does_not_break_page(): void
    {
        $this->captureLogChannels('urgent');
        $user = User::factory()->create();
        $this->mock(AuditMenu::class)->shouldReceive('menuKeyFor')->andThrow(new RuntimeException('boom'));

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertDatabaseCount('user_activity_logs', 0);
        $this->assertLogged('urgent', 'error', '[RecordPageView] => TERMINATE');
    }

    /** Outlet + Organization Unit outlet-nya, supaya user scope ALL bisa melihat donatur (BR-DNT-13). */
    private function createOutletWithOrganizationUnit(): Outlet
    {
        $country = Country::factory()->create();
        $province = Province::factory()->create(['country_id' => $country->id]);
        $city = City::factory()->create(['province_id' => $province->id]);
        $outlet = Outlet::factory()->create(['city_id' => $city->id]);

        OrganizationUnit::factory()->create([
            'unit_type' => OrganizationUnit::TYPE_OUTLET,
            'outlet_id' => $outlet->id,
            'country_id' => null,
        ]);

        return $outlet;
    }
}
