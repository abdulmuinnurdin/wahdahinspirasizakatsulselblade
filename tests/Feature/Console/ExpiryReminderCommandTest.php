<?php

namespace Tests\Feature\Console;

use App\Models\Amil\Amil;
use App\Models\AmilCertification\AmilCertification;
use App\Models\AmilDocument\AmilDocument;
use App\Models\AmilEmployment\AmilEmployment;
use App\Models\Document\Document;
use App\Models\User;
use App\Notifications\ExpiryReminderDigestNotification;
use App\Notifications\ExpiryReminderNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class ExpiryReminderCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_employment_ending_in_exactly_30_days_triggers_reminder(): void
    {
        Notification::fake();
        $amil = Amil::factory()->create();
        AmilEmployment::factory()->create(['amil_id' => $amil->id, 'ends_at' => now()->addDays(30)->toDateString()]);

        $this->artisan('simpeg:expiry-reminder')->assertSuccessful();

        Notification::assertSentTo($amil->user, ExpiryReminderNotification::class);
    }

    public function test_certification_expiring_in_31_days_does_not_trigger_reminder_yet(): void
    {
        Notification::fake();
        $amil = Amil::factory()->create();
        AmilCertification::factory()->create(['amil_id' => $amil->id, 'expires_at' => now()->addDays(31)->toDateString()]);

        $this->artisan('simpeg:expiry-reminder')->assertSuccessful();

        Notification::assertNotSentTo($amil->user, ExpiryReminderNotification::class);
    }

    public function test_document_with_null_expires_at_does_not_trigger_reminder(): void
    {
        Notification::fake();
        $amil = Amil::factory()->create();
        $document = Document::factory()->create(['expires_at' => null]);
        AmilDocument::factory()->create(['amil_id' => $amil->id, 'document_id' => $document->id]);

        $this->artisan('simpeg:expiry-reminder')->assertSuccessful();

        Notification::assertNotSentTo($amil->user, ExpiryReminderNotification::class);
    }

    public function test_running_command_twice_same_day_does_not_send_duplicate_notification(): void
    {
        Notification::fake();
        $amil = Amil::factory()->create();
        AmilEmployment::factory()->create(['amil_id' => $amil->id, 'ends_at' => now()->addDays(30)->toDateString()]);

        $this->artisan('simpeg:expiry-reminder')->assertSuccessful();
        $this->artisan('simpeg:expiry-reminder')->assertSuccessful();

        Notification::assertSentToTimes($amil->user, ExpiryReminderNotification::class, 1);
    }

    public function test_hr_admin_with_amil_manage_permission_receives_digest(): void
    {
        Notification::fake();
        $hrAdmin = User::factory()->create();
        Permission::firstOrCreate(['name' => 'amil.manage', 'guard_name' => 'web']);
        $hrAdmin->givePermissionTo('amil.manage');

        $amil = Amil::factory()->create();
        AmilEmployment::factory()->create(['amil_id' => $amil->id, 'ends_at' => now()->addDays(30)->toDateString()]);

        $this->artisan('simpeg:expiry-reminder')->assertSuccessful();

        Notification::assertSentTo($hrAdmin, ExpiryReminderDigestNotification::class);
    }

    public function test_reminder_is_rendered_in_recipient_language_not_cron_locale(): void
    {
        App::setLocale('id');
        $amil = Amil::factory()->create();
        $amil->user->update(['language' => 'en']);
        AmilEmployment::factory()->create(['amil_id' => $amil->id, 'ends_at' => now()->addDays(30)->toDateString()]);

        $this->artisan('simpeg:expiry-reminder')->assertSuccessful();

        $reminder = $this->sentMailTo($amil->user->email, 'Reminder: your data is about to expire');
        $this->assertNotNull($reminder, 'English reminder was not sent');
        $this->assertStringContainsString('(Employment Contract)', $reminder->getTextBody() ?? $reminder->getHtmlBody());
    }

    public function test_digest_is_rendered_in_each_admin_language(): void
    {
        App::setLocale('en');
        Permission::firstOrCreate(['name' => 'amil.manage', 'guard_name' => 'web']);
        $hrAdmin = User::factory()->create(['language' => 'id']);
        $hrAdmin->givePermissionTo('amil.manage');
        $amil = Amil::factory()->create();
        AmilCertification::factory()->create(['amil_id' => $amil->id, 'expires_at' => now()->addDays(30)->toDateString()]);

        $this->artisan('simpeg:expiry-reminder')->assertSuccessful();

        $digest = $this->sentMailTo($hrAdmin->email, 'Rekap data yang akan kadaluarsa');
        $this->assertNotNull($digest, 'Indonesian digest was not sent');
        $this->assertStringContainsString('(Sertifikasi)', $digest->getTextBody() ?? $digest->getHtmlBody());
    }

    public function test_several_records_expiring_the_same_day_each_trigger_a_reminder(): void
    {
        Notification::fake();
        $amils = Amil::factory()->count(2)->create();
        foreach ($amils as $amil) {
            AmilEmployment::factory()->create(['amil_id' => $amil->id, 'ends_at' => now()->addDays(30)->toDateString()]);
        }

        $this->artisan('simpeg:expiry-reminder')->assertSuccessful();

        foreach ($amils as $amil) {
            Notification::assertSentTo($amil->user, ExpiryReminderNotification::class);
        }
    }

    public function test_reminder_is_also_stored_in_app_with_link_to_amil(): void
    {
        $amil = Amil::factory()->create();
        AmilEmployment::factory()->create(['amil_id' => $amil->id, 'ends_at' => now()->addDays(30)->toDateString()]);

        $this->artisan('simpeg:expiry-reminder')->assertSuccessful();

        $notification = $amil->user->notifications()->sole();
        $this->assertSame('expiry.reminder', $notification->type);
        $this->assertSame(['type' => 'amils', 'id' => $amil->id], $notification->data['resource']);
        $this->assertSame('amil.show', $notification->data['link']['route']);
        $this->assertSame(['key' => 'hr.expiry_reminder.source_employment'], $notification->data['body']['params']['source']);
    }

    public function test_digest_is_also_stored_in_app_with_item_count(): void
    {
        Permission::firstOrCreate(['name' => 'amil.manage', 'guard_name' => 'web']);
        $hrAdmin = User::factory()->create();
        $hrAdmin->givePermissionTo('amil.manage');
        foreach (Amil::factory()->count(2)->create() as $amil) {
            AmilEmployment::factory()->create(['amil_id' => $amil->id, 'ends_at' => now()->addDays(30)->toDateString()]);
        }

        $this->artisan('simpeg:expiry-reminder')->assertSuccessful();

        $notification = $hrAdmin->notifications()->sole();
        $this->assertSame('expiry.digest', $notification->type);
        $this->assertSame(2, $notification->data['body']['params']['count']);
    }

    private function sentMailTo(string $email, string $subject): ?Email
    {
        foreach (app('mailer')->getSymfonyTransport()->messages() as $sent) {
            $message = $sent->getOriginalMessage();
            $recipients = array_map(fn ($address) => $address->getAddress(), $message->getTo());

            if (in_array($email, $recipients, true) && $message->getSubject() === $subject) {
                return $message;
            }
        }

        return null;
    }
}
