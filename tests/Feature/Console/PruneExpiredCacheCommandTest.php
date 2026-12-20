<?php

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PruneExpiredCacheCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_expired_rows_are_deleted(): void
    {
        config(['cache.default' => 'database']);
        Cache::put('expired', 'x', 60);
        Cache::put('active', 'x', 7200);
        $this->travel(1)->hours();

        $this->artisan('cache:prune-expired')->assertSuccessful();

        $this->assertDatabaseCount('cache', 1);
        $this->assertTrue(Cache::has('active'));
    }
}
