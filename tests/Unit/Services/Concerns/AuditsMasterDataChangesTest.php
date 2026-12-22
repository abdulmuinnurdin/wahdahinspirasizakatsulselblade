<?php

namespace Tests\Unit\Services\Concerns;

use App\Http\Services\AsnafCategoryService;
use App\Http\Services\AuditService;
use App\Http\Services\BusinessFieldService;
use App\Http\Services\CityService;
use App\Http\Services\CountryService;
use App\Http\Services\DistributionTypeService;
use App\Http\Services\DocumentTypeService;
use App\Http\Services\DonaturCategoryService;
use App\Http\Services\DonaturTypeService;
use App\Http\Services\EducationLevelService;
use App\Http\Services\EmploymentTypeService;
use App\Http\Services\FundSourceService;
use App\Http\Services\LeaveTypeService;
use App\Http\Services\OccupationService;
use App\Http\Services\OutletService;
use App\Http\Services\PaymentMethodService;
use App\Http\Services\PositionService;
use App\Http\Services\ProgramClusterService;
use App\Http\Services\ProgramFieldService;
use App\Http\Services\ProvinceService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AsnafCategory\AsnafCategory;
use App\Models\AuditLog\AuditLog;
use App\Models\BusinessField\BusinessField;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\DistributionType\DistributionType;
use App\Models\DocumentType\DocumentType;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\DonaturType\DonaturType;
use App\Models\EducationLevel\EducationLevel;
use App\Models\EmploymentType\EmploymentType;
use App\Models\FundSource\FundSource;
use App\Models\LeaveType\LeaveType;
use App\Models\Occupation\Occupation;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\Position\Position;
use App\Models\ProgramCluster\ProgramCluster;
use App\Models\ProgramField\ProgramField;
use App\Models\Province\Province;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/** FR-ACT-05 §17.2: Perubahan Data master data `master.{entity}.*`. */
class AuditsMasterDataChangesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, class-string, class-string<Model>}> */
    public static function masterDataProvider(): array
    {
        return [
            'country' => ['country', CountryService::class, Country::class],
            'province' => ['province', ProvinceService::class, Province::class],
            'city' => ['city', CityService::class, City::class],
            'outlet' => ['outlet', OutletService::class, Outlet::class],
            'position' => ['position', PositionService::class, Position::class],
            'employment_type' => ['employment_type', EmploymentTypeService::class, EmploymentType::class],
            'education_level' => ['education_level', EducationLevelService::class, EducationLevel::class],
            'document_type' => ['document_type', DocumentTypeService::class, DocumentType::class],
            'leave_type' => ['leave_type', LeaveTypeService::class, LeaveType::class],
            'donatur_type' => ['donatur_type', DonaturTypeService::class, DonaturType::class],
            'occupation' => ['occupation', OccupationService::class, Occupation::class],
            'business_field' => ['business_field', BusinessFieldService::class, BusinessField::class],
            'program_cluster' => ['program_cluster', ProgramClusterService::class, ProgramCluster::class],
            'program_field' => ['program_field', ProgramFieldService::class, ProgramField::class],
            'asnaf_category' => ['asnaf_category', AsnafCategoryService::class, AsnafCategory::class],
            'fund_source' => ['fund_source', FundSourceService::class, FundSource::class],
            'distribution_type' => ['distribution_type', DistributionTypeService::class, DistributionType::class],
            // Master data baru di luar katalog §17.2 dengan bentuk create/update/activate/deactivate yang sama.
            'payment_method' => ['payment_method', PaymentMethodService::class, PaymentMethod::class],
            'donatur_category' => ['donatur_category', DonaturCategoryService::class, DonaturCategory::class],
        ];
    }

    /** @param class-string<Model> $modelClass */
    #[DataProvider('masterDataProvider')]
    public function test_create_records_created_event(string $entity, string $serviceClass, string $modelClass): void
    {
        $attributes = $modelClass::factory()->raw();

        $model = app($serviceClass)->create($attributes);

        $log = $this->latestLogFor($model);
        $this->assertSame("master.{$entity}.created", $log->event);
        $this->assertNull($log->old_values);
        $this->assertSame($attributes['name'], $log->new_values['name']);
        $this->assertArrayNotHasKey('updated_at', $log->new_values);
    }

    /** @param class-string<Model> $modelClass */
    #[DataProvider('masterDataProvider')]
    public function test_update_records_only_changed_fields_with_their_previous_values(string $entity, string $serviceClass, string $modelClass): void
    {
        $model = $modelClass::factory()->create(['name' => 'Nama Lama']);

        app($serviceClass)->update($model, ['name' => 'Nama Baru', 'is_active' => $model->is_active]);

        $log = $this->latestLogFor($model);
        $this->assertSame("master.{$entity}.updated", $log->event);
        $this->assertSame(['name' => 'Nama Lama'], $log->old_values);
        $this->assertSame(['name' => 'Nama Baru'], $log->new_values);
    }

    public function test_update_without_changes_writes_no_audit_row(): void
    {
        $country = Country::factory()->create(['name' => 'Indonesia']);

        app(CountryService::class)->update($country, ['name' => 'Indonesia']);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_deactivate_and_activate_record_only_the_status(): void
    {
        $country = Country::factory()->create(['is_active' => true]);
        $service = app(CountryService::class);

        $service->deactivate($country);
        $deactivated = $this->latestLogFor($country);
        $service->activate($country);
        $activated = $this->latestLogFor($country);

        $this->assertSame('master.country.deactivated', $deactivated->event);
        $this->assertSame(['is_active' => true], $deactivated->old_values);
        $this->assertSame(['is_active' => false], $deactivated->new_values);
        $this->assertSame('master.country.activated', $activated->event);
        $this->assertSame(['is_active' => false], $activated->old_values);
        $this->assertSame(['is_active' => true], $activated->new_values);
    }

    public function test_deactivating_a_leave_type_records_the_status_change(): void
    {
        $leaveType = LeaveType::factory()->create(['is_active' => true]);

        app(LeaveTypeService::class)->deactivate($leaveType);

        $log = $this->latestLogFor($leaveType);
        $this->assertSame('master.leave_type.deactivated', $log->event);
        $this->assertSame(['is_active' => true], $log->old_values);
        $this->assertSame(['is_active' => false], $log->new_values);
    }

    public function test_position_audit_includes_eligible_unit_type_changes(): void
    {
        $service = app(PositionService::class);
        $position = $service->create(Position::factory()->raw() + ['eligible_unit_types' => [OrganizationUnit::TYPE_OUTLET]]);

        $service->update($position, ['eligible_unit_types' => [OrganizationUnit::TYPE_OUTLET, OrganizationUnit::TYPE_CITY]]);

        $logs = AuditLog::query()->where('auditable_type', Position::class)->orderBy('id')->get();
        $this->assertSame([OrganizationUnit::TYPE_OUTLET], $logs[0]->new_values['eligible_unit_types']);
        $this->assertSame('master.position.updated', $logs[1]->event);
        $this->assertSame(['eligible_unit_types' => [OrganizationUnit::TYPE_OUTLET]], $logs[1]->old_values);
        $this->assertSame(['eligible_unit_types' => [OrganizationUnit::TYPE_CITY, OrganizationUnit::TYPE_OUTLET]], $logs[1]->new_values);
    }

    public function test_activating_a_fund_source_records_the_status_change(): void
    {
        $fundSource = FundSource::factory()->create(['is_active' => false]);

        app(FundSourceService::class)->activate($fundSource);

        $log = $this->latestLogFor($fundSource);
        $this->assertSame('master.fund_source.activated', $log->event);
        $this->assertSame(['is_active' => false], $log->old_values);
        $this->assertSame(['is_active' => true], $log->new_values);
    }

    public function test_activating_an_active_record_writes_no_audit_row(): void
    {
        $outlet = Outlet::factory()->create(['is_active' => true]);

        app(OutletService::class)->activate($outlet);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    /** BR-ACT-16: wilayah tanpa unit tidak memakai unit Pelaku, jadi hanya terlihat scope ALL. */
    public function test_global_master_data_row_has_no_unit_even_when_the_actor_has_one(): void
    {
        $this->actingAs($this->actorWithActiveAssignmentIn(OrganizationUnit::factory()->create()));

        $country = app(CountryService::class)->create(Country::factory()->raw());

        $this->assertNull($this->latestLogFor($country)->organization_unit_id);
    }

    public function test_region_mapped_to_an_organization_unit_uses_that_unit(): void
    {
        $this->actingAs($this->actorWithActiveAssignmentIn(OrganizationUnit::factory()->create()));
        $city = City::factory()->create();
        $cityUnit = OrganizationUnit::factory()->create(['unit_type' => OrganizationUnit::TYPE_CITY, 'city_id' => $city->id]);

        app(CityService::class)->update($city, ['name' => 'Kota Baru']);

        $this->assertSame($cityUnit->id, $this->latestLogFor($city)->organization_unit_id);
    }

    /** BR-AUD-03: audit dan mutasi satu transaction — audit gagal, data ikut batal. */
    public function test_failed_audit_rolls_back_the_master_data_change(): void
    {
        $country = Country::factory()->create(['name' => 'Nama Lama']);
        $this->mock(AuditService::class)->shouldReceive('log')->andThrow(new RuntimeException('audit down'));

        try {
            app(CountryService::class)->update($country, ['name' => 'Nama Baru']);
            $this->fail('Expected the audit failure to bubble up.');
        } catch (RuntimeException) {
        }

        $this->assertSame('Nama Lama', $country->fresh()->name);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /** Cache list tetap di-refresh setelah commit seperti sebelum audit ditambahkan. */
    public function test_audited_update_still_refreshes_the_master_data_list_cache(): void
    {
        Cache::flush();
        $country = Country::factory()->create(['name' => 'Nama Lama']);
        $service = app(CountryService::class);
        $service->list([], 10, 1);

        $service->update($country, ['name' => 'Nama Baru']);

        $this->assertSame('Nama Baru', $service->list([], 10, 1)->items()[0]->name);
    }

    private function latestLogFor(Model $model): AuditLog
    {
        return AuditLog::query()
            ->where('auditable_type', $model::class)
            ->where('auditable_id', $model->getKey())
            ->latest('id')
            ->firstOrFail();
    }

    private function actorWithActiveAssignmentIn(OrganizationUnit $unit): User
    {
        $actor = User::factory()->create();
        $amil = Amil::factory()->create(['user_id' => $actor->id]);
        AmilAssignment::factory()->create([
            'organization_member_id' => OrganizationMember::factory()->create(['amil_id' => $amil->id])->id,
            'organization_unit_id' => $unit->id,
            'is_primary' => true,
        ]);

        return $actor;
    }
}
