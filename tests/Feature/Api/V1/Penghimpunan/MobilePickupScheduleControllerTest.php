<?php

namespace Tests\Feature\Api\V1\Penghimpunan;

use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\DonationTransaction\DonationTransaction;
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
use Tests\Concerns\RecordsApiExamples;
use Tests\TestCase;

/**
 * API Android Petugas Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-11
 * butir 1–3): Jadwal saya, ringkasan, detail + History ringkas, dan catat hasil/tunda lewat
 * endpoint result yang sudah ada.
 */
class MobilePickupScheduleControllerTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RecordsApiExamples, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    /** Petugas lapangan: hanya permission catat hasil, tanpa permission lihat jadwal web. */
    private const COLLECTOR_PERMISSIONS = ['pickup-schedule.record'];

    private User $collector;

    private Amil $collectorAmil;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));
        $this->buildPenghimpunanUnits();
        $this->cashMethod();

        // Petugas di Gerai A; Pundi/Kotak bisa milik unit di atasnya (BR-PHM-13).
        $this->collector = $this->unitUser($this->units['outletA'], self::COLLECTOR_PERMISSIONS);
        $this->collectorAmil = $this->collector->amil;
    }

    private function fetch(string $uri, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->collector, 'sanctum')->getJson($uri, ['Accept' => self::MEDIA_TYPE]);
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

    private function schedule(string $date, array $attributes = [], ?ZiscoContainer $container = null): PickupSchedule
    {
        return PickupSchedule::factory()->create([
            'zisco_container_id' => ($container ?? $this->container())->id,
            'scheduled_date' => $date,
            'amil_id' => $this->collectorAmil->id,
            ...$attributes,
        ]);
    }

    private function otherAmil(): Amil
    {
        $amil = Amil::factory()->create(['user_id' => User::factory()->create()->id]);
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        AmilAssignment::factory()->create(['organization_member_id' => $member->id, 'organization_unit_id' => $this->units['outletA']->id]);

        return $amil;
    }

    private function ids(TestResponse $response): array
    {
        return collect($response->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
    }

    /* ---------- Jadwal saya ---------- */

    public function test_guest_cannot_list_my_schedules(): void
    {
        $this->getJson('/api/v1/pickup-schedules/mine', ['Accept' => self::MEDIA_TYPE])->assertStatus(401);
    }

    public function test_user_without_record_permission_cannot_list_my_schedules(): void
    {
        $user = $this->unitUser($this->units['outletA'], ['pickup-schedule.view']);

        $this->fetch('/api/v1/pickup-schedules/mine', $user)->assertForbidden();
    }

    public function test_user_without_amil_cannot_list_my_schedules(): void
    {
        $user = $this->unitUser($this->units['outletA'], self::COLLECTOR_PERMISSIONS, withAssignment: false);

        $this->fetch('/api/v1/pickup-schedules/mine', $user)->assertForbidden();
    }

    public function test_lists_only_schedules_assigned_to_my_amil_regardless_of_unit_scope(): void
    {
        // Pundi milik Wilayah (di atas Gerai A) dan Gerai B (di luar scope LOCAL petugas).
        $upper = $this->schedule('2026-12-22', container: $this->container(unit: $this->units['province']));
        $sibling = $this->schedule('2026-12-23', container: $this->container(unit: $this->units['outletB']));
        $own = $this->schedule('2026-12-24');
        $this->schedule('2026-12-22', ['amil_id' => $this->otherAmil()->id]);
        $this->schedule('2026-12-22', ['amil_id' => null]);

        $response = $this->fetch('/api/v1/pickup-schedules/mine')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.id', (string) $upper->id)
            ->assertJsonPath('data.0.type', 'pickup-schedules');

        $this->assertSame([$upper->id, $sibling->id, $own->id], $this->ids($response));
        $this->assertContains('zisco-containers', collect($response->json('included'))->pluck('type')->all());
        $this->assertContains('donaturs', collect($response->json('included'))->pluck('type')->all());

        $this->recordApiExample('v1', 'Pickup Schedules', 'List My Schedules (Android)', 'GET', '/api/v1/pickup-schedules/mine', $response);
    }

    public function test_period_filter_today_overdue_upcoming_only_open_schedules(): void
    {
        $today = $this->schedule('2026-12-22');
        $overdue = $this->schedule('2026-12-20');
        $upcoming = $this->schedule('2026-12-29');
        $this->schedule('2026-12-22', ['status' => PickupSchedule::STATUS_COMPLETED, 'completed_at' => now(), 'collected_amount' => 0]);
        $this->schedule('2026-12-20', ['status' => PickupSchedule::STATUS_POSTPONED, 'postponed_reason' => 'Rumah kosong']);

        $this->assertSame([$today->id], $this->ids($this->fetch('/api/v1/pickup-schedules/mine?filter[period]=today')->assertOk()));
        $this->assertSame([$overdue->id], $this->ids($this->fetch('/api/v1/pickup-schedules/mine?filter[period]=overdue')->assertOk()));
        $this->assertSame([$upcoming->id], $this->ids($this->fetch('/api/v1/pickup-schedules/mine?filter[period]=upcoming')->assertOk()));

        $this->fetch('/api/v1/pickup-schedules/mine?filter[period]=overdue')
            ->assertJsonPath('data.0.attributes.is_overdue', true)
            ->assertJsonPath('data.0.attributes.display_status', 'overdue');
    }

    public function test_range_status_and_type_filters(): void
    {
        $kotak = $this->container(['type' => ZiscoContainer::TYPE_KOTAK_AMAL]);
        $inRange = $this->schedule('2026-12-25');
        $kotakSchedule = $this->schedule('2026-12-26', container: $kotak);
        $this->schedule('2027-01-10');
        $completed = $this->schedule('2026-12-01', ['status' => PickupSchedule::STATUS_COMPLETED, 'completed_at' => now(), 'collected_amount' => 5000]);

        $this->assertSame(
            [$inRange->id, $kotakSchedule->id],
            $this->ids($this->fetch('/api/v1/pickup-schedules/mine?filter[date_from]=2026-12-24&filter[date_to]=2026-12-31')->assertOk()),
        );
        $this->assertSame([$completed->id], $this->ids($this->fetch('/api/v1/pickup-schedules/mine?filter[status]=completed')->assertOk()));
        $this->assertSame([$kotakSchedule->id], $this->ids($this->fetch('/api/v1/pickup-schedules/mine?filter[type]=kotak_amal')->assertOk()));
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->fetch('/api/v1/pickup-schedules/mine?filter[period]=yesterday')->assertStatus(422);
        $this->fetch('/api/v1/pickup-schedules/mine?filter[date_from]=2026-12-30&filter[date_to]=2026-12-01')->assertStatus(422);
    }

    public function test_my_schedules_are_paginated(): void
    {
        foreach (range(1, 3) as $day) {
            $this->schedule("2026-12-2{$day}");
        }

        $this->fetch('/api/v1/pickup-schedules/mine?page[size]=2&page[number]=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 3);
    }

    public function test_my_schedules_endpoint_is_rate_limited(): void
    {
        config(['rate-limit.api_mobile.max_attempts' => 2]);

        $this->fetch('/api/v1/pickup-schedules/mine')->assertOk();
        $this->fetch('/api/v1/pickup-schedules/mine/summary')->assertOk();
        $this->fetch('/api/v1/pickup-schedules/mine')->assertStatus(429);
    }

    /* ---------- Ringkasan ---------- */

    public function test_summary_counts_today_overdue_upcoming_and_completed_today(): void
    {
        $this->schedule('2026-12-22');
        $this->schedule('2026-12-22');
        $this->schedule('2026-12-19');
        $this->schedule('2027-01-05');
        $this->schedule('2026-12-21', ['status' => PickupSchedule::STATUS_COMPLETED, 'completed_at' => now(), 'collected_amount' => 150000]);
        $this->schedule('2026-12-20', ['status' => PickupSchedule::STATUS_COMPLETED, 'completed_at' => now()->subMinutes(30), 'collected_amount' => 0]);
        $this->schedule('2026-11-20', ['status' => PickupSchedule::STATUS_COMPLETED, 'completed_at' => now()->subDay(), 'collected_amount' => 99000]);
        // Jadwal petugas lain tidak dihitung.
        $this->schedule('2026-12-22', ['amil_id' => $this->otherAmil()->id]);

        $response = $this->fetch('/api/v1/pickup-schedules/mine/summary')
            ->assertOk()
            ->assertJsonPath('data.type', 'pickup-schedule-summaries')
            ->assertJsonPath('data.id', (string) $this->collectorAmil->id)
            ->assertJsonPath('data.attributes.today', 2)
            ->assertJsonPath('data.attributes.overdue', 1)
            ->assertJsonPath('data.attributes.upcoming', 1)
            ->assertJsonPath('data.attributes.completed_today', 2)
            ->assertJsonPath('data.attributes.collected_today', '150000.00')
            ->assertJsonPath('data.attributes.date', '2026-12-22');

        $this->recordApiExample('v1', 'Pickup Schedules', 'My Schedule Summary (Android)', 'GET', '/api/v1/pickup-schedules/mine/summary', $response);
    }

    public function test_summary_is_zero_without_schedules(): void
    {
        $this->fetch('/api/v1/pickup-schedules/mine/summary')
            ->assertOk()
            ->assertJsonPath('data.attributes.today', 0)
            ->assertJsonPath('data.attributes.collected_today', '0.00');
    }

    public function test_summary_requires_record_permission(): void
    {
        $user = $this->unitUser($this->units['outletA'], ['pickup-schedule.view']);

        $this->fetch('/api/v1/pickup-schedules/mine/summary', $user)->assertForbidden();
    }

    /* ---------- Detail ---------- */

    public function test_detail_shows_container_location_donatur_and_short_history(): void
    {
        $container = $this->container(['location_note' => 'Rumah pagar hijau, samping masjid'], $this->units['province']);
        $container->donatur->update(['address' => 'Jl. Perintis No. 5', 'phone' => '081234567890', 'latitude' => -5.1477, 'longitude' => 119.4327]);
        $previous = $this->schedule('2026-11-22', ['status' => PickupSchedule::STATUS_COMPLETED, 'completed_at' => now()->subMonth(), 'collected_amount' => 75000], $container);
        $schedule = $this->schedule('2026-12-22', container: $container);

        $response = $this->fetch("/api/v1/pickup-schedules/mine/{$schedule->id}")
            ->assertOk()
            ->assertJsonPath('data.id', (string) $schedule->id)
            ->assertJsonPath('data.meta.can_record', true);

        $included = collect($response->json('included'))->keyBy(fn ($item) => $item['type'].':'.$item['id']);

        $this->assertFalse($included->has('pickup-schedules:'.$schedule->id), 'Resource primer tidak boleh ada di included.');
        $this->assertSame($included->count(), count($response->json('included')), 'included tidak boleh duplikat.');

        $containerResource = $included->get('zisco-containers:'.$container->id);
        $this->assertSame('Rumah pagar hijau, samping masjid', $containerResource['attributes']['location_note']);
        $this->assertSame([['type' => 'pickup-schedules', 'id' => (string) $previous->id]], $containerResource['relationships']['pickup-schedules']['data']);
        $this->assertSame(1, $containerResource['relationships']['pickup-schedules']['meta']['total']);

        $donatur = $included->get('donaturs:'.$container->donatur_id);
        $this->assertSame('Jl. Perintis No. 5', $donatur['attributes']['address']);
        $this->assertSame('081234567890', $donatur['attributes']['phone']);
        $this->assertNotNull($donatur['attributes']['latitude']);

        $this->assertSame('75000.00', $included->get('pickup-schedules:'.$previous->id)['attributes']['collected_amount']);
        // History ringkas tanpa daftar transaksi (petugas belum tentu berhak melihat transaksi unit pemilik).
        $this->assertFalse(collect($response->json('included'))->contains('type', 'donation-transactions'));

        $this->recordApiExample('v1', 'Pickup Schedules', 'My Schedule Detail (Android)', 'GET', "/api/v1/pickup-schedules/mine/{$schedule->id}", $response);
    }

    public function test_detail_of_completed_schedule_cannot_be_recorded_again(): void
    {
        $schedule = $this->schedule('2026-12-21', ['status' => PickupSchedule::STATUS_COMPLETED, 'completed_at' => now(), 'collected_amount' => 0]);

        $this->fetch("/api/v1/pickup-schedules/mine/{$schedule->id}")
            ->assertOk()
            ->assertJsonPath('data.meta.can_record', false);
    }

    public function test_detail_of_schedule_assigned_to_other_amil_is_forbidden(): void
    {
        $schedule = $this->schedule('2026-12-22', ['amil_id' => $this->otherAmil()->id]);

        $this->fetch("/api/v1/pickup-schedules/mine/{$schedule->id}")->assertForbidden();
    }

    public function test_detail_of_unknown_schedule_returns_404(): void
    {
        $this->fetch('/api/v1/pickup-schedules/mine/999999')->assertNotFound();
    }

    /* ---------- Catat hasil & tunda dari Android (endpoint result yang sudah ada) ---------- */

    private function recordResult(PickupSchedule $schedule, array $attributes, string $key): TestResponse
    {
        return $this->actingAs($this->collector, 'sanctum')->postJson(
            "/api/v1/pickup-schedules/{$schedule->id}/result",
            ['data' => ['type' => 'pickup-results', 'attributes' => $attributes]],
            ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE, 'Idempotency-Key' => $key],
        );
    }

    public function test_collector_records_result_of_schedule_outside_unit_scope_and_retry_is_idempotent(): void
    {
        $schedule = $this->schedule('2026-12-22', container: $this->container(unit: $this->units['province']));
        $attributes = ['outcome' => 'completed', 'collected_amount' => 50000, 'collected_date' => '2026-12-22'];

        $first = $this->recordResult($schedule, $attributes, 'android-result-1')->assertOk();
        $retry = $this->recordResult($schedule, $attributes, 'android-result-1')->assertOk();

        $this->assertSame($first->json('meta.donation_transaction_id'), $retry->json('meta.donation_transaction_id'));
        $this->assertSame(1, DonationTransaction::query()->count());
        $this->assertSame(PickupSchedule::STATUS_COMPLETED, $schedule->refresh()->status);
    }

    public function test_collector_postpones_from_android_and_new_schedule_appears_in_my_list(): void
    {
        $schedule = $this->schedule('2026-12-22');

        $response = $this->recordResult($schedule, ['outcome' => 'postponed', 'postponed_reason' => 'Rumah kosong', 'rescheduled_date' => '2026-12-24'], 'android-postpone-1')
            ->assertOk()
            ->assertJsonPath('data.attributes.status', 'postponed');

        $nextId = (int) $response->json('meta.next_pickup_schedule_id');

        $this->assertSame([$nextId], $this->ids($this->fetch('/api/v1/pickup-schedules/mine?filter[period]=upcoming')->assertOk()));
    }

    public function test_result_without_idempotency_key_is_rejected(): void
    {
        $this->sendsIdempotencyKey = false;
        $schedule = $this->schedule('2026-12-22');

        $this->actingAs($this->collector, 'sanctum')->postJson(
            "/api/v1/pickup-schedules/{$schedule->id}/result",
            ['data' => ['type' => 'pickup-results', 'attributes' => ['outcome' => 'completed', 'collected_amount' => 0]]],
            ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE],
        )->assertStatus(400);

        $this->assertTrue($schedule->refresh()->isScheduled());
    }

    public function test_result_endpoint_is_rate_limited_for_mobile(): void
    {
        config(['rate-limit.api_mobile.max_attempts' => 1]);
        $schedule = $this->schedule('2026-12-22');

        $this->fetch('/api/v1/pickup-schedules/mine/summary')->assertOk();
        $this->recordResult($schedule, ['outcome' => 'completed', 'collected_amount' => 0], 'android-throttle-1')->assertStatus(429);
    }
}
