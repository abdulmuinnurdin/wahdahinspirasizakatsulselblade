<?php

namespace Tests\Feature\Http\Middleware;

use App\Http\Middleware\RecordDetailView;
use App\Http\Services\UserActivityLogger;
use App\Models\Amil\Amil;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Donatur\Donatur;
use App\Models\Mustahik\Mustahik;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\CapturesLogChannels;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** docs/prd/feature/09-audit-trail.md §17.1 `record`, §25 D-05: buka detail Amil/Donatur/Mustahik. */
class RecordDetailViewTest extends TestCase
{
    use CapturesLogChannels, GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'amil.view', 'amil.update',
        'donatur.view', 'donatur.update',
        'mustahik.view', 'mustahik.update',
    ];

    /** @return array<string, array{string}> */
    public static function detailKinds(): array
    {
        return ['amil' => ['amil'], 'donatur' => ['donatur'], 'mustahik' => ['mustahik']];
    }

    #[DataProvider('detailKinds')]
    public function test_web_detail_page_records_exactly_one_record_viewed_with_subject(string $kind): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $record = $this->record($kind);

        $this->actingAs($user)->get(route("{$kind}.show", [$kind => $record->encryptedRouteKey()]))->assertOk();

        $log = UserActivityLog::query()->where('category', 'record')->sole();
        $this->assertSame(RecordDetailView::ACTIVITY, $log->activity);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($record::class, $log->subject_type);
        $this->assertSame($record->id, (int) $log->subject_id);
        $this->assertSame('web', $log->channel);
        $this->assertSame(200, $log->status_code);
        $this->assertStringNotContainsString($record->encryptedRouteKey(), json_encode($log->getAttributes()));
        // Akses menu tetap tercatat sebagai baris terpisah.
        $this->assertDatabaseHas('user_activity_logs', ['category' => 'page_view', 'subject_id' => $record->id]);
    }

    #[DataProvider('detailKinds')]
    public function test_web_detail_page_and_its_api_data_call_count_as_one_view(string $kind): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $record = $this->record($kind);

        $this->actingAs($user)->get(route("{$kind}.show", [$kind => $record->encryptedRouteKey()]))->assertOk();
        // JS halaman memuat detail lewat API dengan cookie session (Sanctum TransientToken).
        $this->actingAs($user)->getJson("/api/v1/{$kind}s/{$record->id}", ['Accept' => self::MEDIA_TYPE])->assertOk();

        $this->assertSame(1, UserActivityLog::query()->where('activity', RecordDetailView::ACTIVITY)->count());
    }

    #[DataProvider('detailKinds')]
    public function test_api_show_for_token_client_records_record_viewed(string $kind): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $record = $this->record($kind);

        $this->actingAs($user, 'sanctum')->getJson("/api/v1/{$kind}s/{$record->id}", ['Accept' => self::MEDIA_TYPE])->assertOk();

        $log = UserActivityLog::query()->sole();
        $this->assertSame('record', $log->category);
        $this->assertSame(RecordDetailView::ACTIVITY, $log->activity);
        $this->assertSame($record::class, $log->subject_type);
        $this->assertSame($record->id, (int) $log->subject_id);
        $this->assertSame('api', $log->channel);
        $this->assertSame("/api/v1/{$kind}s/{{$kind}}", $log->route);
    }

    public function test_api_show_with_personal_access_token_records_record_viewed(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $donatur = $this->record('donatur');
        $token = $user->createToken('phpunit')->plainTextToken;

        $this->getJson("/api/v1/donaturs/{$donatur->id}", [
            'Accept' => self::MEDIA_TYPE,
            'Authorization' => 'Bearer '.$token,
        ])->assertOk();

        $this->assertDatabaseHas('user_activity_logs', [
            'user_id' => $user->id,
            'activity' => RecordDetailView::ACTIVITY,
            'subject_type' => Donatur::class,
            'subject_id' => $donatur->id,
        ]);
    }

    #[DataProvider('detailKinds')]
    public function test_lists_and_edit_page_record_no_record_viewed(string $kind): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $record = $this->record($kind);

        $this->actingAs($user)->get(route("{$kind}.index"))->assertOk();
        $this->actingAs($user)->get(route("{$kind}.edit", [$kind => $record->encryptedRouteKey()]))->assertOk();
        $this->actingAs($user, 'sanctum')->getJson("/api/v1/{$kind}s", ['Accept' => self::MEDIA_TYPE])->assertOk();

        $this->assertDatabaseMissing('user_activity_logs', ['category' => 'record']);
    }

    public function test_forbidden_detail_records_no_record_viewed(): void
    {
        Permission::firstOrCreate(['name' => 'donatur.view', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $donatur = $this->record('donatur');

        $this->actingAs($user)->get(route('donatur.show', ['donatur' => $donatur->encryptedRouteKey()]))->assertForbidden();
        $this->actingAs($user, 'sanctum')->getJson("/api/v1/donaturs/{$donatur->id}", ['Accept' => self::MEDIA_TYPE])->assertForbidden();

        $this->assertDatabaseMissing('user_activity_logs', ['category' => 'record']);
    }

    public function test_logger_storage_failure_does_not_change_detail_responses(): void
    {
        $this->captureLogChannels('urgent');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $mustahik = $this->record('mustahik');
        Schema::drop('user_activity_logs');

        $this->actingAs($user)->get(route('mustahik.show', ['mustahik' => $mustahik->encryptedRouteKey()]))->assertOk();
        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/mustahiks/{$mustahik->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('data.id', (string) $mustahik->id);

        $this->assertLogged('urgent', 'error', '[UserActivityLogger] => RECORD');
    }

    public function test_unexpected_failure_in_middleware_does_not_change_detail_response(): void
    {
        $this->captureLogChannels('urgent');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = $this->record('amil');
        $this->mock(UserActivityLogger::class)->shouldReceive('record')->andThrow(new RuntimeException('boom'));

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/amils/{$amil->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertOk();

        $this->assertLogged('urgent', 'error', '[RecordDetailView] => TERMINATE');
    }

    private function record(string $kind): Model
    {
        return match ($kind) {
            'amil' => Amil::factory()->create(),
            'donatur' => Donatur::factory()->forOutlet($this->createOutletWithOrganizationUnit())->create(),
            'mustahik' => Mustahik::factory()->forOutlet($this->createOutletWithOrganizationUnit())->create(),
        };
    }

    /** Outlet + Organization Unit outlet-nya, supaya user scope ALL bisa melihat datanya. */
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
