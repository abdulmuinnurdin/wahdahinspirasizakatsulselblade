<?php

namespace Tests\Feature\Api\V1\Penghimpunan;

use App\Http\Services\PickupScheduleService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AuditLog\AuditLog;
use App\Models\Donatur\Donatur;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use App\Notifications\PickupScheduleAssignedNotification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-05 (tanpa catat hasil), §4.4,
 * BR-PHM-07/09/11/12/13, notifikasi penugasan FR-PHM-10, FR-PHM-12.
 */
class PickupScheduleControllerTest extends TestCase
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

    public function test_guest_cannot_list(): void
    {
        $this->getJson('/api/v1/pickup-schedules', ['Accept' => self::MEDIA_TYPE])->assertStatus(401);
    }

    public function test_user_without_permission_cannot_list_or_assign(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $schedule = PickupSchedule::factory()->create();
        $amilId = Amil::factory()->create()->id;
        $viewer = $this->userWithPermissions(['pickup-schedule.view']);

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/pickup-schedules', $this->headers())->assertStatus(403);
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/pickup-schedules/{$schedule->id}/assign", $this->payload('pickup-schedules', ['amil_id' => $amilId], $schedule->id), $this->headers())
            ->assertStatus(403);

        $this->actingAs($viewer, 'sanctum')
            ->postJson("/api/v1/pickup-schedules/{$schedule->id}/assign", $this->payload('pickup-schedules', ['amil_id' => $amilId], $schedule->id), $this->headers())
            ->assertStatus(403);
    }

    public function test_auto_schedule_is_not_duplicated_and_skips_inactive_container(): void
    {
        $container = ZiscoContainer::factory()->create();
        $service = app(PickupScheduleService::class);

        $this->assertNotNull($service->createAutoSchedule($container, now()));
        $this->assertNull($service->createAutoSchedule($container, now()));

        $withdrawn = ZiscoContainer::factory()->create(['status' => ZiscoContainer::STATUS_WITHDRAWN]);
        $this->assertNull($service->createAutoSchedule($withdrawn, now()));
        $this->assertSame(1, PickupSchedule::query()->count());
    }

    public function test_list_is_scoped_and_filterable(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($units['outlet']);

        $pundi = $this->containerIn($units['outlet']);
        $kotak = $this->containerIn($units['outlet'], ['type' => ZiscoContainer::TYPE_KOTAK_AMAL]);
        $kotakDone = $this->containerIn($units['outlet'], ['type' => ZiscoContainer::TYPE_KOTAK_AMAL]);
        $other = $this->containerIn($units['otherOutlet']);

        $overdue = PickupSchedule::factory()->overdue()->create(['zisco_container_id' => $pundi->id, 'amil_id' => $amil->id]);
        $upcoming = PickupSchedule::factory()->create(['zisco_container_id' => $kotak->id]);
        $completed = PickupSchedule::factory()->completed()->create(['zisco_container_id' => $kotakDone->id, 'scheduled_date' => now()->subDays(10)]);
        PickupSchedule::factory()->create(['zisco_container_id' => $other->id]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/pickup-schedules', $this->headers());
        $response->assertOk()->assertJsonPath('meta.total', 3)
            // Diurutkan tanggal jadwal: yang terlambat paling atas.
            ->assertJsonPath('data.0.id', (string) $completed->id)
            ->assertJsonPath('data.1.id', (string) $overdue->id)
            ->assertJsonPath('data.1.attributes.is_overdue', true)
            ->assertJsonPath('data.1.attributes.display_status', 'overdue')
            ->assertJsonPath('data.1.relationships.amil.data.id', (string) $amil->id)
            ->assertJsonFragment(['type' => 'zisco-containers', 'id' => (string) $pundi->id]);
        $this->recordApiExample('v1', 'Pickup Schedules', 'List Pickup Schedules', 'GET', '/api/v1/pickup-schedules', $response);

        $ids = fn (string $query) => collect($this->actingAs($user, 'sanctum')->getJson('/api/v1/pickup-schedules?'.$query, $this->headers())->assertOk()->json('data'))->pluck('id')->all();

        $this->assertSame([(string) $overdue->id], $ids('filter[status]=overdue'));
        $this->assertSame([(string) $upcoming->id], $ids('filter[status]=scheduled'));
        $this->assertSame([(string) $completed->id], $ids('filter[status]=completed'));
        $this->assertSame([(string) $completed->id, (string) $upcoming->id], $ids('filter[type]=kotak_amal'));
        $this->assertSame([(string) $overdue->id], $ids('filter[amil_id]='.$amil->id));
        $this->assertSame([(string) $completed->id, (string) $upcoming->id], $ids('filter[unassigned]=1'));
        $this->assertSame([(string) $upcoming->id], $ids('filter[date_from]='.now()->toDateString()));
        $this->assertSame([(string) $overdue->id], $ids('filter[search]='.$pundi->code));
        $this->assertSame([], $ids('filter[organization_unit_id]='.$units['otherOutlet']->id));

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/pickup-schedules?filter[status]=late', $this->headers())->assertStatus(422);
    }

    public function test_show_outside_scope_is_forbidden(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $schedule = PickupSchedule::factory()->create(['zisco_container_id' => $this->containerIn($units['otherOutlet'])->id]);

        $this->actingAs($user, 'sanctum')->getJson("/api/v1/pickup-schedules/{$schedule->id}", $this->headers())->assertStatus(403);
    }

    public function test_create_manual_schedule(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($units['outlet']);
        $container = $this->containerIn($units['outlet']);
        $payload = $this->payload('pickup-schedules', [
            'zisco_container_id' => $container->id, 'scheduled_date' => now()->addDays(3)->toDateString(), 'amil_id' => $amil->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/pickup-schedules', $payload, $this->headers());

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'pickup-schedules')
            ->assertJsonPath('data.attributes.origin', 'manual')
            ->assertJsonPath('data.attributes.status', 'scheduled')
            ->assertJsonPath('data.relationships.amil.data.id', (string) $amil->id);
        $this->recordApiExample('v1', 'Pickup Schedules', 'Create Manual Pickup Schedule', 'POST', '/api/v1/pickup-schedules', $response, $payload);

        Notification::assertSentTo($amil->user, PickupScheduleAssignedNotification::class);

        // BR-PHM-12: sudah ada jadwal terbuka → 409.
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/pickup-schedules', $payload, $this->headers())->assertStatus(409);
        $this->assertSame(1, PickupSchedule::query()->where('zisco_container_id', $container->id)->count());
    }

    public function test_create_manual_validation_and_scope(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $container = $this->containerIn($units['outlet']);
        $foreign = $this->containerIn($units['otherOutlet']);
        $foreignAmil = $this->amilAssignedTo($units['otherOutlet']);

        $post = fn (array $attributes) => $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/pickup-schedules', $this->payload('pickup-schedules', $attributes), $this->headers());

        $post(['zisco_container_id' => $container->id, 'scheduled_date' => now()->subDay()->toDateString()])
            ->assertStatus(422)->assertJsonPath('errors.0.source.pointer', '/data/attributes/scheduled_date');
        $post(['zisco_container_id' => $foreign->id, 'scheduled_date' => now()->addDay()->toDateString()])
            ->assertStatus(422)->assertJsonPath('errors.0.source.pointer', '/data/attributes/zisco_container_id');
        $post(['zisco_container_id' => $container->id, 'scheduled_date' => now()->addDay()->toDateString(), 'amil_id' => $foreignAmil->id])
            ->assertStatus(422)->assertJsonPath('errors.0.source.pointer', '/data/attributes/amil_id');
        $post(['zisco_container_id' => $container->id, 'scheduled_date' => now()->addDay()->toDateString(), 'status' => 'completed'])
            ->assertStatus(422);

        $this->assertSame(0, PickupSchedule::query()->count());
    }

    public function test_reschedule_open_schedule_only(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $schedule = PickupSchedule::factory()->overdue()->create();
        $newDate = now()->addDays(2)->toDateString();
        $payload = $this->payload('pickup-schedules', ['scheduled_date' => $newDate], $schedule->id);

        $response = $this->actingAs($user, 'sanctum')->patchJson("/api/v1/pickup-schedules/{$schedule->id}", $payload, $this->headers());

        $response->assertOk()
            ->assertJsonPath('data.attributes.scheduled_date', $newDate)
            ->assertJsonPath('data.attributes.is_overdue', false);
        $this->recordApiExample('v1', 'Pickup Schedules', 'Reschedule Pickup Schedule', 'PATCH', '/api/v1/pickup-schedules/{id}', $response, $payload);

        $audit = AuditLog::query()->where('event', 'pickup_schedule.rescheduled')->sole();
        $this->assertSame(['scheduled_date' => $newDate], $audit->new_values);

        $done = PickupSchedule::factory()->completed()->create();
        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/pickup-schedules/{$done->id}", $this->payload('pickup-schedules', ['scheduled_date' => $newDate], $done->id), $this->headers())
            ->assertStatus(409);
        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/pickup-schedules/{$schedule->id}", $this->payload('pickup-schedules', ['scheduled_date' => $newDate, 'amil_id' => 1], $schedule->id), $this->headers())
            ->assertStatus(422);
    }

    public function test_assign_and_change_collector(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $first = $this->amilAssignedTo($units['outlet']);
        $second = $this->amilAssignedTo($units['outlet']);
        $foreign = $this->amilAssignedTo($units['otherOutlet']);
        $schedule = PickupSchedule::factory()->create(['zisco_container_id' => $this->containerIn($units['outlet'])->id]);

        $assign = fn (int $amilId) => $this->actingAs($user, 'sanctum')->postJson(
            "/api/v1/pickup-schedules/{$schedule->id}/assign",
            $this->payload('pickup-schedules', ['amil_id' => $amilId], $schedule->id),
            $this->headers(),
        );

        $response = $assign($first->id)->assertOk()->assertJsonPath('data.relationships.amil.data.id', (string) $first->id);
        $this->recordApiExample('v1', 'Pickup Schedules', 'Assign Pickup Collector', 'POST', '/api/v1/pickup-schedules/{id}/assign', $response, $this->payload('pickup-schedules', ['amil_id' => $first->id], $schedule->id));

        $assign($second->id)->assertOk()->assertJsonPath('data.relationships.amil.data.id', (string) $second->id);
        $assign($foreign->id)->assertStatus(422)->assertJsonPath('errors.0.source.pointer', '/data/attributes/amil_id');

        Notification::assertSentTo($first->user, PickupScheduleAssignedNotification::class);
        Notification::assertSentTo($second->user, PickupScheduleAssignedNotification::class);
        $this->assertSame(2, AuditLog::query()->where('event', 'pickup_schedule.assigned')->count());

        $schedule->update(['status' => PickupSchedule::STATUS_COMPLETED]);
        $assign($first->id)->assertStatus(409);
    }

    public function test_actor_assigning_themselves_gets_no_notification(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $amil = Amil::factory()->create(['user_id' => $user->id]);
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        AmilAssignment::factory()->create(['organization_member_id' => $member->id, 'organization_unit_id' => $units['outlet']->id]);
        $schedule = PickupSchedule::factory()->create(['zisco_container_id' => $this->containerIn($units['outlet'])->id]);

        $this->actingAs($user, 'sanctum')->postJson(
            "/api/v1/pickup-schedules/{$schedule->id}/assign",
            $this->payload('pickup-schedules', ['amil_id' => $amil->id], $schedule->id),
            $this->headers(),
        )->assertOk();

        // Pelaku tidak menerima Notifikasi dari aksinya sendiri (InAppNotification::via() kosong).
        Notification::assertNotSentTo($user, PickupScheduleAssignedNotification::class);
    }

    public function test_bulk_assign_partial_success(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $amil = $this->amilAssignedTo($units['outlet']);
        $other = $this->amilAssignedTo($units['outlet']);

        $free = PickupSchedule::factory()->create(['zisco_container_id' => $this->containerIn($units['outlet'])->id]);
        $free2 = PickupSchedule::factory()->overdue()->create(['zisco_container_id' => $this->containerIn($units['outlet'])->id]);
        $taken = PickupSchedule::factory()->create(['zisco_container_id' => $this->containerIn($units['outlet'])->id, 'amil_id' => $other->id]);
        $done = PickupSchedule::factory()->completed()->create(['zisco_container_id' => $this->containerIn($units['outlet'])->id]);
        $foreign = PickupSchedule::factory()->create(['zisco_container_id' => $this->containerIn($units['otherOutlet'])->id]);

        $payload = $this->payload('pickup-schedule-assignments', [
            'amil_id' => $amil->id,
            'pickup_schedule_ids' => [$free->id, $free2->id, $taken->id, $done->id, $foreign->id],
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/pickup-schedules/bulk-assign', $payload, $this->headers());

        $response->assertOk()
            ->assertJsonPath('meta.assigned', 2)
            ->assertJsonPath('meta.skipped', [
                ['id' => $taken->id, 'reason' => 'already_assigned'],
                ['id' => $done->id, 'reason' => 'not_open'],
                ['id' => $foreign->id, 'reason' => 'not_found'],
            ])
            ->assertJsonCount(2, 'data');
        $this->recordApiExample('v1', 'Pickup Schedules', 'Bulk Assign Pickup Collector', 'POST', '/api/v1/pickup-schedules/bulk-assign', $response, $payload);

        $this->assertSame($amil->id, $free->fresh()->amil_id);
        $this->assertSame($amil->id, $free2->fresh()->amil_id);
        $this->assertSame($other->id, $taken->fresh()->amil_id);
        Notification::assertSentToTimes($amil->user, PickupScheduleAssignedNotification::class, 2);
    }

    public function test_bulk_assign_skips_schedules_where_collector_is_not_eligible(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = $this->amilAssignedTo($units['outlet']);
        $foreign = PickupSchedule::factory()->create(['zisco_container_id' => $this->containerIn($units['otherOutlet'])->id]);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/pickup-schedules/bulk-assign', $this->payload('pickup-schedule-assignments', [
            'amil_id' => $amil->id, 'pickup_schedule_ids' => [$foreign->id],
        ]), $this->headers())
            ->assertOk()
            ->assertJsonPath('meta.assigned', 0)
            ->assertJsonPath('meta.skipped.0.reason', 'collector_not_in_unit');

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/pickup-schedules/bulk-assign', $this->payload('pickup-schedule-assignments', [
            'amil_id' => $amil->id, 'pickup_schedule_ids' => [],
        ]), $this->headers())->assertStatus(422);
    }

    public function test_collector_options_by_unit_and_by_schedules(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $outletAmil = $this->amilAssignedTo($units['outlet']);
        $provinceAmil = $this->amilAssignedTo($units['province']);
        $this->amilAssignedTo($units['otherOutlet']);

        $ids = fn (string $query) => collect($this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/pickup-schedules/collector-options?'.$query, $this->headers())->assertOk()->json('data'))->pluck('id')->sort()->values()->all();

        $this->assertSame(collect([$outletAmil->id, $provinceAmil->id])->map(fn ($id) => (string) $id)->sort()->values()->all(), $ids('filter[organization_unit_id]='.$units['province']->id));

        $outletSchedule = PickupSchedule::factory()->create(['zisco_container_id' => $this->containerIn($units['outlet'])->id]);
        $provinceSchedule = PickupSchedule::factory()->create(['zisco_container_id' => $this->containerIn($units['province'])->id]);

        // Hanya Amil yang sah di semua unit jadwal terpilih (Gerai ⊂ Provinsi).
        $this->assertSame([(string) $outletAmil->id], $ids('filter[pickup_schedule_ids]='.$outletSchedule->id.','.$provinceSchedule->id));

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/pickup-schedules/collector-options?filter[organization_unit_id]='.$units['otherOutlet']->id, $this->headers())
            ->assertStatus(422);
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/pickup-schedules/collector-options', $this->headers())->assertStatus(422);
    }

    public function test_container_options_lists_active_containers_without_open_schedule(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $free = $this->containerIn($units['outlet']);
        $busy = $this->containerIn($units['outlet']);
        PickupSchedule::factory()->create(['zisco_container_id' => $busy->id]);
        $this->containerIn($units['outlet'], ['status' => ZiscoContainer::STATUS_WITHDRAWN]);
        $this->containerIn($units['otherOutlet']);

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/pickup-schedules/container-options', $this->headers())
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $free->id)
            ->assertJsonFragment(['type' => 'donaturs', 'id' => (string) $free->donatur_id]);
    }

    public function test_super_admin_role_gets_pickup_schedule_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $this->assertTrue($user->hasPermissionTo('pickup-schedule.view', 'web'));
        $this->assertTrue($user->hasPermissionTo('pickup-schedule.assign', 'web'));
    }
}
