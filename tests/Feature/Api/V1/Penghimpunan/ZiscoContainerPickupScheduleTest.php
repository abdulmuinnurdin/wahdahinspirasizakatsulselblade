<?php

namespace Tests\Feature\Api\V1\Penghimpunan;

use App\Http\Services\PickupScheduleService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\Donatur\Donatur;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use App\Notifications\PickupScheduleAssignedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * Hook Pundi/Kotak → Jadwal Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md):
 * jadwal otomatis pertama saat dibuat (BR-PHM-09/11) dan penutupan jadwal terbuka saat
 * Ditarik/Hilang-Rusak (BR-PHM-07).
 */
class ZiscoContainerPickupScheduleTest extends TestCase
{
    use BuildsRegionalScope, GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'pickup-schedule.view', 'pickup-schedule.assign',
        'zisco-container.view', 'zisco-container.create', 'zisco-container.update', 'zisco-container.manage',
        'donatur.view',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function headers(): array
    {
        return ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE];
    }

    private function payload(string $type, array $attributes, ?int $id = null): array
    {
        $data = ['type' => $type, 'attributes' => $attributes];

        if ($id !== null) {
            $data['id'] = (string) $id;
        }

        return ['data' => $data];
    }

    /** @return array{province: OrganizationUnit, outlet: OrganizationUnit, otherOutlet: OrganizationUnit, donatur: Donatur} */
    private function hierarchy(): array
    {
        $first = $this->createProvinceWithOutlets(1);
        $second = $this->createProvinceWithOutlets(1);

        return [
            'province' => $first['unit'],
            'outlet' => OrganizationUnit::query()->where('outlet_id', $first['outlets'][0]->id)->firstOrFail(),
            'otherOutlet' => OrganizationUnit::query()->where('outlet_id', $second['outlets'][0]->id)->firstOrFail(),
            'donatur' => Donatur::factory()->forOutlet($first['outlets'][0])->create(),
        ];
    }

    private function amilAssignedTo(OrganizationUnit $unit, bool $withUser = true): Amil
    {
        $amil = Amil::factory()->create($withUser ? ['user_id' => User::factory()->create()->id] : []);
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        AmilAssignment::factory()->create(['organization_member_id' => $member->id, 'organization_unit_id' => $unit->id]);

        return $amil;
    }

    private function containerIn(OrganizationUnit $unit, array $attributes = []): ZiscoContainer
    {
        return ZiscoContainer::factory()->create(['organization_unit_id' => $unit->id, ...$attributes]);
    }

    public function test_new_container_gets_first_auto_schedule_with_active_preferred_collector(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($units['outlet']);
        $placedAt = now()->subDays(5)->toDateString();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/zisco-containers', $this->payload('zisco-containers', [
            'type' => 'pundi', 'donatur_id' => $units['donatur']->id, 'organization_unit_id' => $units['outlet']->id,
            'placed_at' => $placedAt, 'pickup_interval_days' => 30, 'preferred_amil_id' => $amil->id,
        ]), $this->headers())->assertStatus(201);

        $schedule = PickupSchedule::query()->where('zisco_container_id', $response->json('data.id'))->sole();
        $this->assertSame(now()->subDays(5)->addDays(30)->toDateString(), $schedule->scheduled_date->toDateString());
        $this->assertSame($amil->id, $schedule->amil_id);
        $this->assertSame(PickupSchedule::ORIGIN_AUTO, $schedule->origin);
        $this->assertSame(PickupSchedule::STATUS_SCHEDULED, $schedule->status);
        $this->assertSame($user->id, $schedule->created_by);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'pickup_schedule.created', 'auditable_id' => $schedule->id, 'organization_unit_id' => $units['outlet']->id,
        ]);

        Notification::assertSentTo($amil->user, PickupScheduleAssignedNotification::class, function ($notification, $channels) use ($schedule) {
            return $notification->scheduleId === $schedule->id && in_array('database', $channels, true);
        });
    }

    public function test_auto_schedule_leaves_collector_empty_when_preferred_amil_no_longer_active(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($units['outlet']);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/zisco-containers', $this->payload('zisco-containers', [
            'type' => 'pundi', 'donatur_id' => $units['donatur']->id, 'organization_unit_id' => $units['outlet']->id,
            'placed_at' => now()->toDateString(), 'preferred_amil_id' => $amil->id,
        ]), $this->headers())->assertStatus(201);
        $container = ZiscoContainer::query()->findOrFail($response->json('data.id'));
        PickupSchedule::query()->where('zisco_container_id', $container->id)->delete();

        // Assignment berakhir sesudah Pundi dibuat → jadwal otomatis berikutnya tanpa petugas.
        AmilAssignment::query()->update(['status' => AmilAssignment::STATUS_ENDED]);
        Notification::fake();

        $schedule = app(PickupScheduleService::class)->createAutoSchedule($container->fresh(), now());

        $this->assertNull($schedule->amil_id);
        $this->assertSame(now()->addDays(30)->toDateString(), $schedule->scheduled_date->toDateString());
        Notification::assertNothingSent();
    }

    public function test_withdraw_closes_open_schedule_and_no_new_schedule_can_be_made(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $container = ZiscoContainer::factory()->create();
        $open = PickupSchedule::factory()->create(['zisco_container_id' => $container->id]);
        $done = PickupSchedule::factory()->completed()->create(['zisco_container_id' => $container->id, 'scheduled_date' => now()->subMonth()]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/zisco-containers/{$container->id}/withdraw", $this->payload('zisco-containers', ['status_note' => 'Donatur pindah'], $container->id), $this->headers())
            ->assertStatus(200);

        $open->refresh();
        $this->assertSame(PickupSchedule::STATUS_POSTPONED, $open->status);
        $this->assertSame(PickupSchedule::SYSTEM_REASONS[ZiscoContainer::STATUS_WITHDRAWN], $open->postponed_reason);
        $this->assertSame(PickupSchedule::STATUS_COMPLETED, $done->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['event' => 'pickup_schedule.closed', 'auditable_id' => $open->id]);

        $this->actingAs($user, 'sanctum')->getJson("/api/v1/pickup-schedules/{$open->id}", $this->headers())
            ->assertOk()
            ->assertJsonPath('data.attributes.status', 'postponed')
            ->assertJsonPath('data.attributes.is_system_postponed', true)
            ->assertJsonPath('data.attributes.postponed_reason', __('penghimpunan.pickup_schedules.system_reason_withdrawn'));

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/pickup-schedules', $this->payload('pickup-schedules', [
            'zisco_container_id' => $container->id, 'scheduled_date' => now()->addDay()->toDateString(),
        ]), $this->headers())->assertStatus(409);

        $this->assertNull(app(PickupScheduleService::class)->createAutoSchedule($container->fresh(), now()));
    }

    public function test_mark_lost_closes_open_schedule_with_lost_reason(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $container = ZiscoContainer::factory()->kotakAmal()->create();
        $open = PickupSchedule::factory()->create(['zisco_container_id' => $container->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/zisco-containers/{$container->id}/mark-lost", $this->payload('zisco-containers', ['status_note' => 'Rusak'], $container->id), $this->headers())
            ->assertStatus(200);

        $this->assertSame(PickupSchedule::SYSTEM_REASONS[ZiscoContainer::STATUS_LOST_DAMAGED], $open->fresh()->postponed_reason);
    }

    public function test_container_list_shows_next_pickup_with_overdue_flag(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $container = ZiscoContainer::factory()->create();
        $schedule = PickupSchedule::factory()->overdue()->create(['zisco_container_id' => $container->id]);
        ZiscoContainer::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/zisco-containers', $this->headers())->assertOk();
        $byId = collect($response->json('data'))->keyBy('id');

        $this->assertSame($schedule->scheduled_date->toDateString(), $byId[(string) $container->id]['attributes']['next_pickup_date']);
        $this->assertTrue($byId[(string) $container->id]['attributes']['next_pickup_overdue']);
        $this->assertNull($byId->except((string) $container->id)->first()['attributes']['next_pickup_date']);
    }
}
