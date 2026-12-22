<?php

namespace Tests\Feature\Program;

use App\Models\AnnualGoal\AnnualGoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/** Halaman Dashboard Monitoring Program (FR-PRG-10): pilihan filter. */
class ProgramMonitoringPageTest extends TestCase
{
    use BuildsRegionalScope, RefreshDatabase;

    public function test_unit_filter_only_lists_units_in_user_scope(): void
    {
        $provinceA = $this->createProvinceWithOutlets();
        $provinceB = $this->createProvinceWithOutlets();
        $user = $this->userWithProvinceScope($provinceA['unit'], ['program.view', 'program-disbursement.view']);

        $units = $this->actingAs($user)->get(route('program.monitoring'))->assertOk()->viewData('units');

        $this->assertTrue($units->has($provinceA['unit']->id));
        $this->assertFalse($units->has($provinceB['unit']->id));
    }

    public function test_default_year_is_current_year_or_latest_goal(): void
    {
        $this->travelTo('2026-12-16');
        $user = $this->userWithProvinceScope($this->createProvinceWithOutlets()['unit'], ['program.view', 'program-disbursement.view']);
        $this->actingAs($user);

        $this->get(route('program.monitoring'))->assertOk()->assertViewHas('defaultYear', null);

        AnnualGoal::factory()->create(['year' => 2028]);
        $this->get(route('program.monitoring'))->assertViewHas('defaultYear', 2028);

        AnnualGoal::factory()->create(['year' => 2026]);
        $this->get(route('program.monitoring'))->assertViewHas('defaultYear', 2026);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('program.monitoring'))->assertRedirect(route('login'));
    }
}
