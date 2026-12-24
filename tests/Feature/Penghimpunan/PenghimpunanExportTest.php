<?php

namespace Tests\Feature\Penghimpunan;

use App\Exports\DonationTransactionExport;
use App\Exports\PickupScheduleExport;
use App\Exports\ZiscoContainerExport;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use App\Models\ZiscoContainer\ZiscoContainer;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/** Export Excel List/History Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md §15 CR-E-01..05). */
class PenghimpunanExportTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    private const EXPORTER = [
        'donation-transaction.view', 'donation-transaction.export', 'zisco-container.view', 'pickup-schedule.view',
    ];

    private User $exporter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->buildPenghimpunanUnits();
        $this->exporter = $this->unitUser($this->units['outletA'], self::EXPORTER);
    }

    private function transactionIn(string $unitKey, array $attributes = []): DonationTransaction
    {
        return DonationTransaction::factory()->create([
            'organization_unit_id' => $this->units[$unitKey]->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT)->id,
            'payment_method_id' => $this->cashMethod()->id,
            ...$attributes,
        ]);
    }

    private function containerIn(string $unitKey, array $attributes = []): ZiscoContainer
    {
        return ZiscoContainer::factory()->create([
            'organization_unit_id' => $this->units[$unitKey]->id,
            'donatur_id' => $this->donaturIn($unitKey === 'outletB' ? 1 : 0)->id,
            ...$attributes,
        ]);
    }

    private function export(string $route, string $query = '', ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->exporter)->get(route($route).($query !== '' ? '?'.$query : ''));
    }

    /** @return list<int> */
    private function exportedIds(string $exportClass, string $fileName): array
    {
        $ids = null;

        Excel::assertDownloaded($fileName, function ($export) use ($exportClass, &$ids) {
            $this->assertInstanceOf($exportClass, $export);
            $ids = $export->query()->pluck('id')->all();

            return true;
        });

        return $ids;
    }

    /* ---------- Akses ---------- */

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('penghimpunan.export.transactions'))->assertRedirect(route('login'));
    }

    public function test_view_permission_alone_cannot_export(): void
    {
        Excel::fake();
        $viewer = $this->unitUser($this->units['outletA'], ['donation-transaction.view', 'zisco-container.view', 'pickup-schedule.view']);

        $this->export('penghimpunan.export.transactions', user: $viewer)->assertForbidden();
        $this->export('penghimpunan.export.pundi', user: $viewer)->assertForbidden();
        $this->export('penghimpunan.export.pickup-schedules', user: $viewer)->assertForbidden();
    }

    public function test_export_permission_without_list_view_permission_is_forbidden(): void
    {
        Excel::fake();
        $user = $this->unitUser($this->units['outletA'], ['donation-transaction.view', 'donation-transaction.export']);

        $this->export('penghimpunan.export.transactions', user: $user)->assertOk();
        $this->export('penghimpunan.export.kotak-amal', user: $user)->assertForbidden();
        $this->export('penghimpunan.export.pickup-schedules', user: $user)->assertForbidden();
    }

    public function test_exports_are_rate_limited_per_user(): void
    {
        Excel::fake();
        config(['rate-limit.penghimpunan_export.max_attempts' => 2]);

        $this->export('penghimpunan.export.transactions')->assertOk();
        $this->export('penghimpunan.export.pundi')->assertOk();
        $this->export('penghimpunan.export.transactions')->assertStatus(429);
    }

    /* ---------- Transaksi ---------- */

    public function test_transaction_export_only_contains_rows_in_viewer_scope(): void
    {
        Excel::fake();
        $own = $this->transactionIn('outletA');
        $this->transactionIn('outletB');

        $this->export('penghimpunan.export.transactions', 'filter[source]=program')->assertOk();

        $this->assertSame([$own->id], $this->exportedIds(DonationTransactionExport::class, 'transaksi-penghimpunan_2026-12-22.xlsx'));
    }

    public function test_province_viewer_exports_descendant_units(): void
    {
        Excel::fake();
        $province = $this->unitUser($this->units['province'], ['donation-transaction.view', 'donation-transaction.export']);
        $a = $this->transactionIn('outletA');
        $b = $this->transactionIn('outletB');

        $this->export('penghimpunan.export.transactions', user: $province)->assertOk();

        $this->assertEqualsCanonicalizing([$a->id, $b->id], $this->exportedIds(DonationTransactionExport::class, 'transaksi-penghimpunan_2026-12-22.xlsx'));
    }

    public function test_transaction_export_follows_active_page_filters(): void
    {
        Excel::fake();
        $inRange = $this->transactionIn('outletA', ['received_date' => '2026-12-10']);
        $this->transactionIn('outletA', ['received_date' => '2026-11-01']);
        $this->transactionIn('outletA', ['received_date' => '2026-12-11', 'status' => DonationTransaction::STATUS_CANCELLED]);

        $this->export('penghimpunan.export.transactions', 'filter[date_from]=2026-12-01&filter[date_to]=2026-12-31&filter[status]=success')
            ->assertOk();

        $this->assertSame([$inRange->id], $this->exportedIds(DonationTransactionExport::class, 'transaksi-penghimpunan_2026-12-22.xlsx'));
    }

    public function test_donatur_history_export_is_limited_to_that_donatur(): void
    {
        Excel::fake();
        $donatur = $this->donaturIn(0);
        $mine = $this->transactionIn('outletA', ['donatur_id' => $donatur->id]);
        $this->transactionIn('outletA');

        $this->export('penghimpunan.export.transactions', 'filter[donatur_id]='.$donatur->id)->assertOk();

        $this->assertSame([$mine->id], $this->exportedIds(DonationTransactionExport::class, 'transaksi-penghimpunan_2026-12-22.xlsx'));
        $this->assertSame('donatur.index', UserActivityLog::query()->where('activity', 'penghimpunan.exported')->sole()->menu_key);
    }

    public function test_container_history_export_is_logged_under_the_container_menu(): void
    {
        Excel::fake();
        $box = $this->containerIn('outletA', ['type' => ZiscoContainer::TYPE_KOTAK_AMAL]);
        $fromBox = $this->transactionIn('outletA', ['zisco_container_id' => $box->id, 'source' => DonationTransaction::SOURCE_ZISCO]);
        $this->transactionIn('outletA');

        $this->export('penghimpunan.export.transactions', 'filter[zisco_container_id]='.$box->id)->assertOk();

        $this->assertSame([$fromBox->id], $this->exportedIds(DonationTransactionExport::class, 'transaksi-penghimpunan_2026-12-22.xlsx'));
        $this->assertSame('penghimpunan.kotak-amal.index', UserActivityLog::query()->where('activity', 'penghimpunan.exported')->sole()->menu_key);
    }

    public function test_transaction_export_records_one_download_activity_with_row_count_and_filter_names_only(): void
    {
        Excel::fake();
        $donatur = $this->donaturIn(0);
        $donatur->update(['name' => 'Rahasia Hamzah']);
        $this->transactionIn('outletA', ['donatur_id' => $donatur->id]);
        $this->transactionIn('outletA', ['donatur_id' => $donatur->id]);
        $this->transactionIn('outletA');

        $this->export('penghimpunan.export.transactions', 'filter[source]=program&filter[search]=rahasia')->assertOk();

        $log = UserActivityLog::query()->where('activity', 'penghimpunan.exported')->sole();
        $this->assertSame(UserActivityLog::CATEGORY_DOWNLOAD, $log->category);
        $this->assertSame($this->exporter->id, $log->user_id);
        $this->assertSame('penghimpunan.program-transactions.index', $log->menu_key);
        $this->assertSame(2, $log->metadata['export_rows']);
        $this->assertEqualsCanonicalizing(['source', 'search'], $log->metadata['filters']);
        $this->assertStringNotContainsString('rahasia', json_encode($log->metadata));
        $this->assertSame(0, UserActivityLog::query()->where('category', UserActivityLog::CATEGORY_PAGE_VIEW)->count());
    }

    public function test_transaction_row_keeps_amount_numeric_and_marks_anonymous_donors(): void
    {
        $transaction = $this->transactionIn('outletA', ['amount' => '150000.50', 'is_anonymous' => true]);
        $export = new DonationTransactionExport($this->exporter, []);

        $row = $export->map($export->query()->sole());
        $headings = $export->headings();

        $this->assertSame($transaction->transaction_number, $row[0]);
        $this->assertSame(150000.5, $row[array_search(__('penghimpunan.exports.amount'), $headings, true)]);
        $this->assertSame(__('penghimpunan.exports.yes'), $row[array_search(__('penghimpunan.exports.anonymous'), $headings, true)]);
        $this->assertSame(__('penghimpunan.program_transactions.status_success'), $row[array_search(__('penghimpunan.exports.status'), $headings, true)]);
    }

    public function test_real_xlsx_file_is_downloaded_with_formula_text_kept_as_text(): void
    {
        $this->transactionIn('outletA', ['notes' => '=HYPERLINK("http://evil")']);

        $response = $this->export('penghimpunan.export.transactions')->assertOk();

        $this->assertStringContainsString('transaksi-penghimpunan_2026-12-22.xlsx', $response->headers->get('Content-Disposition'));
        $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();
        $notes = $sheet->getCell([21, 2]);
        $this->assertSame('=HYPERLINK("http://evil")', $notes->getValue());
        $this->assertSame(DataType::TYPE_STRING, $notes->getDataType());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell([15, 2])->getDataType());
    }

    /* ---------- Pundi / Kotak ---------- */

    public function test_container_export_is_locked_to_its_type_and_viewer_scope(): void
    {
        Excel::fake();
        $pundi = $this->containerIn('outletA');
        $this->containerIn('outletA', ['type' => ZiscoContainer::TYPE_KOTAK_AMAL]);
        $this->containerIn('outletB');

        // filter[type] dari query string diabaikan: jenis dikunci oleh route.
        $this->export('penghimpunan.export.pundi', 'filter[type]=kotak_amal')->assertOk();

        $this->assertSame([$pundi->id], $this->exportedIds(ZiscoContainerExport::class, 'pundi_2026-12-22.xlsx'));
        $log = UserActivityLog::query()->where('activity', 'penghimpunan.exported')->sole();
        $this->assertSame('penghimpunan.pundi.index', $log->menu_key);
        $this->assertSame(['type'], $log->metadata['filters']);
    }

    public function test_kotak_amal_export_follows_status_filter_and_includes_total_collected(): void
    {
        Excel::fake();
        $active = $this->containerIn('outletA', ['type' => ZiscoContainer::TYPE_KOTAK_AMAL]);
        $this->containerIn('outletA', ['type' => ZiscoContainer::TYPE_KOTAK_AMAL, 'status' => ZiscoContainer::STATUS_WITHDRAWN]);
        $this->transactionIn('outletA', ['zisco_container_id' => $active->id, 'source' => DonationTransaction::SOURCE_ZISCO, 'amount' => 75000]);

        $this->export('penghimpunan.export.kotak-amal', 'filter[status]=active')->assertOk();

        $this->assertSame([$active->id], $this->exportedIds(ZiscoContainerExport::class, 'kotak-amal_2026-12-22.xlsx'));
        $export = new ZiscoContainerExport($this->exporter, ['type' => ZiscoContainer::TYPE_KOTAK_AMAL, 'status' => 'active']);
        $row = $export->map($export->query()->sole());
        $this->assertSame(75000.0, end($row));
        $this->assertSame(__('penghimpunan.zisco.kotak_amal.entity'), $row[1]);
    }

    /* ---------- Jadwal Penjemputan ---------- */

    public function test_schedule_export_follows_scope_and_filters(): void
    {
        Excel::fake();
        $overdue = PickupSchedule::factory()->overdue()->create(['zisco_container_id' => $this->containerIn('outletA')->id]);
        PickupSchedule::factory()->create(['zisco_container_id' => $this->containerIn('outletA')->id]);
        PickupSchedule::factory()->overdue()->create(['zisco_container_id' => $this->containerIn('outletB')->id]);

        $this->export('penghimpunan.export.pickup-schedules', 'filter[status]=overdue')->assertOk();

        $this->assertSame([$overdue->id], $this->exportedIds(PickupScheduleExport::class, 'jadwal-penjemputan_2026-12-22.xlsx'));
        $this->assertSame('penghimpunan.pickup-schedules.index', UserActivityLog::query()->where('activity', 'penghimpunan.exported')->sole()->menu_key);
    }

    public function test_schedule_row_shows_overdue_status_and_translated_system_reason(): void
    {
        PickupSchedule::factory()->overdue()->create(['zisco_container_id' => $this->containerIn('outletA')->id]);
        PickupSchedule::factory()->postponed()->create([
            'zisco_container_id' => $this->containerIn('outletA')->id,
            'postponed_reason' => PickupSchedule::SYSTEM_REASONS[ZiscoContainer::STATUS_WITHDRAWN],
        ]);
        $export = new PickupScheduleExport($this->exporter, []);

        [$overdueRow, $postponedRow] = $export->query()->get()->map(fn ($schedule) => $export->map($schedule))->all();

        $this->assertSame(__('penghimpunan.pickup_schedules.status_overdue'), $overdueRow[7]);
        $this->assertSame(__('penghimpunan.pickup_schedules.status_postponed'), $postponedRow[7]);
        $this->assertSame(__(PickupSchedule::SYSTEM_REASONS[ZiscoContainer::STATUS_WITHDRAWN]), $postponedRow[10]);
    }

    /* ---------- Tombol di halaman ---------- */

    /** @return array<string, string> label halaman => URL */
    private function exportPages(): array
    {
        $pundi = $this->containerIn('outletA');

        return [
            'program' => route('penghimpunan.program-transactions.index'),
            'pundi list' => route('penghimpunan.pundi.index'),
            'kotak list' => route('penghimpunan.kotak-amal.index'),
            'schedules' => route('penghimpunan.pickup-schedules.index'),
            'pundi history' => route('penghimpunan.pundi.show', ['ziscoContainer' => $pundi->encryptedRouteKey()]),
            'donatur history' => route('donatur.show', ['donatur' => $pundi->donatur->encryptedRouteKey()]),
        ];
    }

    public function test_export_button_is_shown_on_every_export_page_for_exporters(): void
    {
        $user = $this->unitUser($this->units['outletA'], [...self::EXPORTER, 'donatur.view']);
        $expected = [
            'program' => route('penghimpunan.export.transactions'),
            'pundi list' => route('penghimpunan.export.pundi'),
            'kotak list' => route('penghimpunan.export.kotak-amal'),
            'schedules' => route('penghimpunan.export.pickup-schedules'),
            'pundi history' => route('penghimpunan.export.transactions'),
            'donatur history' => route('penghimpunan.export.transactions'),
        ];

        foreach ($this->exportPages() as $page => $url) {
            $this->actingAs($user)->get($url)->assertOk()
                ->assertSee('fa-file-excel-o', false)
                ->assertSee('data-url="'.$expected[$page].'"', false);
        }
    }

    public function test_export_button_is_hidden_without_export_permission(): void
    {
        $viewer = $this->unitUser($this->units['outletA'], [
            'donation-transaction.view', 'zisco-container.view', 'pickup-schedule.view', 'donatur.view',
        ]);

        foreach ($this->exportPages() as $url) {
            $this->actingAs($viewer)->get($url)->assertOk()->assertDontSee('fa-file-excel-o', false);
        }
    }

    public function test_verification_queue_has_no_export_button(): void
    {
        $user = $this->unitUser($this->units['outletA'], [...self::EXPORTER, 'donation-transaction.verify']);

        $this->actingAs($user)->get(route('penghimpunan.verifications.index'))->assertOk()
            ->assertDontSee('fa-file-excel-o', false);
    }
}
