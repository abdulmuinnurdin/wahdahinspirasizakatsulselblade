<?php

namespace Tests\Feature\Console;

use App\Models\IdempotencyKey\IdempotencyKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PruneIdempotencyKeysCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_expired_keys_are_deleted(): void
    {
        foreach (['expired' => now()->subMinute(), 'active' => now()->addHour()] as $key => $expiresAt) {
            IdempotencyKey::query()->create([
                'key' => $key,
                'request_hash' => str_repeat('a', 64),
                'status' => IdempotencyKey::STATUS_COMPLETED,
                'expires_at' => $expiresAt,
            ]);
        }

        $this->artisan('idempotency:prune')->assertSuccessful();

        $this->assertSame(['active'], IdempotencyKey::query()->pluck('key')->all());
    }
}
