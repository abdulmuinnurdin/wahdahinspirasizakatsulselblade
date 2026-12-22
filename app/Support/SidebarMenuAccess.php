<?php

namespace App\Support;

use App\Models\Amil\Amil;
use App\Models\AmilAttendance\AmilAttendance;
use App\Models\AnnualGoal\AnnualGoal;
use App\Models\AsnafCategory\AsnafCategory;
use App\Models\AuditLog\AuditLog;
use App\Models\BusinessField\BusinessField;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\DistributionType\DistributionType;
use App\Models\DocumentType\DocumentType;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\DonaturType\DonaturType;
use App\Models\EducationLevel\EducationLevel;
use App\Models\EmploymentType\EmploymentType;
use App\Models\FundSource\FundSource;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\LeaveType\LeaveType;
use App\Models\Mustahik\Mustahik;
use App\Models\Occupation\Occupation;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\Position\Position;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\ProgramCluster\ProgramCluster;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Models\ProgramField\ProgramField;
use App\Models\Province\Province;
use App\Models\ReceivingAccount\ReceivingAccount;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Menu sidebar yang boleh dilihat user. Ability di sini harus sama dengan yang dipanggil
 * controller halamannya (dijaga SidebarMenuAccessTest), supaya menu tidak mengarah ke 403.
 */
class SidebarMenuAccess
{
    /** Route halaman => [ability Policy, model]. */
    private const MENUS = [
        'access.users' => ['viewAny', User::class],
        'access.roles' => ['viewAny', Role::class],
        'access.user-accesses' => ['viewAny', UserAccess::class],
        'master-data.countries' => ['viewAny', Country::class],
        'master-data.provinces' => ['viewAny', Province::class],
        'master-data.cities' => ['viewAny', City::class],
        'master-data.outlets' => ['viewAny', Outlet::class],
        'master-data.organization-units' => ['viewAny', OrganizationUnit::class],
        'master-data.positions' => ['viewAny', Position::class],
        'master-data.employment-types' => ['viewAny', EmploymentType::class],
        'master-data.education-levels' => ['viewAny', EducationLevel::class],
        'master-data.document-types' => ['viewAny', DocumentType::class],
        'master-data.donatur-types' => ['viewAny', DonaturType::class],
        'master-data.donatur-categories' => ['viewAny', DonaturCategory::class],
        'master-data.occupations' => ['viewAny', Occupation::class],
        'master-data.business-fields' => ['viewAny', BusinessField::class],
        'master-data.payment-methods' => ['viewAny', PaymentMethod::class],
        'master-data.receiving-accounts' => ['viewAny', ReceivingAccount::class],
        'master-data.program-clusters' => ['viewAny', ProgramCluster::class],
        'master-data.program-fields' => ['viewAny', ProgramField::class],
        'master-data.asnaf-categories' => ['viewAny', AsnafCategory::class],
        'master-data.fund-sources' => ['viewAny', FundSource::class],
        'master-data.distribution-types' => ['viewAny', DistributionType::class],
        'program.annual-goals' => ['viewAny', AnnualGoal::class],
        'program.programs' => ['viewAny', Program::class],
        'program.campaigns' => ['viewAny', ProgramCampaign::class],
        'program.disbursements' => ['viewAny', ProgramDisbursement::class],
        'program.monitoring' => ['monitorAny', Program::class],
        'penghimpunan.pundi.index' => ['viewAny', ZiscoContainer::class],
        'penghimpunan.kotak-amal.index' => ['viewAny', ZiscoContainer::class],
        'penghimpunan.pickup-schedules.index' => ['viewAny', PickupSchedule::class],
        'penghimpunan.program-transactions.index' => ['viewAny', DonationTransaction::class],
        'penghimpunan.cancellation-requests.index' => ['viewAnyCancellation', DonationTransaction::class],
        'penghimpunan.verifications.index' => ['verifyAny', DonationTransaction::class],
        'administration.audit-logs' => ['viewAny', AuditLog::class],
        'amil.index' => ['viewAny', Amil::class],
        'donatur.index' => ['viewAny', Donatur::class],
        'mustahik.index' => ['viewAny', Mustahik::class],
        'hr.leave-requests' => ['openPage', LeaveRequest::class],
        'hr.leave-types' => ['viewAny', LeaveType::class],
        'hr.attendances' => ['openPage', AmilAttendance::class],
    ];

    /** @return list<string> */
    public function routes(): array
    {
        return array_keys(self::MENUS);
    }

    public function allows(string $route): bool
    {
        [$ability, $model] = self::MENUS[$route];

        return Gate::allows($ability, $model);
    }

    /** Grup menu tampil kalau minimal satu isinya tampil. Pola memakai wildcard, mis. `hr.*`. */
    public function any(string ...$patterns): bool
    {
        foreach ($this->routes() as $route) {
            if (Str::is($patterns, $route) && $this->allows($route)) {
                return true;
            }
        }

        return false;
    }
}
