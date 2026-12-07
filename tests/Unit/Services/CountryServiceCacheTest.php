<?php

namespace Tests\Unit\Services;

use App\Http\Services\CountryService;
use App\Models\Country\Country;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CountryServiceCacheTest extends TestCase
{
    use RefreshDatabase;

    private CountryService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->service = app(CountryService::class);
    }

    public function test_list_does_not_hit_database_on_repeated_call_with_same_filters(): void
    {
        Country::factory()->count(3)->create();

        $this->service->list([], 10, 1);

        DB::enableQueryLog();
        $cached = $this->service->list([], 10, 1);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(3, $cached->items());
        $this->assertSame([], $queries, 'Pemanggilan list() kedua dengan filter sama wajib diambil dari cache, bukan query ulang ke DB.');
    }

    public function test_list_cache_is_invalidated_after_country_updated(): void
    {
        $country = Country::factory()->create(['name' => 'Negara Lama']);

        $before = $this->service->list([], 10, 1);
        $this->assertSame('Negara Lama', $before->items()[0]->name);

        $country->update(['name' => 'Negara Baru']);

        $after = $this->service->list([], 10, 1);
        $this->assertSame('Negara Baru', $after->items()[0]->name);
    }

    public function test_list_cache_is_invalidated_after_country_deactivated(): void
    {
        $country = Country::factory()->create(['is_active' => true]);

        $activeOnly = $this->service->list(['is_active' => true], 10, 1);
        $this->assertCount(1, $activeOnly->items());

        $this->service->deactivate($country);

        $activeOnlyAfter = $this->service->list(['is_active' => true], 10, 1);
        $this->assertCount(0, $activeOnlyAfter->items());
    }

    public function test_list_recovers_when_cached_value_is_not_a_paginator(): void
    {
        Country::factory()->count(2)->create();

        // Simulasikan entry cache basi/korup (mis. hasil unserialize gagal jadi
        // __PHP_Incomplete_Class setelah class model di-rename/pindah namespace).
        $this->service->list([], 10, 1);
        $reflection = new \ReflectionMethod($this->service, 'masterDataListCacheKey');
        $reflection->setAccessible(true);
        $key = $reflection->invoke($this->service, [], 10, 1);
        Cache::put($key, 'not-a-paginator', 3600);

        $result = $this->service->list([], 10, 1);

        $this->assertCount(2, $result->items());
    }
}
