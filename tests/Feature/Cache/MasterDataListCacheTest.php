<?php

namespace Tests\Feature\Cache;

use App\Http\Services\AsnafCategoryService;
use App\Http\Services\CityService;
use App\Http\Services\CountryService;
use App\Http\Services\DistributionTypeService;
use App\Http\Services\FundSourceService;
use App\Http\Services\OutletService;
use App\Http\Services\ProgramClusterService;
use App\Http\Services\ProgramFieldService;
use App\Http\Services\ProvinceService;
use App\Models\AsnafCategory\AsnafCategory;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\DistributionType\DistributionType;
use App\Models\FundSource\FundSource;
use App\Models\Outlet\Outlet;
use App\Models\ProgramCluster\ProgramCluster;
use App\Models\ProgramField\ProgramField;
use App\Models\Province\Province;
use Database\Seeders\AsnafCategorySeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Sengaja memakai store `database` (default production), bukan `array` dari phpunit.xml:
 * increment() di store database tidak membuat key yang belum ada, dan get() menolak object
 * (cache.serializable_classes = false) — dua perilaku yang tidak terlihat di store `array`.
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

    /** @return array<string, array{class-string, class-string<Model>}> */
    public static function cachedLists(): array
    {
        return [
            'countries' => [CountryService::class, Country::class],
            'provinces' => [ProvinceService::class, Province::class],
            'cities' => [CityService::class, City::class],
            'outlets' => [OutletService::class, Outlet::class],
            'asnaf categories' => [AsnafCategoryService::class, AsnafCategory::class],
            'fund sources' => [FundSourceService::class, FundSource::class],
            'distribution types' => [DistributionTypeService::class, DistributionType::class],
            'program clusters' => [ProgramClusterService::class, ProgramCluster::class],
            'program fields' => [ProgramFieldService::class, ProgramField::class],
        ];
    }

    /** Jumlah query ke tabel data (selain tabel cache) selama callback. */
    private function countDataQueries(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $callback();
        DB::disableQueryLog();

        return collect(DB::getQueryLog())->reject(fn ($query) => str_contains($query['query'], '"cache"'))->count();
    }

    /** @param class-string<Model> $model */
    #[DataProvider('cachedLists')]
    public function test_list_is_cached_until_data_is_added_edited_or_deleted(string $service, string $model): void
    {
        $list = fn () => app($service)->list([], 10, 1);
        $names = fn () => collect($list()->items())->pluck('name')->all();

        $record = $model::factory()->create(['name' => 'Alpha']);
        $fresh = $list();

        $this->assertSame(0, $this->countDataQueries($list));
        $cached = $list();
        $this->assertEquals($fresh->total(), $cached->total());
        $this->assertInstanceOf($model, $cached->items()[0]);
        $this->assertTrue($cached->items()[0]->exists);
        $this->assertSame($fresh->items()[0]->toArray(), $cached->items()[0]->toArray());

        $added = $model::factory()->create(['name' => 'Beta']);
        $this->assertSame(['Alpha', 'Beta'], $names());

        $record->update(['name' => 'Gamma']);
        $this->assertSame(['Beta', 'Gamma'], $names());

        $added->delete();
        $this->assertSame(['Gamma'], $names());

        $this->assertSame(0, $this->countDataQueries($list));
    }

    public function test_province_list_with_country_is_refreshed_when_country_changes(): void
    {
        $country = Country::factory()->create(['name' => 'Indonesia']);
        Province::factory()->create(['country_id' => $country->id]);
        $countryName = fn () => app(ProvinceService::class)->list([], 10, 1, ['country'])->items()[0]->country->name;

        $this->assertSame('Indonesia', $countryName());
        $this->assertSame(0, $this->countDataQueries($countryName));

        $country->update(['name' => 'Malaysia']);

        $this->assertSame('Malaysia', $countryName());
    }

    public function test_different_filters_do_not_share_cache(): void
    {
        Country::factory()->create(['name' => 'Indonesia', 'is_active' => true]);
        Country::factory()->create(['name' => 'Malaysia', 'is_active' => false]);
        $service = app(CountryService::class);

        for ($i = 0; $i < 2; $i++) {
            $this->assertSame(2, $service->list([], 10, 1)->total());
            $this->assertSame('Indonesia', $service->list(['is_active' => true], 10, 1)->items()[0]->name);
            $this->assertSame('Malaysia', $service->list(['is_active' => false], 10, 1)->items()[0]->name);
        }
    }

    public function test_rolled_back_change_keeps_cache(): void
    {
        $country = Country::factory()->create(['name' => 'Indonesia']);
        $list = fn () => app(CountryService::class)->list([], 10, 1);
        $list();

        DB::beginTransaction();
        $country->update(['name' => 'Malaysia']);
        DB::rollBack();

        $this->assertSame(0, $this->countDataQueries($list));
        $this->assertSame('Indonesia', $list()->items()[0]->name);
    }

    public function test_seeding_without_model_events_refreshes_list(): void
    {
        $total = fn () => app(AsnafCategoryService::class)->list([], 10, 1)->total();
        $this->assertSame(0, $total());

        Model::withoutEvents(fn () => $this->seed(AsnafCategorySeeder::class));

        $this->assertGreaterThan(0, $total());
    }
}
