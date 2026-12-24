<?php

namespace Tests\Feature\Api\V1\Administration;

use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** GET /api/v1/user-activity-logs (docs/prd/issues/09-audit-trail/13-halaman-audit-dua-tab-dan-api.md). */
class UserActivityLogControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const URI = '/api/v1/user-activity-logs';

    protected function setUp(): void
    {
        parent::setUp();

        // 2026-12-22 10:00 UTC = 18:00 WITA.
        $this->travelTo('2026-12-22 10:00:00');
    }

    public function test_guest_cannot_list_activity_logs(): void
    {
        $this->getJson(self::URI, ['Accept' => self::MEDIA_TYPE])->assertStatus(401);
    }

    public function test_user_without_permission_gets_forbidden(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->listAs(User::factory()->create())->assertForbidden();
    }

    public function test_user_without_permission_gets_forbidden_even_with_invalid_filter(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->listAs(User::factory()->create(), '?filter[category]=bogus')->assertForbidden();
    }

    public function test_lists_activity_logs_as_json_api_document(): void
    {
        $viewer = $this->viewer();
        $actor = User::factory()->create(['name' => 'Admin Satu']);
        UserActivityLog::factory()->create([
            'user_id' => $actor->id,
            'user_name' => 'Admin Satu',
            'menu_key' => 'donatur.index',
            'ip_address' => '10.1.2.3',
            'user_agent' => 'Mozilla/5.0 Test',
        ]);

        $response = $this->listAs($viewer);

        $response->assertOk()
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertJsonPath('jsonapi.version', '1.1')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.type', 'user-activity-logs')
            ->assertJsonPath('data.0.attributes.user_display_name', 'Admin Satu')
            ->assertJsonPath('data.0.attributes.activity_description', 'Membuka menu Donatur')
            ->assertJsonPath('data.0.attributes.result_label', 'Berhasil')
            ->assertJsonPath('data.0.attributes.ip_address', '10.1.2.3')
            ->assertJsonPath('data.0.attributes.user_agent', 'Mozilla/5.0 Test')
            ->assertJsonMissingPath('data.0.attributes.id')
            ->assertJsonMissingPath('data.0.attributes.email_hash');
        $this->assertIsString($response->json('data.0.id'));

        $this->recordApiExample('v1', 'User Activity Logs', 'List User Activity Logs', 'GET', self::URI, $response);
    }

    public function test_default_range_is_the_last_seven_days_in_local_time(): void
    {
        $viewer = $this->viewer();
        // Batas bawah default: 2026-12-16 00:00 WITA = 2026-12-15 16:00 UTC.
        $this->activityAt('2026-12-15 16:00:00', 'inside.oldest');
        $this->activityAt('2026-12-15 15:59:59', 'outside.too_old');
        $this->activityAt('2026-12-22 09:00:00', 'inside.today');

        $response = $this->listAs($viewer);

        $this->assertEqualsCanonicalizing(['inside.oldest', 'inside.today'], $this->activities($response));
    }

    public function test_explicit_date_range_replaces_the_default(): void
    {
        $viewer = $this->viewer();
        $this->activityAt('2026-11-01 02:00:00', 'november');
        $this->activityAt('2026-12-22 09:00:00', 'today');

        $response = $this->listAs($viewer, '?filter[date_from]=2026-11-01&filter[date_to]=2026-11-01');

        $this->assertSame(['november'], $this->activities($response));
    }

    /** §25 D-15: tanggal filter = tanggal WITA, sama dengan tab Perubahan Data. */
    public function test_date_filter_follows_wita_local_dates(): void
    {
        $viewer = $this->viewer();
        $this->activityAt('2026-12-19 23:30:00', 'wita.morning');   // 20 Des 07:30 WITA
        $this->activityAt('2026-12-20 15:30:00', 'wita.late');      // 20 Des 23:30 WITA
        $this->activityAt('2026-12-20 16:30:00', 'wita.next_day');  // 21 Des 00:30 WITA
        $this->activityAt('2026-12-19 15:59:59', 'wita.day_before'); // 19 Des 23:59 WITA

        $response = $this->listAs($viewer, '?filter[date_from]=2026-12-20&filter[date_to]=2026-12-20');

        $this->assertEqualsCanonicalizing(['wita.morning', 'wita.late'], $this->activities($response));
    }

    public function test_trace_id_filter_is_not_limited_by_the_default_range(): void
    {
        $viewer = $this->viewer();
        $traceId = '7b0f9d2e-3c1a-4f5b-9e8d-1a2b3c4d5e6f';
        UserActivityLog::factory()->create(['activity' => 'old.trace', 'trace_id' => $traceId, 'created_at' => '2026-10-01 02:00:00']);
        UserActivityLog::factory()->create(['activity' => 'other.trace']);

        $response = $this->listAs($viewer, '?filter[trace_id]='.$traceId);

        $this->assertSame(['old.trace'], $this->activities($response));
    }

    public function test_filters_by_user_category_result_and_menu_prefix(): void
    {
        $viewer = $this->viewer();
        $target = User::factory()->create();
        UserActivityLog::factory()->create(['user_id' => $target->id, 'activity' => 'match', 'menu_key' => 'donatur.show', 'category' => UserActivityLog::CATEGORY_PAGE_VIEW]);
        UserActivityLog::factory()->create(['user_id' => $target->id, 'activity' => 'other.menu', 'menu_key' => 'mustahik.index']);
        UserActivityLog::factory()->create(['user_id' => $target->id, 'activity' => 'other.result', 'menu_key' => 'donatur.index', 'result' => UserActivityLog::RESULT_DENIED]);
        UserActivityLog::factory()->create(['activity' => 'other.user', 'menu_key' => 'donatur.index']);
        UserActivityLog::factory()->failedLogin()->create(['activity' => 'auth.login.failed']);

        $response = $this->listAs($viewer, '?filter[user_id]='.$target->id.'&filter[category]=page_view&filter[result]=success&filter[menu_key]=donatur');

        $this->assertSame(['match'], $this->activities($response));
    }

    public function test_search_matches_user_name_route_and_ip(): void
    {
        $viewer = $this->viewer();
        UserActivityLog::factory()->create(['activity' => 'by.name', 'user_name' => 'Budi Santoso']);
        UserActivityLog::factory()->create(['activity' => 'by.ip', 'ip_address' => '192.168.77.5']);
        UserActivityLog::factory()->create(['activity' => 'no.match', 'user_name' => 'Citra', 'ip_address' => '10.0.0.1']);

        $this->assertSame(['by.name'], $this->activities($this->listAs($viewer, '?filter[search]=Budi')));
        $this->assertSame(['by.ip'], $this->activities($this->listAs($viewer, '?filter[search]=192.168.77')));
    }

    public function test_paginates_with_page_number_and_size(): void
    {
        $viewer = $this->viewer();
        UserActivityLog::factory()->count(3)->create();

        $this->listAs($viewer, '?page[number]=2&page[size]=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonCount(1, 'data');
    }

    public function test_invalid_filter_value_returns_bad_request_with_parameter_source(): void
    {
        $this->listAs($this->viewer(), '?filter[category]=bogus')
            ->assertStatus(400)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertJsonPath('errors.0.status', '400')
            ->assertJsonPath('errors.0.source.parameter', 'filter[category]');
    }

    public function test_date_to_before_date_from_is_rejected(): void
    {
        $this->listAs($this->viewer(), '?filter[date_from]=2026-12-10&filter[date_to]=2026-12-01')
            ->assertStatus(400)
            ->assertJsonPath('errors.0.source.parameter', 'filter[date_to]');
    }

    /** AC-ACT-10: Aktivitas tidak bisa diubah/dihapus lewat API, termasuk oleh super-admin. */
    public function test_no_write_routes_exist_for_activity_logs(): void
    {
        $methods = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_contains($route->uri(), 'user-activity-logs'))
            ->flatMap(fn ($route) => $route->methods())
            ->unique()
            ->values()
            ->all();

        $this->assertEqualsCanonicalizing(['GET', 'HEAD'], $methods);

        $viewer = $this->viewer();
        $log = UserActivityLog::factory()->create();

        foreach (['postJson', 'patchJson', 'deleteJson'] as $method) {
            $this->actingAs($viewer, 'sanctum')->{$method}(self::URI.'/'.$log->id, [], ['Accept' => self::MEDIA_TYPE])
                ->assertStatus(404);
        }

        $this->assertModelExists($log);
    }

    private function viewer(): User
    {
        return $this->userWithPermissions(['audit-log.view']);
    }

    private function activityAt(string $createdAt, string $activity): UserActivityLog
    {
        return UserActivityLog::factory()->create(['activity' => $activity, 'created_at' => $createdAt]);
    }

    private function listAs(User $user, string $query = ''): TestResponse
    {
        return $this->actingAs($user, 'sanctum')->getJson(self::URI.$query, ['Accept' => self::MEDIA_TYPE]);
    }

    /** @return list<string> */
    private function activities(TestResponse $response): array
    {
        $response->assertOk();

        return array_column(array_column($response->json('data'), 'attributes'), 'activity');
    }
}
