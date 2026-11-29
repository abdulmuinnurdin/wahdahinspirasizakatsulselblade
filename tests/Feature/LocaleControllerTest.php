<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
