<?php

namespace Tests\Feature\Http\Middleware;

use App\Http\Middleware\RecordAccessDenied;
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
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\CapturesLogChannels;
use Tests\TestCase;

/** docs/prd/feature/09-audit-trail.md §17.1 `security`, AC-ACT-11: 403 halaman/request baca. */
class RecordAccessDeniedTest extends TestCase
{
    use CapturesLogChannels, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['audit-log.view', 'donatur.view', 'donatur.create', 'donatur.update'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
    }

    public function test_audit_page_without_permission_records_access_denied(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('administration.audit-logs'))->assertForbidden();

        $log = UserActivityLog::query()->sole();
        $this->assertSame('security', $log->category);
        $this->assertSame(RecordAccessDenied::ACTIVITY, $log->activity);
        $this->assertSame('denied', $log->result);
        $this->assertSame(403, $log->status_code);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('web', $log->channel);
        $this->assertSame('GET', $log->http_method);
        $this->assertSame('/administration/audit-logs', $log->route);
        $this->assertSame(app(AuditMenu::class)->menuKeyFor('administration.audit-logs'), $log->menu_key);
    }

    public function test_audit_api_without_permission_records_access_denied(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE])->assertForbidden();

        $this->assertDatabaseHas('user_activity_logs', [
            'user_id' => $user->id,
            'category' => 'security',
            'activity' => RecordAccessDenied::ACTIVITY,
            'result' => 'denied',
            'channel' => 'api',
            'route' => '/api/v1/audit-logs',
            'menu_key' => null,
        ]);
    }

    public function test_forbidden_detail_stores_the_record_as_subject(): void
    {
        $user = User::factory()->create();
        $donatur = Donatur::factory()->forOutlet($this->createOutletWithOrganizationUnit())->create();

        $this->actingAs($user)->get(route('donatur.show', ['donatur' => $donatur->encryptedRouteKey()]))->assertForbidden();
        $this->actingAs($user, 'sanctum')->getJson("/api/v1/donaturs/{$donatur->id}", ['Accept' => self::MEDIA_TYPE])->assertForbidden();

        $logs = UserActivityLog::query()->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertSame(['web', 'api'], $logs->pluck('channel')->all());
        foreach ($logs as $log) {
            $this->assertSame(RecordAccessDenied::ACTIVITY, $log->activity);
            $this->assertSame(Donatur::class, $log->subject_type);
            $this->assertSame($donatur->id, (int) $log->subject_id);
        }
        $this->assertStringNotContainsString($donatur->encryptedRouteKey(), json_encode($logs->toArray()));
    }

    public function test_head_request_denied_is_recorded(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->call('HEAD', route('administration.audit-logs'))->assertForbidden();

        $this->assertDatabaseHas('user_activity_logs', ['activity' => RecordAccessDenied::ACTIVITY, 'http_method' => 'HEAD']);
    }

    public function test_write_request_denied_records_no_access_denied(): void
    {
        $user = User::factory()->create();
        $donatur = Donatur::factory()->forOutlet($this->createOutletWithOrganizationUnit())->create();

        $this->actingAs($user, 'sanctum')->patchJson("/api/v1/donaturs/{$donatur->id}", [
            'data' => ['type' => 'donaturs', 'id' => (string) $donatur->id, 'attributes' => ['name' => 'X']],
        ], ['Accept' => self::MEDIA_TYPE, 'Content-Type' => self::MEDIA_TYPE])->assertForbidden();

        $this->assertDatabaseMissing('user_activity_logs', ['activity' => RecordAccessDenied::ACTIVITY]);
    }

    public function test_guest_and_non_forbidden_responses_record_nothing(): void
    {
        $this->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE])->assertUnauthorized();
        $this->get(route('administration.audit-logs'))->assertRedirect();
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/v1/donaturs/999999', ['Accept' => self::MEDIA_TYPE])
            ->assertNotFound();

        $this->assertDatabaseMissing('user_activity_logs', ['activity' => RecordAccessDenied::ACTIVITY]);
    }

    public function test_logger_storage_failure_does_not_change_forbidden_response(): void
    {
        $this->captureLogChannels('urgent');
        $user = User::factory()->create();
        Schema::drop('user_activity_logs');

        $this->actingAs($user)->get(route('administration.audit-logs'))->assertForbidden();
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/audit-logs', ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden()
            ->assertJsonPath('errors.0.status', '403');

        $this->assertLogged('urgent', 'error', '[UserActivityLogger] => RECORD');
    }

    public function test_unexpected_failure_in_middleware_does_not_change_forbidden_response(): void
    {
        $this->captureLogChannels('urgent');
        $this->mock(AuditMenu::class)->shouldReceive('menuKeyFor')->andThrow(new RuntimeException('boom'));

        $this->actingAs(User::factory()->create())->get(route('administration.audit-logs'))->assertForbidden();

        $this->assertLogged('urgent', 'error', '[RecordAccessDenied] => TERMINATE');
    }

    /** Outlet + Organization Unit outlet-nya. */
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
