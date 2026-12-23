<?php

namespace Tests\Feature;

use App\Http\Services\AuditService;
use App\Models\AuditLog\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class LocaleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_switch_locale_and_session_is_updated(): void
    {
        $response = $this->post(route('locale.switch', ['locale' => 'en']));

        $response->assertRedirect();
        $response->assertSessionHas('locale', 'en');
    }

    public function test_authenticated_user_switching_locale_persists_to_database(): void
    {
        $user = User::factory()->create(['language' => 'id']);

        $this->actingAs($user)
            ->post(route('locale.switch', ['locale' => 'en']))
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'language' => 'en']);
    }

    public function test_switching_locale_records_language_changed_audit(): void
    {
        $user = User::factory()->create(['language' => 'id']);

        $this->actingAs($user)->post(route('locale.switch', ['locale' => 'en']));

        $log = AuditLog::query()->where('event', 'user.language_changed')->sole();
        $this->assertSame($user->id, $log->actor_id);
        $this->assertSame($user->id, $log->subject_user_id);
        $this->assertSame(['language' => 'id'], $log->old_values);
        $this->assertSame(['language' => 'en'], $log->new_values);
    }

    public function test_switching_to_the_current_locale_records_no_audit(): void
    {
        $user = User::factory()->create(['language' => 'en']);

        $this->actingAs($user)->post(route('locale.switch', ['locale' => 'en']));

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_guest_switching_locale_records_no_audit(): void
    {
        $this->post(route('locale.switch', ['locale' => 'en']));

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_language_stays_unchanged_when_audit_fails(): void
    {
        $user = User::factory()->create(['language' => 'id']);
        $this->mock(AuditService::class, function ($mock) {
            $mock->shouldReceive('log')->once()->andThrow(new RuntimeException('audit down'));
        });
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($user)->post(route('locale.switch', ['locale' => 'en']));
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('audit down', $e->getMessage());
        }

        $this->assertSame('id', $user->fresh()->language);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_switching_to_unsupported_locale_returns_422(): void
    {
        $response = $this->post(route('locale.switch', ['locale' => 'fr']));

        $response->assertStatus(422);
    }

    public function test_login_applies_users_stored_locale_automatically(): void
    {
        $user = User::factory()->create([
            'language' => 'en',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('locale', 'en');
    }
}
