<?php

namespace Tests\Feature\Console;

use App\Http\Services\NotificationService;
use App\Jobs\SendPickupMorningDigestJob;
use App\Models\Amil\Amil;
use App\Models\PickupSchedule\PickupSchedule;
use App\Notifications\PickupMorningDigestNotification;
use Illuminate\Bus\UniqueLock;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PickupMorningDigestCommandTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-12-22';

    private function scheduleFor(?Amil $amil, string $date, array $attributes = []): PickupSchedule
    {
        return PickupSchedule::factory()->create([
            'amil_id' => $amil?->id,
            'scheduled_date' => $date,
            ...$attributes,
        ]);
    }

    private function runDigest(): void
    {
        $this->artisan('penghimpunan:pickup-morning-digest', ['--date' => self::DATE])->assertSuccessful();
    }

    public function test_petugas_receives_one_digest_with_today_and_overdue_counts(): void
    {
        Notification::fake();
        $amil = Amil::factory()->create();
        $this->scheduleFor($amil, self::DATE);
        $this->scheduleFor($amil, '2026-12-20');
        $this->scheduleFor($amil, '2026-12-01');
        $this->scheduleFor($amil, '2026-12-23');

        $this->runDigest();

        Notification::assertSentToTimes($amil->user, PickupMorningDigestNotification::class, 1);
        Notification::assertSentTo($amil->user, PickupMorningDigestNotification::class, function ($notification) {
            return $notification->todayCount === 1
                && $notification->overdueCount === 2
                && $notification->date === self::DATE;
        });
    }

    public function test_digest_is_not_sent_when_petugas_has_no_today_or_overdue_schedule(): void
    {
        Notification::fake();
        $amil = Amil::factory()->create();
        $this->scheduleFor($amil, '2026-12-23');
        $this->scheduleFor($amil, self::DATE, ['status' => PickupSchedule::STATUS_COMPLETED, 'completed_at' => now(), 'collected_amount' => 0]);
        $this->scheduleFor($amil, '2026-12-20', ['status' => PickupSchedule::STATUS_POSTPONED, 'postponed_reason' => 'Rumah kosong']);

        $this->runDigest();

        Notification::assertNothingSent();
    }

    public function test_unassigned_schedules_are_ignored_and_each_petugas_gets_own_counts(): void
    {
        Notification::fake();
        $first = Amil::factory()->create();
        $second = Amil::factory()->create();
        $this->scheduleFor(null, self::DATE);
        $this->scheduleFor($first, self::DATE);
        $this->scheduleFor($second, '2026-12-21');

        $this->runDigest();

        Notification::assertSentTo($first->user, PickupMorningDigestNotification::class, fn ($n) => $n->todayCount === 1 && $n->overdueCount === 0);
        Notification::assertSentTo($second->user, PickupMorningDigestNotification::class, fn ($n) => $n->todayCount === 0 && $n->overdueCount === 1);
        Notification::assertCount(2);
    }

    public function test_deleted_account_is_skipped(): void
    {
        Notification::fake();
        $amil = Amil::factory()->create();
        $this->scheduleFor($amil, self::DATE);
        $amil->user->delete();

        $this->runDigest();

        Notification::assertNothingSent();
    }

    public function test_running_twice_on_same_day_sends_only_once(): void
    {
        Notification::fake();
        $amil = Amil::factory()->create();
        $this->scheduleFor($amil, self::DATE);

        $this->runDigest();
        $this->runDigest();

        Notification::assertSentToTimes($amil->user, PickupMorningDigestNotification::class, 1);
    }

    public function test_next_day_sends_again(): void
    {
        Notification::fake();
        $amil = Amil::factory()->create();
        $this->scheduleFor($amil, self::DATE);

        $this->runDigest();
        $this->artisan('penghimpunan:pickup-morning-digest', ['--date' => '2026-12-23'])->assertSuccessful();

        Notification::assertSentToTimes($amil->user, PickupMorningDigestNotification::class, 2);
    }

    public function test_job_still_holding_unique_lock_is_not_dispatched_again(): void
    {
        Queue::fake();
        $amil = Amil::factory()->create();
        $this->scheduleFor($amil, self::DATE);
        $lock = Cache::lock(UniqueLock::getKey(new SendPickupMorningDigestJob($amil->id, self::DATE)), 60);
        $this->assertTrue($lock->get());

        $this->runDigest();

        Queue::assertNotPushed(SendPickupMorningDigestJob::class);
        $lock->release();
    }

    public function test_job_is_unique_per_petugas_per_date(): void
    {
        $job = new SendPickupMorningDigestJob(7, self::DATE);

        $this->assertSame('pickup-morning-digest:7:'.self::DATE, $job->uniqueId());
        $this->assertSame((int) config('queue-uniqueness.default_ttl_seconds'), $job->uniqueFor);
    }

    public function test_default_date_follows_configured_timezone(): void
    {
        Notification::fake();
        config(['pickup-digest.timezone' => 'Asia/Makassar']);
        Carbon::setTestNow(Carbon::parse('2026-12-21 22:30:00', 'UTC')); // 06:30 WITA, 22 Des
        $amil = Amil::factory()->create();
        $this->scheduleFor($amil, self::DATE);

        $this->artisan('penghimpunan:pickup-morning-digest')->assertSuccessful();

        Notification::assertSentTo($amil->user, PickupMorningDigestNotification::class, fn ($n) => $n->date === self::DATE && $n->todayCount === 1);
        Carbon::setTestNow();
    }

    public function test_invalid_date_option_is_rejected(): void
    {
        $this->artisan('penghimpunan:pickup-morning-digest', ['--date' => '2026-13-40'])->assertExitCode(2);
    }

    public function test_command_is_scheduled_daily_at_configured_time(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event) => str_contains($event->command ?? '', 'penghimpunan:pickup-morning-digest'));

        $this->assertNotNull($event);
        [$hour, $minute] = array_map('intval', explode(':', config('pickup-digest.time')));
        $this->assertSame($minute.' '.$hour.' * * *', $event->expression);
        $this->assertSame(config('pickup-digest.timezone'), $event->timezone);
    }

    public function test_notification_renders_counts_in_recipient_language(): void
    {
        $payload = (new PickupMorningDigestNotification(3, 2, self::DATE))->payload();

        app()->setLocale('id');
        $id = app(NotificationService::class)->present($payload);
        app()->setLocale('en');
        $en = app(NotificationService::class)->present($payload);

        $this->assertStringContainsString('3 jadwal penjemputan', $id['body']);
        $this->assertStringContainsString('2 jadwal Terlambat', $id['body']);
        $this->assertStringContainsString('3 pickup schedule', $en['body']);
        $this->assertSame(route('penghimpunan.pickup-schedules.index'), $en['url']);
    }
}
