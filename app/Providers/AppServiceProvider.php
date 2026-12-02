<?php

namespace App\Providers;

use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilEmployment\AmilEmployment;
use App\Models\DocumentType\DocumentType;
use App\Models\EducationLevel\EducationLevel;
use App\Models\EmploymentType\EmploymentType;
use App\Models\OrganizationMember\OrganizationMember;
use App\Policies\Amil\AmilPolicy;
use App\Policies\AmilAssignment\AmilAssignmentPolicy;
use App\Policies\AmilEmployment\AmilEmploymentPolicy;
use App\Policies\DocumentType\DocumentTypePolicy;
use App\Policies\EducationLevel\EducationLevelPolicy;
use App\Policies\EmploymentType\EmploymentTypePolicy;
use App\Policies\OrganizationMember\OrganizationMemberPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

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

        Gate::define('viewLogViewer', function ($user) {
            return in_array($user->email, [
                'abdulmuinnudin@gmail.com',
            ]);
        });
    }
}
