<?php

namespace Tests\Feature\Api\V1\Penghimpunan;

use App\Models\AuditLog\AuditLog;
use App\Models\DonationTransaction\DonationTransaction;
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
 * "Catat koreksi" hasil Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md BR-PHM-28,
 * ADR 0003): Transaksi Zisco pengganti dengan pickup_schedule_id sama, tanpa jadwal baru.
 */
class PickupCorrectionControllerTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const COLLECTOR_PERMISSIONS = ['pickup-schedule.view', 'pickup-schedule.record', 'donation-transaction.view'];

    private const ADMIN_PERMISSIONS = ['pickup-schedule.view', 'pickup-schedule.record-on-behalf', 'donation-transaction.view', 'zisco-container.view'];

    private User $collector;

    private User $admin;

    private int $keySequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));
        $this->buildPenghimpunanUnits();
        $this->cashMethod();

        $this->collector = $this->unitUser($this->units['outletA'], self::COLLECTOR_PERMISSIONS);
        $this->admin = $this->unitUser($this->units['outletA'], self::ADMIN_PERMISSIONS, withAssignment: false);
    }

    private function headers(?string $key = null): array
    {
        return [
            'Content-Type' => self::MEDIA_TYPE,
            'Accept' => self::MEDIA_TYPE,
            'Idempotency-Key' => $key ?? 'correction-'.(++$this->keySequence),
        ];
    }

    private function container(array $attributes = []): ZiscoContainer
    {
        return ZiscoContainer::factory()->create([
            'organization_unit_id' => $this->units['outletA']->id,
            'donatur_id' => $this->donaturIn(0)->id,
            'pickup_interval_days' => 30,
            ...$attributes,
        ]);
    }

    /** Jadwal yang hasilnya sudah dicatat petugas lewat API (ticket 10), pada tanggal 2026-12-18. */
    private function recordedSchedule(ZiscoContainer $container, int $amount = 150000): PickupSchedule
    {
        $schedule = PickupSchedule::factory()->create([
            'zisco_container_id' => $container->id,
            'scheduled_date' => '2026-12-18',
            'amil_id' => $this->collector->amil->id,
        ]);

        $this->actingAs($this->collector, 'sanctum')->postJson(
            "/api/v1/pickup-schedules/{$schedule->id}/result",
            ['data' => ['type' => 'pickup-results', 'attributes' => ['outcome' => 'completed', 'collected_amount' => $amount, 'collected_date' => '2026-12-18']]],
            $this->headers(),
        )->assertOk();

        return $schedule->refresh();
    }

    /** Pengajuan Batal yang sudah disetujui (ticket 07) cukup disimulasikan lewat status. */
    private function cancelTransactionsOf(PickupSchedule $schedule): void
    {
        DonationTransaction::query()->where('pickup_schedule_id', $schedule->id)->update(['status' => DonationTransaction::STATUS_CANCELLED]);
    }

    private function body(array $attributes): array
    {
        return ['data' => ['type' => 'pickup-corrections', 'attributes' => $attributes]];
    }

    private function correct(PickupSchedule $schedule, array $attributes, ?User $user = null, ?string $key = null): TestResponse
    {
        return $this->actingAs($user ?? $this->admin, 'sanctum')
            ->postJson("/api/v1/pickup-schedules/{$schedule->id}/corrections", $this->body($attributes), $this->headers($key));
    }

    public function test_correction_creates_replacement_zisco_transaction_on_same_schedule_without_new_schedule(): void
    {
        $container = $this->container();
        $schedule = $this->recordedSchedule($container);
        $old = DonationTransaction::query()->sole();
        $this->cancelTransactionsOf($schedule);
        $schedulesBefore = PickupSchedule::query()->count();
        $attributes = ['amount' => 175000, 'notes' => 'Salah hitung, seharusnya Rp175.000'];

        $response = $this->correct($schedule, $attributes)
            ->assertCreated()
            ->assertJsonPath('data.type', 'donation-transactions')
            ->assertJsonPath('data.attributes.source', 'zisco')
            ->assertJsonPath('data.attributes.amount', '175000.00');

        $new = DonationTransaction::query()->whereKeyNot($old->id)->sole();
        $response->assertHeader('Location', url("/api/v1/donation-transactions/{$new->id}"));
        $this->assertSame($schedule->id, $new->pickup_schedule_id);
        $this->assertSame($container->id, $new->zisco_container_id);
        $this->assertSame($container->donatur_id, $new->donatur_id);
        $this->assertSame($container->organization_unit_id, $new->organization_unit_id);
        $this->assertSame('2026-12-18', $new->received_date->toDateString());
        $this->assertSame($this->admin->id, $new->recorded_by);
        $this->assertSame(DonationTransaction::STATUS_SUCCESS, $new->status);
        $this->assertSame('Salah hitung, seharusnya Rp175.000', $new->notes);
        $this->assertNotSame($old->transaction_number, $new->transaction_number);

        // Jadwal tidak dibuka ulang dan tidak ada jadwal baru (BR-PHM-28).
        $this->assertSame($schedulesBefore, PickupSchedule::query()->count());
        $this->assertSame(PickupSchedule::STATUS_COMPLETED, $schedule->refresh()->status);
        $this->assertSame($old->id, $schedule->donation_transaction_id);
        $this->assertContains('pickup-schedules', array_column($response->json('included'), 'type'));

        $audit = AuditLog::query()->where('event', 'pickup_schedule.corrected')->where('auditable_id', $schedule->id)->sole();
        $this->assertSame($container->organization_unit_id, $audit->organization_unit_id);
        $this->assertTrue(AuditLog::query()->where('event', 'donation_transaction.created')->where('auditable_id', $new->id)->exists());

        // Tampil di History Pundi (filter zisco_container_id).
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/donation-transactions?filter[zisco_container_id]='.$container->id.'&filter[status]=success', ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $new->id);

        $this->recordApiExample('v1', 'Pickup Schedules', 'Record Pickup Correction', 'POST', '/api/v1/pickup-schedules/{id}/corrections', $response, $this->body($attributes));
    }

    public function test_kotak_amal_correction_has_no_donatur(): void
    {
        $schedule = $this->recordedSchedule($this->container(['type' => ZiscoContainer::TYPE_KOTAK_AMAL]));
        $this->cancelTransactionsOf($schedule);

        $this->correct($schedule, ['amount' => 50000, 'notes' => 'Koreksi'])->assertCreated();

        $this->assertNull(DonationTransaction::query()->where('status', DonationTransaction::STATUS_SUCCESS)->sole()->donatur_id);
    }

    public function test_zero_result_schedule_can_be_corrected_without_cancellation(): void
    {
        $schedule = $this->recordedSchedule($this->container(), 0);
        $this->assertSame(0, DonationTransaction::query()->count());

        $this->correct($schedule, ['amount' => 20000, 'notes' => 'Ternyata ada isinya'])->assertCreated();

        $this->assertSame(1, DonationTransaction::query()->where('pickup_schedule_id', $schedule->id)->count());
    }

    public function test_correction_is_rejected_while_schedule_still_has_counted_transaction(): void
    {
        $schedule = $this->recordedSchedule($this->container());

        $this->correct($schedule, ['amount' => 175000, 'notes' => 'Koreksi'])->assertStatus(409);

        DonationTransaction::query()->update(['status' => DonationTransaction::STATUS_CANCEL_REQUESTED]);
        $this->correct($schedule, ['amount' => 175000, 'notes' => 'Koreksi'])->assertStatus(409);

        // Koreksi pertama yang masih Berhasil juga menghalangi koreksi kedua.
        $this->cancelTransactionsOf($schedule);
        $this->correct($schedule, ['amount' => 175000, 'notes' => 'Koreksi'])->assertCreated();
        $this->correct($schedule, ['amount' => 180000, 'notes' => 'Koreksi lagi'])->assertStatus(409);

        $this->assertSame(2, DonationTransaction::query()->count());
    }

    public function test_correction_requires_completed_schedule(): void
    {
        $container = $this->container();
        $open = PickupSchedule::factory()->create(['zisco_container_id' => $container->id]);
        $postponed = PickupSchedule::factory()->postponed()->create(['zisco_container_id' => $container->id]);

        $this->correct($open, ['amount' => 10000, 'notes' => 'Koreksi'])->assertStatus(409);
        $this->correct($postponed, ['amount' => 10000, 'notes' => 'Koreksi'])->assertStatus(409);
        $this->assertSame(0, DonationTransaction::query()->count());
    }

    public function test_retry_with_same_idempotency_key_produces_one_correction(): void
    {
        $schedule = $this->recordedSchedule($this->container());
        $this->cancelTransactionsOf($schedule);
        $attributes = ['amount' => 175000, 'notes' => 'Koreksi'];

        $first = $this->correct($schedule, $attributes, key: 'same-correction')->assertCreated();
        $second = $this->correct($schedule, $attributes, key: 'same-correction')->assertCreated()->assertHeader('Idempotency-Replayed', 'true');

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, DonationTransaction::query()->where('status', DonationTransaction::STATUS_SUCCESS)->count());
    }

    public function test_collector_and_out_of_scope_admin_cannot_correct(): void
    {
        // User dibuat sebelum actingAs (guard default berubah ke sanctum setelahnya).
        $outsider = $this->unitUser($this->units['outletB'], self::ADMIN_PERMISSIONS, withAssignment: false);
        $regional = $this->userWithProvinceScope($this->units['province'], self::ADMIN_PERMISSIONS);
        $schedule = $this->recordedSchedule($this->container());
        $this->cancelTransactionsOf($schedule);

        $this->correct($schedule, ['amount' => 175000, 'notes' => 'Koreksi'], $this->collector)->assertForbidden();
        $this->correct($schedule, ['amount' => 175000, 'notes' => 'Koreksi'], $outsider)->assertForbidden();

        // Wilayah di atas unit pemilik boleh (BR-PHM-01).
        $this->correct($schedule, ['amount' => 175000, 'notes' => 'Koreksi'], $regional)->assertCreated();
    }

    public function test_validation_requires_positive_amount_and_reason(): void
    {
        $schedule = $this->recordedSchedule($this->container());
        $this->cancelTransactionsOf($schedule);

        $this->correct($schedule, ['amount' => 0, 'notes' => 'Koreksi'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/amount');
        $this->correct($schedule, ['amount' => 1000])
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/notes');
    }
}
