<?php

namespace Tests\Feature\Api\V1;

use App\Models\DeviceToken\DeviceToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceTokenControllerTest extends TestCase
{
    use RefreshDatabase;

    private const HEADERS = ['Content-Type' => 'application/vnd.api+json', 'Accept' => 'application/vnd.api+json'];

    private const TOKEN = 'dXk3ZxYz:APA91bHun4MxP5egoKMwt2KZFBaFUH-1RYqx';

    private function payload(string $token = self::TOKEN, string $platform = 'android'): array
    {
        return ['data' => ['type' => 'device-tokens', 'attributes' => ['token' => $token, 'platform' => $platform]]];
    }

    public function test_guest_cannot_register_device(): void
    {
        $this->postJson('/api/v1/device-tokens', $this->payload(), self::HEADERS)->assertStatus(401);
    }

    public function test_user_registers_new_device(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/device-tokens', $this->payload(), self::HEADERS);

        $response->assertStatus(201)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'device-tokens')
            ->assertJsonPath('data.attributes.platform', 'android');
        $this->assertDatabaseHas('device_tokens', ['user_id' => $user->id, 'token' => self::TOKEN]);

        $this->recordApiExample('v1', 'Device Tokens', 'Register Device Token', 'POST', '/api/v1/device-tokens', $response, $this->payload());
    }

    public function test_registering_same_token_again_updates_instead_of_duplicating(): void
    {
        $user = User::factory()->create();
        DeviceToken::factory()->create(['user_id' => $user->id, 'token' => self::TOKEN, 'last_used_at' => now()->subWeek()]);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/device-tokens', $this->payload(), self::HEADERS)
            ->assertStatus(200);

        $this->assertSame(1, DeviceToken::query()->count());
        $this->assertTrue(DeviceToken::query()->sole()->last_used_at->isToday());
    }

    public function test_token_registered_by_another_user_moves_to_new_user(): void
    {
        $previousOwner = User::factory()->create();
        $newOwner = User::factory()->create();
        DeviceToken::factory()->create(['user_id' => $previousOwner->id, 'token' => self::TOKEN]);

        $this->actingAs($newOwner, 'sanctum')->postJson('/api/v1/device-tokens', $this->payload(), self::HEADERS)
            ->assertStatus(200);

        $this->assertSame($newOwner->id, DeviceToken::query()->sole()->user_id);
    }

    public function test_unsupported_platform_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/device-tokens', $this->payload(platform: 'symbian'), self::HEADERS)
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/platform');
    }

    public function test_user_unregisters_own_device(): void
    {
        $user = User::factory()->create();
        DeviceToken::factory()->create(['user_id' => $user->id, 'token' => self::TOKEN]);

        $response = $this->actingAs($user, 'sanctum')->deleteJson('/api/v1/device-tokens/'.self::TOKEN, [], self::HEADERS)
            ->assertNoContent();

        $this->assertSame(0, DeviceToken::query()->count());
        $this->recordApiExample('v1', 'Device Tokens', 'Unregister Device Token', 'DELETE', '/api/v1/device-tokens/{token}', $response);
    }

    public function test_user_cannot_unregister_device_of_another_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        DeviceToken::factory()->create(['user_id' => $owner->id, 'token' => self::TOKEN]);

        $this->actingAs($other, 'sanctum')->deleteJson('/api/v1/device-tokens/'.self::TOKEN, [], self::HEADERS)
            ->assertNoContent();

        $this->assertSame(1, DeviceToken::query()->count());
    }

    public function test_logout_all_removes_every_registered_device(): void
    {
        $user = User::factory()->create();
        DeviceToken::factory()->count(2)->create(['user_id' => $user->id]);
        $token = $user->createToken('android')->plainTextToken;

        $this->deleteJson('/api/v1/auth/logout-all', [], self::HEADERS + ['Authorization' => 'Bearer '.$token])
            ->assertNoContent();

        $this->assertSame(0, $user->deviceTokens()->count());
    }
}
