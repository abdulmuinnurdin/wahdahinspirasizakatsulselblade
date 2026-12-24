<?php

namespace Tests\Unit\Services;

use App\Http\Services\DonaturCategoryService;
use App\Models\AuditLog\AuditLog;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Auto-add Kategori Donatur dari transaksi (docs/prd/feature/14-master-donatur.md FR-DNT-14, AC-DNT-21..23). */
class DonaturCategoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private DonaturCategoryService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(DonaturCategoryService::class);
    }

    private function donaturWith(DonaturCategory ...$categories): Donatur
    {
        $donatur = Donatur::factory()->create();

        foreach ($categories as $category) {
            $donatur->categories()->attach($category->id, [
                'source' => Donatur::CATEGORY_SOURCE_MANUAL,
                'added_at' => now(),
            ]);
        }

        return $donatur;
    }

    private function categoryIds(Donatur $donatur): array
    {
        return $donatur->categories()->pluck('donatur_categories.id')->sort()->values()->all();
    }

    public function test_adds_program_category_missing_from_donatur(): void
    {
        $zakat = DonaturCategory::factory()->create();
        $infaq = DonaturCategory::factory()->create();
        $donatur = $this->donaturWith($zakat);
        $program = Program::factory()->create(['donatur_category_id' => $infaq->id]);
        $transaction = ProgramCampaign::factory()->create(['program_id' => $program->id]);

        $this->assertTrue($this->service->attachFromProgram($donatur, $program, $transaction));

        $this->assertSame([$zakat->id, $infaq->id], $this->categoryIds($donatur));
        $this->assertDatabaseHas('donatur_donatur_category', [
            'donatur_id' => $donatur->id,
            'donatur_category_id' => $infaq->id,
            'source' => Donatur::CATEGORY_SOURCE_TRANSACTION,
        ]);

        $log = AuditLog::query()->where('event', 'donatur.category_added')->sole();
        $this->assertSame($donatur->id, (int) $log->auditable_id);
        $this->assertSame($infaq->id, $log->new_values['donatur_category_id']);
        $this->assertSame($program->id, $log->new_values['program_id']);
        $this->assertSame($transaction->id, $log->new_values['transaction_id']);
    }

    public function test_second_call_is_idempotent_and_keeps_other_categories(): void
    {
        $zakat = DonaturCategory::factory()->create();
        $infaq = DonaturCategory::factory()->create();
        $donatur = $this->donaturWith($zakat);
        $program = Program::factory()->create(['donatur_category_id' => $infaq->id]);

        $this->assertTrue($this->service->attachFromProgram($donatur, $program));
        $this->assertFalse($this->service->attachFromProgram($donatur, $program));

        $this->assertSame([$zakat->id, $infaq->id], $this->categoryIds($donatur));
        $this->assertSame(1, AuditLog::query()->where('event', 'donatur.category_added')->count());
    }

    public function test_category_already_chosen_manually_stays_manual(): void
    {
        $zakat = DonaturCategory::factory()->create();
        $donatur = $this->donaturWith($zakat);
        $program = Program::factory()->create(['donatur_category_id' => $zakat->id]);

        $this->assertFalse($this->service->attachFromProgram($donatur, $program));

        $this->assertDatabaseHas('donatur_donatur_category', [
            'donatur_id' => $donatur->id,
            'donatur_category_id' => $zakat->id,
            'source' => Donatur::CATEGORY_SOURCE_MANUAL,
        ]);
    }

    public function test_program_without_category_or_unrestricted_fund_changes_nothing(): void
    {
        $zakat = DonaturCategory::factory()->create();
        $donatur = $this->donaturWith($zakat);
        $program = Program::factory()->create(['donatur_category_id' => null]);

        $this->assertFalse($this->service->attachFromProgram($donatur, $program));
        $this->assertFalse($this->service->attachFromProgram($donatur, null));
        $this->assertFalse($this->service->attachFromCampaign($donatur, null));

        $this->assertSame([$zakat->id], $this->categoryIds($donatur));
        $this->assertSame(0, AuditLog::query()->where('event', 'donatur.category_added')->count());
    }

    public function test_attach_from_campaign_uses_the_campaign_program_category(): void
    {
        $infaq = DonaturCategory::factory()->create();
        $donatur = $this->donaturWith();
        $program = Program::factory()->create(['donatur_category_id' => $infaq->id]);
        $campaign = ProgramCampaign::factory()->create(['program_id' => $program->id]);

        $this->assertTrue($this->service->attachFromCampaign($donatur, $campaign));

        $this->assertSame([$infaq->id], $this->categoryIds($donatur));
    }

    /** BR-DNT-20: transaksi pemanggil gagal -> kategori ikut batal. */
    public function test_category_is_rolled_back_with_the_callers_transaction(): void
    {
        $infaq = DonaturCategory::factory()->create();
        $donatur = $this->donaturWith();
        $program = Program::factory()->create(['donatur_category_id' => $infaq->id]);

        try {
            DB::transaction(function () use ($donatur, $program) {
                $this->service->attachFromProgram($donatur, $program);

                throw new \RuntimeException('pencatatan transaksi gagal');
            });
        } catch (\RuntimeException) {
        }

        $this->assertSame([], $this->categoryIds($donatur));
        $this->assertSame(0, AuditLog::query()->where('event', 'donatur.category_added')->count());
    }

    /** BR-DNT-19: kategori Program yang sudah nonaktif dilewati. */
    public function test_inactive_program_category_is_skipped(): void
    {
        $zakat = DonaturCategory::factory()->create();
        $old = DonaturCategory::factory()->create(['is_active' => false]);
        $donatur = $this->donaturWith($zakat);
        $program = Program::factory()->create(['donatur_category_id' => $old->id]);

        $this->assertFalse($this->service->attachFromProgram($donatur, $program));

        $this->assertSame([$zakat->id], $this->categoryIds($donatur));
        $this->assertSame(0, AuditLog::query()->where('event', 'donatur.category_added')->count());
    }
}
