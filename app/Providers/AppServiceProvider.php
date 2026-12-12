<?php

namespace App\Providers;

use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilAttendance\AmilAttendance;
use App\Models\AmilEmployment\AmilEmployment;
use App\Models\AnnualGoal\AnnualGoal;
use App\Models\AuditLog\AuditLog;
use App\Models\BusinessField\BusinessField;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Donatur\Donatur;
use App\Models\DocumentType\DocumentType;
use App\Models\DonaturType\DonaturType;
use App\Models\EducationLevel\EducationLevel;
use App\Models\EmploymentType\EmploymentType;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\LeaveType\LeaveType;
use App\Models\Mustahik\Mustahik;
use App\Models\Occupation\Occupation;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Position\Position;
use App\Models\Program\Program;
use App\Models\ProgramCluster\ProgramCluster;
use App\Models\ProgramField\ProgramField;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use App\Policies\Amil\AmilPolicy;
use App\Policies\AmilAssignment\AmilAssignmentPolicy;
use App\Policies\AmilAttendance\AmilAttendancePolicy;
use App\Policies\AmilEmployment\AmilEmploymentPolicy;
use App\Policies\AnnualGoal\AnnualGoalPolicy;
use App\Policies\AuditLog\AuditLogPolicy;
use App\Policies\BusinessField\BusinessFieldPolicy;
use App\Policies\City\CityPolicy;
use App\Policies\Country\CountryPolicy;
use App\Policies\Donatur\DonaturPolicy;
use App\Policies\DocumentType\DocumentTypePolicy;
use App\Policies\DonaturType\DonaturTypePolicy;
use App\Policies\EducationLevel\EducationLevelPolicy;
use App\Policies\EmploymentType\EmploymentTypePolicy;
use App\Policies\LeaveRequest\LeaveRequestPolicy;
use App\Policies\LeaveType\LeaveTypePolicy;
use App\Policies\Mustahik\MustahikPolicy;
use App\Policies\Occupation\OccupationPolicy;
use App\Policies\OrganizationMember\OrganizationMemberPolicy;
use App\Policies\OrganizationUnit\OrganizationUnitPolicy;
use App\Policies\Outlet\OutletPolicy;
use App\Policies\Position\PositionPolicy;
use App\Policies\Program\ProgramPolicy;
use App\Policies\ProgramCluster\ProgramClusterPolicy;
use App\Policies\ProgramField\ProgramFieldPolicy;
use App\Policies\Province\ProvincePolicy;
use App\Policies\Role\RolePolicy;
use App\Policies\User\UserPolicy;
use App\Policies\UserAccess\UserAccessPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        // Policy nested per folder model (msd-laravel-folder) tidak ter-auto-discover,
        // daftarkan manual (msd-laravel-authorization §3).
        Gate::policy(Amil::class, AmilPolicy::class);
        Gate::policy(OrganizationMember::class, OrganizationMemberPolicy::class);
        Gate::policy(AmilAssignment::class, AmilAssignmentPolicy::class);
        Gate::policy(AmilEmployment::class, AmilEmploymentPolicy::class);
        Gate::policy(EmploymentType::class, EmploymentTypePolicy::class);
        Gate::policy(EducationLevel::class, EducationLevelPolicy::class);
        Gate::policy(DocumentType::class, DocumentTypePolicy::class);
        Gate::policy(OrganizationUnit::class, OrganizationUnitPolicy::class);
        Gate::policy(Position::class, PositionPolicy::class);
        Gate::policy(Country::class, CountryPolicy::class);
        Gate::policy(Province::class, ProvincePolicy::class);
        Gate::policy(City::class, CityPolicy::class);
        Gate::policy(Outlet::class, OutletPolicy::class);
        Gate::policy(LeaveType::class, LeaveTypePolicy::class);
        Gate::policy(LeaveRequest::class, LeaveRequestPolicy::class);
        Gate::policy(AmilAttendance::class, AmilAttendancePolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(UserAccess::class, UserAccessPolicy::class);
        Gate::policy(DonaturType::class, DonaturTypePolicy::class);
        Gate::policy(Occupation::class, OccupationPolicy::class);
        Gate::policy(BusinessField::class, BusinessFieldPolicy::class);
        Gate::policy(Donatur::class, DonaturPolicy::class);
        Gate::policy(Mustahik::class, MustahikPolicy::class);
        Gate::policy(ProgramCluster::class, ProgramClusterPolicy::class);
        Gate::policy(ProgramField::class, ProgramFieldPolicy::class);
        Gate::policy(AnnualGoal::class, AnnualGoalPolicy::class);
        Gate::policy(Program::class, ProgramPolicy::class);

        Gate::define('log-viewer', function ($user) {
            return in_array($user->email, [
                'abdulmuinnudin@gmail.com',
            ]);
        });
    }
}
