<?php

namespace Tests\Feature\Http\Middleware;

use App\Http\Middleware\RecordWriteAction;
use App\Http\Services\UserActivityLogger;
use App\JsonApi\JsonApi;
use App\Models\AuditLog\AuditLog;
use App\Models\Country\Country;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\CapturesLogChannels;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** docs/prd/feature/09-audit-trail.md FR-ACT-04, BR-ACT-03/04/07/08, AC-ACT-04/08/09, §17.1. */
class RecordWriteActionTest extends TestCase
{
    use CapturesLogChannels, GrantsFullAccess, RefreshDatabase;

    private const COUNTRY_PERMISSIONS = ['country.view', 'country.create', 'country.update'];

    private function jsonApi(string $method, string $uri, array $data = [], array $headers = []): TestResponse
    {
        $server = ['CONTENT_TYPE' => JsonApi::MEDIA_TYPE, 'HTTP_ACCEPT' => JsonApi::MEDIA_TYPE];

        foreach ($headers as $name => $value) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
        }

        return $this->call($method, $uri, server: $server, content: json_encode($data));
    }

    private function countryPayload(string $code = 'ID', string $name = 'Indonesia'): array
    {
        return ['data' => ['type' => 'countries', 'attributes' => ['code' => $code, 'name' => $name]]];
    }

    private function actionRows()
    {
        return UserActivityLog::query()->where('category', UserActivityLog::CATEGORY_ACTION)->orderBy('id')->get();
    }

    public function test_successful_api_create_records_one_success_action(): void
    {
        $user = $this->userWithPermissions(self::COUNTRY_PERMISSIONS);
        $this->actingAs($user, 'sanctum');

        $this->jsonApi('POST', '/api/v1/countries?debug=rahasia', $this->countryPayload())->assertCreated();

        $row = $this->actionRows()->sole();
        $this->assertSame(RecordWriteAction::ACTIVITY, $row->activity);
        $this->assertSame($user->id, $row->user_id);
        $this->assertSame('/api/v1/countries', $row->route);
        $this->assertSame('POST', $row->http_method);
        $this->assertSame(201, $row->status_code);
        $this->assertSame(UserActivityLog::RESULT_SUCCESS, $row->result);
        $this->assertSame(UserActivityLog::CHANNEL_API, $row->channel);
        $this->assertNull($row->subject_type);
        $this->assertNull($row->metadata);
        $this->assertStringNotContainsString('rahasia', json_encode($row->getAttributes()));
        $this->assertStringNotContainsString('Indonesia', json_encode($row->getAttributes()));
    }

    public function test_api_update_stores_bound_model_as_subject(): void
    {
        $user = $this->userWithPermissions(self::COUNTRY_PERMISSIONS);
        $country = Country::factory()->create();
        $this->actingAs($user, 'sanctum');

        $this->jsonApi('PATCH', '/api/v1/countries/'.$country->id, [
            'data' => ['type' => 'countries', 'id' => (string) $country->id, 'attributes' => ['name' => 'Negeri Baru']],
        ])->assertOk();

        $row = $this->actionRows()->sole();
        $this->assertSame('/api/v1/countries/{country}', $row->route);
        $this->assertSame('PATCH', $row->http_method);
        $this->assertSame(Country::class, $row->subject_type);
        $this->assertSame($country->id, (int) $row->subject_id);
        $this->assertSame(UserActivityLog::RESULT_SUCCESS, $row->result);
    }

    public function test_forbidden_api_write_records_one_denied_action_without_access_denied(): void
    {
        Permission::firstOrCreate(['name' => 'country.create', 'guard_name' => 'web']);
        $user = $this->userWithPermissions(['country.view']);
        $this->actingAs($user, 'sanctum');

        $this->jsonApi('POST', '/api/v1/countries', $this->countryPayload())->assertForbidden();

        $row = UserActivityLog::query()->sole();
        $this->assertSame(UserActivityLog::CATEGORY_ACTION, $row->category);
        $this->assertSame(UserActivityLog::RESULT_DENIED, $row->result);
        $this->assertSame(403, $row->status_code);
    }

    public function test_invalid_api_write_records_one_failed_action(): void
    {
        $user = $this->userWithPermissions(self::COUNTRY_PERMISSIONS);
        $this->actingAs($user, 'sanctum');

        $this->jsonApi('POST', '/api/v1/countries', ['data' => ['type' => 'countries', 'attributes' => []]])->assertStatus(422);

        $row = $this->actionRows()->sole();
        $this->assertSame(UserActivityLog::RESULT_FAILED, $row->result);
        $this->assertSame(422, $row->status_code);
    }

    public function test_api_write_to_missing_record_records_failed_action(): void
    {
        $user = $this->userWithPermissions(self::COUNTRY_PERMISSIONS);
        $this->actingAs($user, 'sanctum');

        $this->jsonApi('PATCH', '/api/v1/countries/999999', ['data' => ['type' => 'countries', 'id' => '999999', 'attributes' => ['name' => 'X']]])->assertNotFound();

        $row = $this->actionRows()->sole();
        $this->assertSame(UserActivityLog::RESULT_FAILED, $row->result);
        $this->assertSame(404, $row->status_code);
        $this->assertNull($row->subject_type);
    }

    public function test_read_requests_record_no_action(): void
    {
        $user = $this->userWithPermissions(self::COUNTRY_PERMISSIONS);
        $this->actingAs($user, 'sanctum');

        $this->jsonApi('GET', '/api/v1/countries')->assertOk();

        $this->assertCount(0, $this->actionRows());
    }

    public function test_guest_write_records_no_action(): void
    {
        $this->jsonApi('POST', '/api/v1/countries', $this->countryPayload())->assertUnauthorized();
        $this->post(route('locale.switch', 'en'))->assertRedirect();

        $this->assertDatabaseCount('user_activity_logs', 0);
    }

    public function test_rolled_back_mutation_leaves_no_audit_log_and_a_failed_action(): void
    {
        $user = $this->userWithPermissions(self::COUNTRY_PERMISSIONS);
        $this->actingAs($user, 'sanctum');
        // Gagal di dalam transaction service, SETELAH AuditService::log() menulis barisnya.
        AuditLog::created(fn () => throw new RuntimeException('forced failure after audit'));

        $this->jsonApi('POST', '/api/v1/countries', $this->countryPayload())->assertStatus(500);

        $this->assertDatabaseCount('countries', 0);
        $this->assertDatabaseCount('audit_logs', 0);
        $row = $this->actionRows()->sole();
        $this->assertSame(UserActivityLog::RESULT_FAILED, $row->result);
        $this->assertSame(500, $row->status_code);
    }

    public function test_idempotent_replay_is_marked_replayed(): void
    {
        $user = $this->userWithPermissions(self::COUNTRY_PERMISSIONS);
        $this->actingAs($user, 'sanctum');

        $this->jsonApi('POST', '/api/v1/countries', $this->countryPayload(), ['Idempotency-Key' => 'key-1'])->assertCreated();
        $this->jsonApi('POST', '/api/v1/countries', $this->countryPayload(), ['Idempotency-Key' => 'key-1'])
            ->assertCreated()
            ->assertHeader('Idempotency-Replayed', 'true');

        $rows = $this->actionRows();
        $this->assertCount(2, $rows);
        $this->assertNull($rows[0]->metadata);
        $this->assertSame(['replayed' => true], $rows[1]->metadata);
        $this->assertDatabaseCount('countries', 1);
    }

    public function test_web_profile_update_records_success_action(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), ['name' => 'Nama Baru', 'email' => $user->email])
            ->assertRedirect(route('profile.edit'));

        $row = $this->actionRows()->sole();
        $this->assertSame('/profile', $row->route);
        $this->assertSame('PUT', $row->http_method);
        $this->assertSame(UserActivityLog::RESULT_SUCCESS, $row->result);
        $this->assertSame(UserActivityLog::CHANNEL_WEB, $row->channel);
        $this->assertNull($row->metadata);
    }

    public function test_web_validation_redirect_records_failed_action(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('profile.edit'))->put(route('profile.update'), ['name' => ''])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('name');

        $row = $this->actionRows()->sole();
        $this->assertSame(UserActivityLog::RESULT_FAILED, $row->result);
        $this->assertSame(302, $row->status_code);
    }

    public function test_web_validation_failure_as_json_records_failed_action(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->putJson(route('profile.update'), ['name' => ''])->assertStatus(422);

        $this->assertSame(UserActivityLog::RESULT_FAILED, $this->actionRows()->sole()->result);
    }

    public function test_web_forbidden_write_records_denied_action(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->putJson(route('profile.update'), ['name' => 'X', 'email' => $user->email])->assertForbidden();

        $row = UserActivityLog::query()->sole();
        $this->assertSame(UserActivityLog::CATEGORY_ACTION, $row->category);
        $this->assertSame(UserActivityLog::RESULT_DENIED, $row->result);
        $this->assertSame(403, $row->status_code);
    }

    public function test_locale_switch_by_logged_in_user_records_action(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('locale.switch', 'en'))->assertRedirect();

        $row = $this->actionRows()->sole();
        $this->assertSame('/locale/{locale}', $row->route);
        $this->assertSame(UserActivityLog::RESULT_SUCCESS, $row->result);
    }

    public function test_resend_verification_email_by_logged_in_user_records_action(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post(route('verification.resend'))->assertRedirect();

        $row = $this->actionRows()->sole();
        $this->assertSame('/email/resend', $row->route);
        $this->assertSame(UserActivityLog::RESULT_SUCCESS, $row->result);
    }

    public function test_api_two_factor_management_is_recorded_as_action(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $this->jsonApi('POST', '/api/v1/auth/two-factor/totp/setup');

        $row = $this->actionRows()->sole();
        $this->assertSame('/api/v1/auth/two-factor/totp/setup', $row->route);
    }

    public function test_api_auth_endpoints_record_no_action(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $this->jsonApi('POST', '/api/v1/auth/login', [
            'data' => ['type' => 'logins', 'attributes' => ['email' => $user->email, 'password' => 'secret123', 'device_name' => 'phpunit']],
        ])->assertOk();
        $this->withToken($user->createToken('phpunit')->plainTextToken)->deleteJson('/api/v1/auth/logout')->assertNoContent();
        $this->withToken($user->createToken('phpunit')->plainTextToken)->deleteJson('/api/v1/auth/logout-all')->assertNoContent();

        $this->assertCount(0, $this->actionRows());
        $this->assertDatabaseHas('user_activity_logs', ['category' => 'auth', 'activity' => 'auth.logout']);
    }

    public function test_web_auth_endpoints_record_no_action(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertRedirect();
        $this->post(route('logout'))->assertRedirect();

        $this->assertCount(0, $this->actionRows());
        $this->assertDatabaseHas('user_activity_logs', ['category' => 'auth', 'activity' => 'auth.logout']);
    }

    public function test_logger_storage_failure_does_not_change_response(): void
    {
        $this->captureLogChannels('urgent');
        $user = $this->userWithPermissions(self::COUNTRY_PERMISSIONS);
        $this->actingAs($user, 'sanctum');
        Schema::drop('user_activity_logs');

        $this->jsonApi('POST', '/api/v1/countries', $this->countryPayload())->assertCreated();

        $this->assertDatabaseCount('countries', 1);
        $this->assertLogged('urgent', 'error', '[UserActivityLogger] => RECORD');
    }

    public function test_unexpected_failure_in_middleware_does_not_change_response(): void
    {
        $this->captureLogChannels('urgent');
        $user = $this->userWithPermissions(self::COUNTRY_PERMISSIONS);
        $this->actingAs($user, 'sanctum');
        $this->mock(UserActivityLogger::class)->shouldReceive('record')->andThrow(new RuntimeException('boom'));

        $this->jsonApi('POST', '/api/v1/countries', $this->countryPayload())->assertCreated();

        $this->assertLogged('urgent', 'error', '[RecordWriteAction] => TERMINATE');
    }
}
