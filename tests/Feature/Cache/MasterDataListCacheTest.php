<?php

namespace Tests\Feature\Cache;

use App\Http\Services\CountryService;
use App\Models\Country\Country;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Sengaja memakai store `database` (default production), bukan `array` dari phpunit.xml:
 * increment() di store database tidak membuat key yang belum ada, perilaku yang tidak
 * terlihat di store `array`.
 */
class MasterDataListCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['cache.default' => 'database']);
        Cache::flush();
    }

    private function names(): array
    {
        return collect(app(CountryService::class)->list([], 10, 1)->items())->pluck('name')->all();
    }

    public function test_list_is_refreshed_after_model_changes(): void
    {
        $country = Country::factory()->create(['name' => 'Indonesia']);
        $this->assertSame(['Indonesia'], $this->names());

        $country->update(['name' => 'Malaysia']);
        $this->assertSame(['Malaysia'], $this->names());

        $country->update(['name' => 'Brunei']);
        $this->assertSame(['Brunei'], $this->names());

        $country->delete();
        $this->assertSame([], $this->names());
    }

    public function test_version_key_is_created_on_first_change(): void
    {
        Country::factory()->create();

        $this->assertSame(1, (int) Cache::get('masterdata:countries:list:version'));
    }

    public function test_version_key_increases_on_every_change(): void
    {
        $country = Country::factory()->create();
        $country->update(['name' => 'Malaysia']);
        $country->delete();

        $this->assertSame(3, (int) Cache::get('masterdata:countries:list:version'));
    }
}
