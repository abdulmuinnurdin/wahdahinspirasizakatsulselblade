<?php

namespace Tests\Unit\Services;

use App\Http\Services\UserActivityLogger;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use App\Support\TraceId;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** docs/prd/feature/09-audit-trail.md §15.1, BR-ACT-02..04, 11, 12, AC-ACT-08, §25 D-04. */
class UserActivityLoggerTest extends TestCase
{
    use RefreshDatabase;

    private UserActivityLogger $logger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logger = app(UserActivityLogger::class);
    }

    public function test_record_fills_actor_request_and_trace_context(): void
    {
        $actor = User::factory()->create(['name' => 'Admin Satu']);
        $this->actingAs($actor);
        TraceId::set('7b0c9f4e-2d55-4c1e-9a5b-0f0e6f3b8a11');
        $this->bindRequest(Request::create('/donaturs', 'GET', server: [
            'REMOTE_ADDR' => '10.1.2.3',
            'HTTP_USER_AGENT' => 'Mozilla/5.0 Test',
        ]));

        $log = $this->logger->record(UserActivityLog::CATEGORY_PAGE_VIEW, 'page.viewed', menuKey: 'donatur.index');

        $this->assertNotNull($log);
        $this->assertDatabaseHas('user_activity_logs', [
            'id' => $log->id,
            'user_id' => $actor->id,
            'user_name' => 'Admin Satu',
            'actor_type' => UserActivityLog::ACTOR_USER,
            'category' => 'page_view',
            'activity' => 'page.viewed',
            'menu_key' => 'donatur.index',
            'result' => 'success',
            'channel' => 'web',
            'ip_address' => '10.1.2.3',
            'user_agent' => 'Mozilla/5.0 Test',
            'trace_id' => '7b0c9f4e-2d55-4c1e-9a5b-0f0e6f3b8a11',
        ]);
    }

    public function test_record_stores_route_pattern_not_the_real_url(): void
    {
        $this->actingAs(User::factory()->create());
        $request = Request::create('/donaturs/eyJpdiI6ImVuY3J5cHRlZCJ9?search=budi', 'DELETE');
        $request->setRouteResolver(fn () => (new Route('DELETE', 'donaturs/{donatur}', []))->bind($request));
        $this->bindRequest($request);

        $log = $this->logger->record(UserActivityLog::CATEGORY_ACTION, 'action.performed', statusCode: 204);

        $this->assertSame('/donaturs/{donatur}', $log->route);
        $this->assertSame('DELETE', $log->http_method);
        $this->assertSame(204, $log->status_code);
    }

    public function test_record_marks_api_channel_for_api_paths(): void
    {
        $this->actingAs(User::factory()->create());
        $this->bindRequest(Request::create('/api/v1/donaturs'));

        $log = $this->logger->record(UserActivityLog::CATEGORY_RECORD, 'record.viewed');

        $this->assertSame(UserActivityLog::CHANNEL_API, $log->channel);
    }

    public function test_record_without_user_outside_auth_is_attributed_to_the_system(): void
    {
        $log = $this->logger->record(UserActivityLog::CATEGORY_ACTION, 'action.performed');

        $this->assertNull($log->user_id);
        $this->assertNull($log->user_name);
        $this->assertSame(UserActivityLog::ACTOR_SYSTEM, $log->actor_type);
        $this->assertNull($log->channel);
    }

    public function test_record_with_unsaved_user_falls_back_to_the_system_actor(): void
    {
        $log = $this->logger->record(UserActivityLog::CATEGORY_ACTION, 'action.performed', actor: User::factory()->make());

        $this->assertNull($log->user_id);
        $this->assertSame(UserActivityLog::ACTOR_SYSTEM, $log->actor_type);
    }

    public function test_failed_login_without_user_is_a_guest_with_email_hash(): void
    {
        $hash = hash_hmac('sha256', 'someone@example.test', 'test-key');

        $log = $this->logger->record(
            UserActivityLog::CATEGORY_AUTH,
            'auth.login.failed',
            result: UserActivityLog::RESULT_FAILED,
            emailHash: $hash,
        );

        $this->assertNull($log->user_id);
        $this->assertSame(UserActivityLog::ACTOR_GUEST, $log->actor_type);
        $this->assertSame(UserActivityLog::CHANNEL_WEB, $log->channel);
        $this->assertSame($hash, $log->email_hash);
    }

    public function test_failed_login_of_a_known_account_keeps_the_user_id(): void
    {
        $account = User::factory()->create();

        $log = $this->logger->record(UserActivityLog::CATEGORY_AUTH, 'auth.login.failed', result: UserActivityLog::RESULT_FAILED, actor: $account);

        $this->assertSame($account->id, $log->user_id);
    }

    public function test_raw_email_is_never_stored_as_email_hash(): void
    {
        $log = $this->logger->record(UserActivityLog::CATEGORY_AUTH, 'auth.login.failed', emailHash: 'someone@example.test');

        $this->assertNull($log->email_hash);
        $this->assertDatabaseMissing('user_activity_logs', ['email_hash' => 'someone@example.test']);
    }

    public function test_metadata_keeps_only_allowlisted_keys(): void
    {
        $log = $this->logger->record(UserActivityLog::CATEGORY_DOWNLOAD, 'audit.exported', metadata: [
            'export_rows' => 120,
            'file_type' => 'xlsx',
            'replayed' => false,
            'password' => 'secret123',
            'email' => 'someone@example.test',
            'query' => 'search=budi',
            'token' => 'abc',
        ]);

        $this->assertSame(['export_rows' => 120, 'file_type' => 'xlsx', 'replayed' => false], $log->fresh()->metadata);
    }

    public function test_metadata_filters_store_names_only(): void
    {
        $log = $this->logger->record(UserActivityLog::CATEGORY_DOWNLOAD, 'audit.exported', metadata: [
            'filters' => ['date_from' => '2026-12-01', 'actor' => 'Budi', 'nik' => '7371000000000001'],
        ]);

        $this->assertSame(['filters' => ['date_from', 'actor', 'nik']], $log->fresh()->metadata);
        $this->assertStringNotContainsString('7371000000000001', (string) json_encode($log->fresh()->metadata));
    }

    public function test_metadata_drops_non_scalar_values_and_empty_result_is_null(): void
    {
        $log = $this->logger->record(UserActivityLog::CATEGORY_ACTION, 'action.performed', metadata: [
            'reason_code' => ['nested' => 'value'],
            'unknown' => 'x',
        ]);

        $this->assertNull($log->metadata);
    }

    public function test_long_user_agent_is_truncated_to_column_length(): void
    {
        $this->bindRequest(Request::create('/', server: ['HTTP_USER_AGENT' => str_repeat('A', 1000)]));

        $log = $this->logger->record(UserActivityLog::CATEGORY_PAGE_VIEW, 'page.viewed');

        $this->assertSame(255, mb_strlen($log->user_agent));
    }

    public function test_unit_passed_by_the_caller_wins(): void
    {
        $this->actingAs($this->actorWithActiveAssignmentIn(OrganizationUnit::factory()->create()));
        $explicitUnit = OrganizationUnit::factory()->create();

        $log = $this->logger->record(UserActivityLog::CATEGORY_RECORD, 'record.viewed', subject: AmilAssignment::factory()->create(), organizationUnitId: $explicitUnit->id);

        $this->assertSame($explicitUnit->id, $log->organization_unit_id);
    }

    public function test_unit_comes_from_the_subject_and_records_the_subject(): void
    {
        $this->actingAs($this->actorWithActiveAssignmentIn(OrganizationUnit::factory()->create()));
        $assignment = AmilAssignment::factory()->create();

        $log = $this->logger->record(UserActivityLog::CATEGORY_RECORD, 'record.viewed', subject: $assignment);

        $this->assertSame($assignment->organization_unit_id, $log->organization_unit_id);
        $this->assertSame(AmilAssignment::class, $log->subject_type);
        $this->assertSame($assignment->id, $log->subject_id);
    }

    public function test_unit_falls_back_to_the_actor_active_assignment(): void
    {
        $actorUnit = OrganizationUnit::factory()->create();
        $this->actingAs($this->actorWithActiveAssignmentIn($actorUnit));

        $log = $this->logger->record(UserActivityLog::CATEGORY_PAGE_VIEW, 'page.viewed');

        $this->assertSame($actorUnit->id, $log->organization_unit_id);
    }

    public function test_unit_is_null_without_subject_or_actor_assignment(): void
    {
        $this->actingAs(User::factory()->create());

        $log = $this->logger->record(UserActivityLog::CATEGORY_PAGE_VIEW, 'page.viewed');

        $this->assertNull($log->organization_unit_id);
    }

    public function test_record_swallows_database_failure_and_reports_to_urgent(): void
    {
        Schema::drop('user_activity_logs');
        TraceId::set('5d1f7c2a-9b3e-4f60-8a71-2c4d6e8f0a1b');
        Log::shouldReceive('channel')->with('urgent')->once()->andReturnSelf();
        Log::shouldReceive('error')->once()->withArgs(function (string $message, array $context) {
            return $message === '[UserActivityLogger] => RECORD => 5d1f7c2a-9b3e-4f60-8a71-2c4d6e8f0a1b => persistActivity : FAILED'
                && $context['trace_id'] === '5d1f7c2a-9b3e-4f60-8a71-2c4d6e8f0a1b'
                && $context['activity'] === 'page.viewed'
                && $context['exception'] === QueryException::class;
        });

        $this->assertNull($this->logger->record(UserActivityLog::CATEGORY_PAGE_VIEW, 'page.viewed'));
    }

    public function test_record_swallows_an_unknown_category(): void
    {
        Log::shouldReceive('channel')->with('urgent')->once()->andReturnSelf();
        Log::shouldReceive('error')->once();

        $this->assertNull($this->logger->record('unknown', 'page.viewed'));
        $this->assertDatabaseCount('user_activity_logs', 0);
    }

    public function test_record_or_fail_throws_and_reports_to_urgent(): void
    {
        Schema::drop('user_activity_logs');
        Log::shouldReceive('channel')->with('urgent')->once()->andReturnSelf();
        Log::shouldReceive('error')->once()->withArgs(fn (string $message) => str_contains($message, 'RECORD_OR_FAIL'));

        $this->expectException(QueryException::class);

        $this->logger->recordOrFail(UserActivityLog::CATEGORY_DOWNLOAD, 'file.downloaded');
    }

    public function test_record_or_fail_returns_the_row_on_success(): void
    {
        $this->actingAs(User::factory()->create());

        $log = $this->logger->recordOrFail(UserActivityLog::CATEGORY_DOWNLOAD, 'file.downloaded', metadata: ['file_type' => 'pdf']);

        $this->assertModelExists($log);
        $this->assertSame(['file_type' => 'pdf'], $log->metadata);
    }

    private function bindRequest(Request $request): void
    {
        $this->app->instance('request', $request);
    }

    private function actorWithActiveAssignmentIn(OrganizationUnit $unit): User
    {
        $actor = User::factory()->create();
        $amil = Amil::factory()->create(['user_id' => $actor->id]);
        AmilAssignment::factory()->create([
            'organization_member_id' => OrganizationMember::factory()->create(['amil_id' => $amil->id])->id,
            'organization_unit_id' => $unit->id,
            'is_primary' => true,
        ]);

        return $actor;
    }
}
