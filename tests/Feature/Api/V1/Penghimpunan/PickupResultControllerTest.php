<?php

namespace Tests\Feature\Api\V1\Penghimpunan;

use App\Http\Services\DonationTransactionCampaignDonationSource;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AuditLog\AuditLog;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/**
 * Catat hasil Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-05/11,
 * BR-PHM-10/14/15/16, §12 bagian hasil penjemputan dan Kotak Amal).
 */
class PickupResultControllerTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const COLLECTOR_PERMISSIONS = ['pickup-schedule.view', 'pickup-schedule.record', 'donation-transaction.view'];

    private const ADMIN_PERMISSIONS = ['pickup-schedule.view', 'pickup-schedule.record-on-behalf', 'donation-transaction.view'];

    private User $collector;

    private Amil $collectorAmil;

    private int $keySequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));
        $this->buildPenghimpunanUnits();
        $this->cashMethod();

        $this->collector = $this->unitUser($this->units['outletA'], self::COLLECTOR_PERMISSIONS);
        $this->collectorAmil = $this->collector->amil;
    }

    private function headers(?string $key = null): array
    {
        return [
            'Content-Type' => self::MEDIA_TYPE,
            'Accept' => self::MEDIA_TYPE,
            'Idempotency-Key' => $key ?? 'result-'.(++$this->keySequence),
        ];
    }

    private function container(array $attributes = [], ?OrganizationUnit $unit = null): ZiscoContainer
    {
        return ZiscoContainer::factory()->create([
            'organization_unit_id' => ($unit ?? $this->units['outletA'])->id,
            'donatur_id' => $this->donaturIn(0)->id,
            'pickup_interval_days' => 30,
            ...$attributes,
        ]);
    }

    private function schedule(ZiscoContainer $container, ?int $amilId = -1, array $attributes = []): PickupSchedule
    {
        return PickupSchedule::factory()->create([
            'zisco_container_id' => $container->id,
            'scheduled_date' => '2026-12-21',
            'amil_id' => $amilId === -1 ? $this->collectorAmil->id : $amilId,
            ...$attributes,
        ]);
    }

    private function body(array $attributes): array
    {
        return ['data' => ['type' => 'pickup-results', 'attributes' => $attributes]];
    }

    private function record(PickupSchedule $schedule, array $attributes, ?User $user = null, ?string $key = null): TestResponse
    {
        return $this->actingAs($user ?? $this->collector, 'sanctum')
            ->postJson("/api/v1/pickup-schedules/{$schedule->id}/result", $this->body($attributes), $this->headers($key));
    }

    private function amilIn(OrganizationUnit $unit): Amil
    {
        $amil = Amil::factory()->create(['user_id' => User::factory()->create()->id]);
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        AmilAssignment::factory()->create(['organization_member_id' => $member->id, 'organization_unit_id' => $unit->id]);

        return $amil;
    }

    public function test_pundi_result_above_zero_completes_schedule_creates_zisco_transaction_and_next_schedule(): void
    {
        $container = $this->container();
        $schedule = $this->schedule($container);

        $response = $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => 150000, 'collected_date' => '2026-12-22'])
            ->assertOk()
            ->assertJsonPath('data.type', 'pickup-schedules')
            ->assertJsonPath('data.attributes.status', 'completed')
            ->assertJsonPath('data.attributes.collected_amount', '150000.00');

        $transaction = DonationTransaction::query()->sole();
        $this->assertSame(DonationTransaction::SOURCE_ZISCO, $transaction->source);
        $this->assertMatchesRegularExpression('/^TRX-202612-\d{6}$/', $transaction->transaction_number);
        $this->assertSame($container->organization_unit_id, $transaction->organization_unit_id);
        $this->assertSame($container->donatur_id, $transaction->donatur_id);
        $this->assertSame($container->id, $transaction->zisco_container_id);
        $this->assertSame($schedule->id, $transaction->pickup_schedule_id);
        $this->assertSame($this->fundType(DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED)->id, $transaction->donatur_category_id);
        $this->assertSame($this->cashMethod()->id, $transaction->payment_method_id);
        $this->assertNull($transaction->campaign_id);
        $this->assertNull($transaction->receiving_account_id);
        $this->assertSame('150000.00', (string) $transaction->amount);
        $this->assertSame('2026-12-22', $transaction->received_date->toDateString());
        $this->assertSame($this->collector->id, $transaction->recorded_by);
        $this->assertSame(DonationTransaction::STATUS_SUCCESS, $transaction->status);
        $this->assertNull($transaction->verified_at);

        $schedule->refresh();
        $this->assertSame(PickupSchedule::STATUS_COMPLETED, $schedule->status);
        $this->assertSame($transaction->id, $schedule->donation_transaction_id);
        $this->assertSame($this->collectorAmil->id, $schedule->collected_by_amil_id);
        $this->assertNotNull($schedule->completed_at);

        // BR-PHM-10: jadwal otomatis berikutnya = tanggal selesai + periode.
        $next = PickupSchedule::query()->open()->where('zisco_container_id', $container->id)->sole();
        $this->assertSame('2027-01-21', $next->scheduled_date->toDateString());
        $this->assertSame(PickupSchedule::ORIGIN_AUTO, $next->origin);

        $response->assertJsonPath('meta.donation_transaction_id', (string) $transaction->id)
            ->assertJsonPath('meta.next_pickup_schedule_id', (string) $next->id);
        $this->assertContains('donation-transactions', array_column($response->json('included'), 'type'));

        $this->assertTrue(AuditLog::query()->where('event', 'donation_transaction.created')->where('auditable_id', $transaction->id)->exists());
        $this->assertTrue(AuditLog::query()->where('event', 'pickup_schedule.completed')->where('auditable_id', $schedule->id)
            ->where('organization_unit_id', $container->organization_unit_id)->exists());

        $this->recordApiExample('v1', 'Pickup Schedules', 'Record Pickup Result', 'POST', '/api/v1/pickup-schedules/{id}/result', $response,
            $this->body(['outcome' => 'completed', 'collected_amount' => 150000, 'collected_date' => '2026-12-22']));
    }

    public function test_zisco_transaction_appears_in_transaction_list_and_donatur_history_for_pundi(): void
    {
        $container = $this->container();
        $this->record($this->schedule($container), ['outcome' => 'completed', 'collected_amount' => 150000])->assertOk();

        $this->actingAs($this->collector, 'sanctum')
            ->getJson('/api/v1/donation-transactions?filter[source]=zisco', ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.source', 'zisco')
            ->assertJsonPath('data.0.relationships.zisco-container.data.id', (string) $container->id);

        $this->actingAs($this->collector, 'sanctum')
            ->getJson('/api/v1/donation-transactions?filter[donatur_id]='.$container->donatur_id, ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_kotak_amal_transaction_has_no_donatur_and_no_category_auto_add(): void
    {
        $container = $this->container(['type' => ZiscoContainer::TYPE_KOTAK_AMAL]);
        $categoriesBefore = $container->donatur->categories()->pluck('donatur_categories.id')->all();

        $this->record($this->schedule($container), ['outcome' => 'completed', 'collected_amount' => 75000])->assertOk();

        $transaction = DonationTransaction::query()->sole();
        $this->assertNull($transaction->donatur_id);
        $this->assertSame($container->id, $transaction->zisco_container_id);
        $this->assertSame($categoriesBefore, $container->donatur->categories()->pluck('donatur_categories.id')->all());

        // Tidak tampil di History Donatur tempat penitipan (BR-PHM-16).
        $this->actingAs($this->collector, 'sanctum')
            ->getJson('/api/v1/donation-transactions?filter[donatur_id]='.$container->donatur_id, ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_zero_result_completes_schedule_without_transaction(): void
    {
        $container = $this->container();
        $schedule = $this->schedule($container);

        $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => 0])
            ->assertOk()
            ->assertJsonPath('meta.donation_transaction_id', null);

        $this->assertSame(0, DonationTransaction::query()->count());
        $schedule->refresh();
        $this->assertSame(PickupSchedule::STATUS_COMPLETED, $schedule->status);
        $this->assertNull($schedule->donation_transaction_id);
        $this->assertSame('0.00', (string) $schedule->collected_amount);
        $this->assertSame('2027-01-21', PickupSchedule::query()->open()->where('zisco_container_id', $container->id)->sole()->scheduled_date->toDateString());
    }

    public function test_backdated_pickup_date_drives_received_date_and_next_schedule(): void
    {
        $container = $this->container(['pickup_interval_days' => 14]);
        $schedule = $this->schedule($container);

        $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => 20000, 'collected_date' => '2026-12-18'])->assertOk();

        $this->assertSame('2026-12-18', DonationTransaction::query()->sole()->received_date->toDateString());
        $this->assertSame('2026-12-18', $schedule->refresh()->completed_at->timezone(config('api-format.timezone'))->toDateString());
        $this->assertSame('2027-01-01', PickupSchedule::query()->open()->where('zisco_container_id', $container->id)->sole()->scheduled_date->toDateString());
    }

    public function test_postponed_result_closes_schedule_and_creates_manual_schedule_with_same_collector(): void
    {
        $container = $this->container();
        $schedule = $this->schedule($container);

        $response = $this->record($schedule, ['outcome' => 'postponed', 'postponed_reason' => 'Toko tutup', 'rescheduled_date' => '2026-12-24'])
            ->assertOk()
            ->assertJsonPath('data.attributes.status', 'postponed')
            ->assertJsonPath('data.attributes.postponed_reason', 'Toko tutup');

        $schedule->refresh();
        $new = PickupSchedule::query()->open()->where('zisco_container_id', $container->id)->sole();
        $this->assertSame(PickupSchedule::STATUS_POSTPONED, $schedule->status);
        $this->assertSame($new->id, $schedule->rescheduled_schedule_id);
        $this->assertNull($schedule->completed_at);
        $this->assertSame(PickupSchedule::ORIGIN_MANUAL, $new->origin);
        $this->assertSame('2026-12-24', $new->scheduled_date->toDateString());
        $this->assertSame($this->collectorAmil->id, $new->amil_id);
        $this->assertSame(0, DonationTransaction::query()->count());
        $response->assertJsonPath('meta.next_pickup_schedule_id', (string) $new->id);
        $this->assertTrue(AuditLog::query()->where('event', 'pickup_schedule.postponed')->where('auditable_id', $schedule->id)->exists());
    }

    public function test_retry_with_same_idempotency_key_produces_one_transaction(): void
    {
        $schedule = $this->schedule($this->container());
        $attributes = ['outcome' => 'completed', 'collected_amount' => 150000];

        $first = $this->record($schedule, $attributes, key: 'same-key')->assertOk();
        $second = $this->record($schedule, $attributes, key: 'same-key')->assertOk()->assertHeader('Idempotency-Replayed', 'true');

        $this->assertSame($first->json('meta.donation_transaction_id'), $second->json('meta.donation_transaction_id'));
        $this->assertSame(1, DonationTransaction::query()->count());
        $this->assertSame(1, PickupSchedule::query()->open()->count());
    }

    public function test_schedule_can_only_be_completed_once(): void
    {
        $schedule = $this->schedule($this->container());

        $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => 150000])->assertOk();
        $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => 150000])->assertStatus(409);
        $this->record($schedule, ['outcome' => 'postponed', 'postponed_reason' => 'x', 'rescheduled_date' => '2026-12-24'])->assertStatus(409);

        $this->assertSame(1, DonationTransaction::query()->count());
    }

    public function test_collector_from_unit_below_records_own_schedule_outside_own_scope(): void
    {
        // Pundi milik Wilayah (provinsi), petugas Gerai di bawahnya dengan scope LOCAL Gerai.
        $container = $this->container(unit: $this->units['province']);
        $schedule = $this->schedule($container);

        $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => 10000])->assertOk();

        $this->assertSame($this->units['province']->id, DonationTransaction::query()->sole()->organization_unit_id);
    }

    public function test_user_without_record_permission_or_not_the_collector_is_forbidden(): void
    {
        $schedule = $this->schedule($this->container());
        $viewer = $this->unitUser($this->units['outletA'], ['pickup-schedule.view']);
        $otherCollector = $this->unitUser($this->units['outletA'], self::COLLECTOR_PERMISSIONS);
        $attributes = ['outcome' => 'completed', 'collected_amount' => 1000];

        $this->record($schedule, $attributes, $viewer)->assertForbidden();
        $this->record($schedule, $attributes, $otherCollector)->assertForbidden();
        $this->assertSame(PickupSchedule::STATUS_SCHEDULED, $schedule->refresh()->status);
    }

    public function test_admin_records_on_behalf_of_collector_within_scope(): void
    {
        $admin = $this->unitUser($this->units['outletA'], self::ADMIN_PERMISSIONS, withAssignment: false);
        $schedule = $this->schedule($this->container());

        $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => 50000], $admin)->assertOk();

        $transaction = DonationTransaction::query()->sole();
        $this->assertSame($admin->id, $transaction->recorded_by);
        $this->assertSame($this->collectorAmil->id, $schedule->refresh()->collected_by_amil_id);
    }

    public function test_on_behalf_admin_can_list_collectors_but_collector_cannot(): void
    {
        $admin = $this->unitUser($this->units['outletA'], self::ADMIN_PERMISSIONS, withAssignment: false);
        $schedule = $this->schedule($this->container(), null);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/pickup-schedules/collector-options?filter[pickup_schedule_ids]='.$schedule->id, ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('data.0.id', (string) $this->collectorAmil->id);

        $this->actingAs($this->collector, 'sanctum')
            ->getJson('/api/v1/pickup-schedules/collector-options?filter[pickup_schedule_ids]='.$schedule->id, ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();
    }

    public function test_admin_out_of_scope_cannot_record_on_behalf(): void
    {
        $admin = $this->unitUser($this->units['outletB'], self::ADMIN_PERMISSIONS, withAssignment: false);
        $schedule = $this->schedule($this->container());

        $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => 50000], $admin)->assertForbidden();
    }

    public function test_on_behalf_unassigned_schedule_requires_eligible_collector(): void
    {
        $admin = $this->unitUser($this->units['outletA'], self::ADMIN_PERMISSIONS, withAssignment: false);
        $schedule = $this->schedule($this->container(), null);
        $outsider = $this->amilIn($this->units['outletB']);

        $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => 50000], $admin)
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/collected_by_amil_id');

        $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => 50000, 'collected_by_amil_id' => $outsider->id], $admin)
            ->assertStatus(422);

        $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => 50000, 'collected_by_amil_id' => $this->collectorAmil->id], $admin)
            ->assertOk();

        $this->assertSame($this->collectorAmil->id, $schedule->refresh()->collected_by_amil_id);
        $this->assertSame(1, DonationTransaction::query()->count());
    }

    public function test_collector_cannot_record_in_another_collectors_name(): void
    {
        $schedule = $this->schedule($this->container());
        $other = $this->amilIn($this->units['outletA']);

        $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => 1000, 'collected_by_amil_id' => $other->id])
            ->assertStatus(422);
    }

    public function test_validation_rules_for_each_outcome(): void
    {
        $schedule = $this->schedule($this->container());

        $this->record($schedule, ['outcome' => 'completed'])->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/collected_amount');
        $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => -1])->assertStatus(422);
        $this->record($schedule, ['outcome' => 'completed', 'collected_amount' => 1000, 'collected_date' => '2026-12-23'])->assertStatus(422);
        $this->record($schedule, ['outcome' => 'postponed'])->assertStatus(422);
        $this->record($schedule, ['outcome' => 'postponed', 'postponed_reason' => 'Hujan', 'rescheduled_date' => '2026-12-21'])->assertStatus(422);
        $this->record($schedule, ['outcome' => 'unknown'])->assertStatus(422);

        $this->assertSame(PickupSchedule::STATUS_SCHEDULED, $schedule->refresh()->status);
    }

    public function test_zisco_transaction_is_not_counted_in_campaign_dashboard(): void
    {
        $this->record($this->schedule($this->container()), ['outcome' => 'completed', 'collected_amount' => 150000])->assertOk();

        // BR-PHM-31: dashboard Program hanya menghitung transaksi ber-Campaign.
        $campaign = $this->campaignFor($this->units['outletA']);
        $this->assertSame([], app(DonationTransactionCampaignDonationSource::class)->totalsByCampaign([$campaign->id]));
    }
}
