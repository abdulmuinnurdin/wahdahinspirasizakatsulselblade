<?php

namespace Tests\Unit\Services;

use App\Http\Services\CodeGeneratorService;
use App\Models\Country\Country;
use App\Models\Province\Province;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PRD 18 (docs/prd/feature/18-master-data-code-auto-generate.md) BR-CODE-01/02. */
class CodeGeneratorServiceTest extends TestCase
{
    use RefreshDatabase;

    private CodeGeneratorService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(CodeGeneratorService::class);
    }

    public function test_first_sequential_code_in_an_empty_scope_starts_at_one(): void
    {
        $this->assertSame('0001', $this->service->nextSequential(Country::class));
    }

    public function test_next_sequential_code_continues_from_max_existing_suffix(): void
    {
        Country::factory()->create(['code' => '0001']);
        Country::factory()->create(['code' => '0002']);

        $this->assertSame('0003', $this->service->nextSequential(Country::class));
    }

    /** BR-CODE-01: MAX, bukan COUNT — baris tengah yang terhapus tidak membuat kode lama kepakai lagi. */
    public function test_next_sequential_code_ignores_deleted_gaps_and_continues_from_max(): void
    {
        Country::factory()->create(['code' => '0001']);
        $middle = Country::factory()->create(['code' => '0002']);
        Country::factory()->create(['code' => '0003']);
        $middle->delete();

        $this->assertSame('0004', $this->service->nextSequential(Country::class));
    }

    public function test_scope_columns_isolate_sequence_per_parent(): void
    {
        $countryA = Country::factory()->create(['code' => 'ID']);
        $countryB = Country::factory()->create(['code' => 'MY']);
        Province::factory()->create(['country_id' => $countryA->id, 'code' => 'ID-0001']);

        $this->assertSame('0002', $this->service->nextSequential(Province::class, ['country_id' => $countryA->id]));
        $this->assertSame('0001', $this->service->nextSequential(Province::class, ['country_id' => $countryB->id]));
    }

    public function test_codes_without_numeric_suffix_are_ignored(): void
    {
        Country::factory()->create(['code' => 'ID']);
        Country::factory()->create(['code' => 'MY']);

        $this->assertSame('0001', $this->service->nextSequential(Country::class));
    }
}
