<?php

namespace Tests\Concerns;

use App\Models\AccessLevel\AccessLevel;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Database\Seeders\DonaturCategorySeeder;
use Spatie\Permission\Models\Permission;

/**
 * Helper test Transaksi Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md): hierarki
 * Pusat(Negara) → Provinsi → Kota → Gerai A, dan Gerai B sejajar di kota lain, plus user
 * Gerai dengan amanah aktif (BR-PHM-02) dan scope LOCAL ke Gerai-nya.
 *
 * Wajib dipakai bersama BuildsRegionalScope.
 */
trait BuildsPenghimpunanScenario
{
    /** @var array{country: OrganizationUnit, province: OrganizationUnit, outletA: OrganizationUnit, outletB: OrganizationUnit, outlets: array} */
    protected array $units;

    protected function buildPenghimpunanUnits(): void
    {
        // Tiga Jenis Dana (fund_type) dari seeder Kategori Donatur (PRD 22 §4.7).
        $this->seed(DonaturCategorySeeder::class);

        $province = $this->createProvinceWithOutlets(2);

        $this->units = [
            'country' => OrganizationUnit::query()->findOrFail($province['unit']->parent_id),
            'province' => $province['unit'],
            'outletA' => OrganizationUnit::query()->where('outlet_id', $province['outlets'][0]->id)->firstOrFail(),
            'outletB' => OrganizationUnit::query()->where('outlet_id', $province['outlets'][1]->id)->firstOrFail(),
            'outlets' => $province['outlets'],
        ];
    }

    /** User dengan scope LOCAL ke $unit dan (opsional) amanah aktif primer di unit itu. */
    protected function unitUser(OrganizationUnit $unit, array $permissions, bool $withAssignment = true): User
    {
        $user = User::factory()->create();

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $user->givePermissionTo($permissions);

        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => AccessLevel::query()->firstOrCreate(['code' => AccessLevel::LOCAL], ['name' => AccessLevel::LOCAL])->id,
            'organization_unit_id' => $unit->id,
            'is_active' => true,
        ]);

        if ($withAssignment) {
            $amil = Amil::factory()->create(['user_id' => $user->id]);
            $membership = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
            AmilAssignment::factory()->create([
                'organization_member_id' => $membership->id,
                'organization_unit_id' => $unit->id,
                'is_primary' => true,
            ]);
        }

        return $user;
    }

    protected function campaignFor(OrganizationUnit $unit, ?DonaturCategory $category = null, array $campaign = [], array $program = []): ProgramCampaign
    {
        $program = Program::factory()->create([
            'organization_unit_id' => $unit->id,
            'donatur_category_id' => $category?->id,
            ...$program,
        ]);

        return ProgramCampaign::factory()->create(['program_id' => $program->id, ...$campaign]);
    }

    protected function fundType(string $fundType): DonaturCategory
    {
        return DonaturCategory::query()->where('fund_type', $fundType)->sole();
    }

    protected function donaturIn(int $outletIndex): Donatur
    {
        return Donatur::factory()->forOutlet($this->units['outlets'][$outletIndex])->create();
    }

    protected function cashMethod(): PaymentMethod
    {
        return PaymentMethod::query()->firstOrCreate(
            ['group' => PaymentMethod::GROUP_CASH, 'name' => PaymentMethod::CASH_NAME],
            ['is_active' => true],
        );
    }
}
