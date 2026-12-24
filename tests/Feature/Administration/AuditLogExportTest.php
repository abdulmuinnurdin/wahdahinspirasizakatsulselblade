<?php

namespace Tests\Feature\Administration;

use App\Exports\AuditLogExport;
use App\Exports\UserActivityLogExport;
use App\Http\Services\OrganizationUnitService;
use App\Models\AuditLog\AuditLog;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * Export Excel Audit Trail (docs/prd/issues/09-audit-trail/14-export-audit.md, FR-ACT-07,
 * §25 D-07): permission `audit-log.export`, rentang tanggal wajib maksimal 31 hari, scope unit
 * dan filter aktif sama dengan listing, tanpa data sensitif, dan setiap export dicatat sebagai
 * `audit.exported`.
 */
class AuditLogExportTest extends TestCase
{
    use BuildsRegionalScope, GrantsFullAccess, RefreshDatabase;

    private const RANGE = 'filter[date_from]=2026-12-01&filter[date_to]=2026-12-22';

    private const ACTIVITY_FILE = 'audit-activities_2026-12-01_2026-12-22.xlsx';

    private const CHANGES_FILE = 'audit-changes_2026-12-01_2026-12-22.xlsx';

    /** @var array<string, OrganizationUnit> */
    private array $units;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-22 10:00:00');
        // Batas rate limit diuji tersendiri di test_export_is_rate_limited_per_user.
        config(['rate-limit.audit_export.max_attempts' => 100]);
    }

    public function test_user_without_export_permission_is_forbidden_on_both_tabs(): void
    {
        Excel::fake();
        $user = $this->userWithPermissions(['audit-log.view']);

        $this->exportActivities($user)->assertForbidden();
        $this->exportChanges($user)->assertForbidden();

        $this->assertSame(0, UserActivityLog::query()->where('activity', 'audit.exported')->count());
    }

    public function test_page_shows_export_buttons_only_to_users_who_can_export(): void
    {
        $this->actingAs($this->userWithPermissions(['audit-log.view']))
            ->get(route('administration.audit-logs'))
            ->assertOk()
            ->assertDontSee('id="act-export"', false)
            ->assertDontSee('id="md-export"', false);

        $this->actingAs($this->userWithPermissions(['audit-log.view', 'audit-log.export']))
            ->get(route('administration.audit-logs'))
            ->assertOk()
            ->assertSee('id="act-export"', false)
            ->assertSee('id="md-export"', false)
            ->assertSee(route('administration.audit-logs.export.activities'), false)
            ->assertSee(route('administration.audit-logs.export.changes'), false);
    }

    public function test_export_without_date_range_is_rejected_with_indonesian_message(): void
    {
        Excel::fake();
        $user = $this->exporter('id');

        $message = 'Isi Dari Tanggal dan Sampai Tanggal sebelum export (maksimal 31 hari).';

        foreach (['', 'filter[search]=abc', 'filter[date_from]=2026-12-01'] as $query) {
            $this->exportActivities($user, $query)
                ->assertStatus(422)
                ->assertJsonValidationErrors(['filter.date_to' => $message]);
            $this->exportChanges($user, $query)
                ->assertStatus(422)
                ->assertJsonValidationErrors(['filter.date_to' => $message]);
        }

        $this->assertSame(0, UserActivityLog::query()->where('activity', 'audit.exported')->count());

    }

    public function test_export_wider_than_31_days_is_rejected_with_translated_message(): void
    {
        Excel::fake();
        $tooWide = 'filter[date_from]=2026-11-01&filter[date_to]=2026-12-02';

        $this->exportActivities($this->exporter('id'), $tooWide)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['filter.date_to' => 'Rentang tanggal export maksimal 31 hari.']);

        $this->exportChanges($this->exporter('en'), $tooWide)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['filter.date_to' => 'The export date range is at most 31 days.']);

    }

    public function test_export_of_exactly_31_days_is_allowed(): void
    {
        Excel::fake();
        $user = $this->exporter();
        $range = 'filter[date_from]=2026-11-01&filter[date_to]=2026-12-01';

        $this->exportActivities($user, $range)->assertOk();
        $this->exportChanges($user, $range)->assertOk();

        Excel::assertDownloaded('audit-activities_2026-11-01_2026-12-01.xlsx');
        Excel::assertDownloaded('audit-changes_2026-11-01_2026-12-01.xlsx');
    }

    /** §25 D-15: tautan trace mengosongkan tanggal di halaman; export dari keadaan itu tetap jalan. */
    public function test_trace_export_without_date_range_contains_only_that_trace_on_both_tabs(): void
    {
        Excel::fake();
        $traceId = '0d8a3b6e-7f21-4c55-9a0e-5b4c3d2e1f00';
        UserActivityLog::factory()->create(['activity' => 'trace.old', 'trace_id' => $traceId, 'created_at' => '2026-06-01 02:00:00']);
        UserActivityLog::factory()->create(['activity' => 'trace.other']);
        AuditLog::factory()->create(['event' => 'trace.old', 'trace_id' => $traceId, 'created_at' => '2026-06-01 02:00:00']);
        AuditLog::factory()->create(['event' => 'trace.other']);
        $user = $this->exporter();

        $this->exportActivities($user, 'filter[trace_id]='.$traceId)->assertOk();
        $this->exportChanges($user, 'filter[trace_id]='.$traceId)->assertOk();

        Excel::assertDownloaded("audit-activities_trace-{$traceId}.xlsx", function (UserActivityLogExport $export) {
            $this->assertSame(['trace.old'], $export->query()->pluck('activity')->all());

            return true;
        });
        Excel::assertDownloaded("audit-changes_trace-{$traceId}.xlsx", function (AuditLogExport $export) {
            $this->assertSame(['trace.old'], $export->query()->pluck('event')->all());

            return true;
        });
        $exports = UserActivityLog::query()->where('activity', 'audit.exported')->get();
        $this->assertCount(2, $exports);
        $this->assertSame([['trace_id'], ['trace_id']], $exports->pluck('metadata.filters')->all());
        $this->assertSame([1, 1], $exports->pluck('metadata.export_rows')->all());
    }

    public function test_trace_export_with_dates_keeps_the_range_rules(): void
    {
        Excel::fake();
        $trace = 'filter[trace_id]=0d8a3b6e-7f21-4c55-9a0e-5b4c3d2e1f00';
        $user = $this->exporter('id');

        $this->exportChanges($user, $trace.'&filter[date_from]=2026-12-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['filter.date_to' => 'Isi Dari Tanggal dan Sampai Tanggal sebelum export (maksimal 31 hari).']);
        $this->exportActivities($user, $trace.'&filter[date_to]=2026-12-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['filter.date_from']);
        $this->exportActivities($user, $trace.'&filter[date_from]=2026-11-01&filter[date_to]=2026-12-02')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['filter.date_to' => 'Rentang tanggal export maksimal 31 hari.']);

        $this->exportChanges($user, $trace.'&'.self::RANGE)->assertOk();
        Excel::assertDownloaded(self::CHANGES_FILE);
    }

    public function test_trace_export_with_invalid_trace_id_is_rejected(): void
    {
        Excel::fake();

        $this->exportChanges($this->exporter('id'), 'filter[trace_id]=not-a-uuid')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['filter.trace_id']);

        $this->assertSame(0, UserActivityLog::query()->where('activity', 'audit.exported')->count());
    }

    public function test_activity_export_follows_unit_scope_and_active_filters(): void
    {
        Excel::fake();
        $this->buildUnits();

        foreach ($this->units as $name => $unit) {
            UserActivityLog::factory()->create(['organization_unit_id' => $unit->id, 'activity' => "test.{$name}"]);
            UserActivityLog::factory()->create([
                'organization_unit_id' => $unit->id, 'activity' => "test.{$name}.denied", 'result' => UserActivityLog::RESULT_DENIED,
            ]);
        }
        UserActivityLog::factory()->create(['organization_unit_id' => $this->units['own']->id, 'activity' => 'test.old', 'created_at' => '2026-11-15 10:00:00']);

        $admin = $this->userWithProvinceScope($this->units['own'], ['audit-log.view', 'audit-log.export']);

        $this->exportActivities($admin)->assertOk();
        Excel::assertDownloaded(self::ACTIVITY_FILE, function (UserActivityLogExport $export) {
            $this->assertEqualsCanonicalizing(
                ['test.own', 'test.own.denied', 'test.child', 'test.child.denied'],
                $export->query()->pluck('activity')->all(),
            );

            return true;
        });

        $this->exportActivities($admin, self::RANGE.'&filter[result]=denied&filter[organization_unit_id]='.$this->units['child']->id)->assertOk();
        Excel::assertDownloaded(self::ACTIVITY_FILE, function (UserActivityLogExport $export) {
            $this->assertSame(['test.child.denied'], $export->query()->pluck('activity')->all());

            return true;
        });

        $this->exportActivities($admin, self::RANGE.'&filter[organization_unit_id]='.$this->units['parent']->id)->assertOk();
        Excel::assertDownloaded(self::ACTIVITY_FILE, function (UserActivityLogExport $export) {
            $this->assertSame([], $export->query()->pluck('activity')->all());

            return true;
        });
    }

    public function test_changes_export_follows_unit_scope_and_active_filters(): void
    {
        Excel::fake();
        $this->buildUnits();

        foreach ($this->units as $name => $unit) {
            AuditLog::factory()->create(['organization_unit_id' => $unit->id, 'event' => "test.{$name}.created"]);
            AuditLog::factory()->create(['organization_unit_id' => $unit->id, 'event' => "test.{$name}.updated"]);
        }
        AuditLog::factory()->create(['organization_unit_id' => null, 'event' => 'test.none.created']);

        $admin = $this->userWithProvinceScope($this->units['own'], ['audit-log.view', 'audit-log.export']);

        $this->exportChanges($admin)->assertOk();
        Excel::assertDownloaded(self::CHANGES_FILE, function (AuditLogExport $export) {
            $this->assertEqualsCanonicalizing(
                ['test.own.created', 'test.own.updated', 'test.child.created', 'test.child.updated'],
                $export->query()->where('event', 'like', 'test.%')->pluck('event')->all(),
            );

            return true;
        });

        $this->exportChanges($admin, self::RANGE.'&filter[event]=test.child.updated')->assertOk();
        Excel::assertDownloaded(self::CHANGES_FILE, function (AuditLogExport $export) {
            $this->assertSame(['test.child.updated'], $export->query()->pluck('event')->all());

            return true;
        });
    }

    public function test_archive_export_reads_only_archived_rows_within_unit_scope(): void
    {
        Excel::fake();
        $this->buildUnits();
        $old = '2025-11-10 10:00:00';
        $archiveRange = 'filter[source]=archive&filter[date_from]=2025-11-01&filter[date_to]=2025-11-30';

        foreach ($this->units as $name => $unit) {
            UserActivityLog::factory()->create(['organization_unit_id' => $unit->id, 'activity' => "archived.{$name}", 'created_at' => $old]);
            AuditLog::factory()->create(['organization_unit_id' => $unit->id, 'event' => "archived.{$name}", 'created_at' => $old]);
        }
        $this->artisan('audit:archive')->assertSuccessful();

        UserActivityLog::factory()->create(['organization_unit_id' => $this->units['own']->id, 'activity' => 'live.own']);
        AuditLog::factory()->create(['organization_unit_id' => $this->units['own']->id, 'event' => 'live.own']);

        $admin = $this->userWithProvinceScope($this->units['own'], ['audit-log.view', 'audit-log.export']);

        $this->exportActivities($admin, $archiveRange)->assertOk();
        Excel::assertDownloaded('audit-activities-archive_2025-11-01_2025-11-30.xlsx', function (UserActivityLogExport $export) {
            $this->assertEqualsCanonicalizing(['archived.own', 'archived.child'], $export->query()->pluck('activity')->all());

            return true;
        });

        $this->exportChanges($admin, $archiveRange)->assertOk();
        Excel::assertDownloaded('audit-changes-archive_2025-11-01_2025-11-30.xlsx', function (AuditLogExport $export) {
            $this->assertEqualsCanonicalizing(['archived.own', 'archived.child'], $export->query()->pluck('event')->all());

            return true;
        });

        // Tanpa source (data aktif), rentang yang sama tidak berisi apa pun karena barisnya sudah diarsip.
        $this->exportChanges($admin, 'filter[date_from]=2025-11-01&filter[date_to]=2025-11-30')->assertOk();
        Excel::assertDownloaded('audit-changes_2025-11-01_2025-11-30.xlsx', function (AuditLogExport $export) {
            $this->assertSame([], $export->query()->pluck('event')->all());

            return true;
        });

        $recorded = UserActivityLog::query()->where('activity', 'audit.exported')->oldest('id')->first();
        $this->assertSame(2, $recorded->metadata['export_rows']);
        $this->assertEqualsCanonicalizing(['source', 'date_from', 'date_to'], $recorded->metadata['filters']);
    }

    public function test_real_xlsx_file_is_downloaded_from_the_archive(): void
    {
        UserActivityLog::factory()->create(['activity' => 'archived.activity', 'created_at' => '2025-11-10 10:00:00']);
        AuditLog::factory()->create(['event' => 'archived.change', 'created_at' => '2025-11-10 10:00:00']);
        $this->artisan('audit:archive')->assertSuccessful();
        $user = $this->exporter();
        $range = 'filter[source]=archive&filter[date_from]=2025-11-01&filter[date_to]=2025-11-30';

        foreach (['activities' => $this->exportActivities($user, $range), 'changes' => $this->exportChanges($user, $range)] as $prefix => $response) {
            $response->assertOk();
            $this->assertStringContainsString("audit-{$prefix}-archive_2025-11-01_2025-11-30.xlsx", (string) $response->headers->get('Content-Disposition'));

            $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();
            $this->assertSame(2, $sheet->getHighestDataRow());
        }
    }

    public function test_archive_export_keeps_the_31_day_rule(): void
    {
        Excel::fake();

        $this->exportChanges($this->exporter('id'), 'filter[source]=archive&filter[date_from]=2025-10-01&filter[date_to]=2025-11-30')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['filter.date_to' => 'Rentang tanggal export maksimal 31 hari.']);
    }

    public function test_export_with_unknown_source_is_rejected(): void
    {
        Excel::fake();
        $user = $this->exporter('id');

        $this->exportActivities($user, self::RANGE.'&filter[source]=other')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['filter.source']);
        $this->exportChanges($user, self::RANGE.'&filter[source]=other')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['filter.source']);

        $this->assertSame(0, UserActivityLog::query()->where('activity', 'audit.exported')->count());
    }

    public function test_activity_rows_are_human_readable_and_never_contain_email_hash_or_metadata(): void
    {
        Excel::fake();
        $deleted = User::factory()->create(['name' => 'Budi Terhapus']);
        $deleted->delete();
        $emailHash = hash('sha256', 'secret@example.com');

        UserActivityLog::factory()->create([
            'user_id' => $deleted->id, 'user_name' => 'Budi Terhapus', 'menu_key' => 'donatur.index',
            'metadata' => ['reason_code' => 'secret-reason'],
        ]);
        UserActivityLog::factory()->system()->create(['activity' => 'system.job', 'category' => UserActivityLog::CATEGORY_ACTION]);
        UserActivityLog::factory()->failedLogin()->create(['email_hash' => $emailHash]);

        $this->exportActivities($this->exporter('id'))->assertOk();

        Excel::assertDownloaded(self::ACTIVITY_FILE, function (UserActivityLogExport $export) use ($emailHash) {
            $this->assertContains('User', $export->headings());
            $rows = $export->query()->get()->map(fn (UserActivityLog $log) => $export->map($log));
            $text = $rows->flatten()->implode("\n");

            $this->assertStringContainsString('Budi Terhapus (dihapus)', $text);
            $this->assertStringContainsString('Sistem', $text);
            $this->assertStringContainsString('Login gagal', $text);
            $this->assertStringContainsString('Membuka menu', $text);
            $this->assertStringNotContainsString($emailHash, $text);
            $this->assertStringNotContainsString('secret-reason', $text);
            $this->assertStringNotContainsString('secret@example.com', $text);

            return true;
        });
    }

    public function test_change_rows_show_field_changes_and_sensitive_notes_without_sensitive_values(): void
    {
        Excel::fake();
        $actor = User::factory()->create(['name' => 'Admin Satu']);

        AuditLog::factory()->create([
            'actor_id' => $actor->id, 'actor_name' => 'Admin Satu', 'auditable_type' => 'App\\Models\\Amil\\Amil', 'auditable_id' => 12,
            'event' => 'amil.updated', 'reason' => 'Koreksi data',
            'old_values' => ['name' => 'Lama', 'nik' => '7371000000000001', 'email' => 'lama@example.com', 'phone' => '081200000001'],
            'new_values' => ['name' => 'Baru', 'nik' => '7371000000000002', 'email' => 'baru@example.com', 'phone' => '081200000002'],
        ]);
        AuditLog::factory()->create(['actor_id' => null, 'actor_name' => null, 'event' => 'system.updated']);

        $this->exportChanges($this->exporter('id'))->assertOk();

        Excel::assertDownloaded(self::CHANGES_FILE, function (AuditLogExport $export) {
            $rows = $export->query()->get()->map(fn (AuditLog $log) => $export->map($log));
            $text = $rows->flatten()->implode("\n");

            $this->assertStringContainsString('name: Lama → Baru', $text);
            $this->assertStringContainsString('NIK pada ID 12 telah diubah oleh Admin Satu', $text);
            $this->assertStringContainsString('Email pada ID 12 telah diubah oleh Admin Satu', $text);
            $this->assertStringContainsString('Koreksi data', $text);
            $this->assertStringContainsString('Sistem', $text);

            foreach (['7371000000000001', '7371000000000002', 'lama@example.com', 'baru@example.com', '081200000001', '081200000002'] as $secret) {
                $this->assertStringNotContainsString($secret, $text);
            }

            return true;
        });
    }

    public function test_each_export_records_one_audit_exported_activity_with_row_count_and_filter_names(): void
    {
        Excel::fake();
        UserActivityLog::factory()->count(3)->create(['category' => UserActivityLog::CATEGORY_PAGE_VIEW]);
        UserActivityLog::factory()->create(['category' => UserActivityLog::CATEGORY_AUTH, 'activity' => 'auth.login']);
        AuditLog::factory()->count(2)->create(['event' => 'amil.updated']);
        $user = $this->exporter();

        $this->exportActivities($user, self::RANGE.'&filter[category]=page_view&filter[search]=donatur')->assertOk();

        $activityExport = UserActivityLog::query()->where('activity', 'audit.exported')->sole();
        $this->assertSame(UserActivityLog::CATEGORY_DOWNLOAD, $activityExport->category);
        $this->assertSame($user->id, $activityExport->user_id);
        $this->assertSame('/administration/audit-logs/export/activities', $activityExport->route);
        $this->assertSame(3, $activityExport->metadata['export_rows']);
        $this->assertEqualsCanonicalizing(['category', 'search', 'date_from', 'date_to'], $activityExport->metadata['filters']);
        $this->assertStringNotContainsString('donatur', json_encode($activityExport->metadata));

        $this->exportChanges($user, self::RANGE.'&filter[event]=amil.updated')->assertOk();

        $changesExport = UserActivityLog::query()->where('activity', 'audit.exported')->latest('id')->first();
        $this->assertSame(2, UserActivityLog::query()->where('activity', 'audit.exported')->count());
        $this->assertSame('/administration/audit-logs/export/changes', $changesExport->route);
        $this->assertSame(2, $changesExport->metadata['export_rows']);
        $this->assertEqualsCanonicalizing(['event', 'date_from', 'date_to'], $changesExport->metadata['filters']);
    }

    public function test_real_xlsx_file_is_downloaded_for_both_tabs(): void
    {
        UserActivityLog::factory()->create(['user_agent' => '=HYPERLINK("http://evil.test")']);
        AuditLog::factory()->create(['new_values' => ['name' => '=1+1']]);
        $user = $this->exporter();

        $activities = $this->exportActivities($user)->assertOk();
        $this->assertStringContainsString(self::ACTIVITY_FILE, (string) $activities->headers->get('Content-Disposition'));
        $this->assertStringContainsString('spreadsheetml', (string) $activities->headers->get('Content-Type'));

        // Isi dari client yang diawali "=" ditulis sebagai teks, bukan formula (CSV/formula injection).
        $sheet = IOFactory::load($activities->baseResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame('Perangkat', $sheet->getCell('J1')->getValue());
        $this->assertSame('=HYPERLINK("http://evil.test")', $sheet->getCell('J2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('J2')->getDataType());

        $changes = $this->exportChanges($user)->assertOk();
        $this->assertStringContainsString(self::CHANGES_FILE, (string) $changes->headers->get('Content-Disposition'));
    }

    public function test_export_is_rate_limited_per_user(): void
    {
        Excel::fake();
        config(['rate-limit.audit_export.max_attempts' => 2]);
        $user = $this->exporter();

        $this->exportActivities($user)->assertOk();
        $this->exportChanges($user)->assertOk();
        $this->exportActivities($user)->assertStatus(429);
    }

    private function exporter(string $language = 'id'): User
    {
        $user = $this->userWithPermissions(['audit-log.view', 'audit-log.export']);
        $user->update(['language' => $language]);

        return $user;
    }

    private function exportActivities(User $user, string $query = self::RANGE): TestResponse
    {
        return $this->actingAs($user)->getJson(route('administration.audit-logs.export.activities').'?'.$query);
    }

    private function exportChanges(User $user, string $query = self::RANGE): TestResponse
    {
        return $this->actingAs($user)->getJson(route('administration.audit-logs.export.changes').'?'.$query);
    }

    private function buildUnits(): void
    {
        $service = app(OrganizationUnitService::class);
        $country = Country::factory()->create();

        $countryUnit = $service->create(['unit_type' => OrganizationUnit::TYPE_COUNTRY, 'name' => 'Negara', 'country_id' => $country->id]);
        $provinceUnit = $service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE, 'name' => 'Provinsi A', 'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create(['country_id' => $country->id])->id,
        ]);
        $siblingUnit = $service->create([
            'unit_type' => OrganizationUnit::TYPE_PROVINCE, 'name' => 'Provinsi B', 'parent_id' => $countryUnit->id,
            'province_id' => Province::factory()->create(['country_id' => $country->id])->id,
        ]);
        $childUnit = $service->create([
            'unit_type' => OrganizationUnit::TYPE_CITY, 'name' => 'Kota A', 'parent_id' => $provinceUnit->id,
            'city_id' => City::factory()->create(['province_id' => $provinceUnit->province_id])->id,
        ]);

        $this->units = ['parent' => $countryUnit, 'own' => $provinceUnit, 'sibling' => $siblingUnit, 'child' => $childUnit];
    }
}
