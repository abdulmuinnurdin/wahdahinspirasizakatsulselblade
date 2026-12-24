<?php

namespace App\Providers;

use App\Contracts\CampaignDonationSource;
use App\Contracts\PushGatewayContract;
use App\Contracts\WhatsappGatewayContract;
use App\Http\Services\DonationTransactionCampaignDonationSource;
use App\Http\Services\NullPushGatewayService;
use App\Http\Services\WhatsappWebJsGatewayService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilAttendance\AmilAttendance;
use App\Models\AmilEmployment\AmilEmployment;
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
use App\Models\OrganizationMember\OrganizationMember;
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
use App\Models\UserActivityLog\UserActivityLog;
use App\Models\ZiscoContainer\ZiscoContainer;
use App\Policies\Amil\AmilPolicy;
use App\Policies\AmilAssignment\AmilAssignmentPolicy;
use App\Policies\AmilAttendance\AmilAttendancePolicy;
use App\Policies\AmilEmployment\AmilEmploymentPolicy;
use App\Policies\AnnualGoal\AnnualGoalPolicy;
use App\Policies\AsnafCategory\AsnafCategoryPolicy;
use App\Policies\AuditLog\AuditLogPolicy;
use App\Policies\BusinessField\BusinessFieldPolicy;
use App\Policies\City\CityPolicy;
use App\Policies\Country\CountryPolicy;
use App\Policies\DistributionType\DistributionTypePolicy;
use App\Policies\DocumentType\DocumentTypePolicy;
use App\Policies\DonationTransaction\DonationTransactionPolicy;
use App\Policies\Donatur\DonaturPolicy;
use App\Policies\DonaturCategory\DonaturCategoryPolicy;
use App\Policies\DonaturType\DonaturTypePolicy;
use App\Policies\EducationLevel\EducationLevelPolicy;
use App\Policies\EmploymentType\EmploymentTypePolicy;
use App\Policies\FundSource\FundSourcePolicy;
use App\Policies\LeaveRequest\LeaveRequestPolicy;
use App\Policies\LeaveType\LeaveTypePolicy;
use App\Policies\Mustahik\MustahikPolicy;
use App\Policies\Occupation\OccupationPolicy;
use App\Policies\OrganizationMember\OrganizationMemberPolicy;
use App\Policies\OrganizationUnit\OrganizationUnitPolicy;
use App\Policies\Outlet\OutletPolicy;
use App\Policies\PaymentMethod\PaymentMethodPolicy;
use App\Policies\PickupSchedule\PickupSchedulePolicy;
use App\Policies\Position\PositionPolicy;
use App\Policies\Program\ProgramPolicy;
use App\Policies\ProgramCampaign\ProgramCampaignPolicy;
use App\Policies\ProgramCluster\ProgramClusterPolicy;
use App\Policies\ProgramDisbursement\ProgramDisbursementPolicy;
use App\Policies\ProgramField\ProgramFieldPolicy;
use App\Policies\Province\ProvincePolicy;
use App\Policies\ReceivingAccount\ReceivingAccountPolicy;
use App\Policies\Role\RolePolicy;
use App\Policies\User\UserPolicy;
use App\Policies\UserAccess\UserAccessPolicy;
use App\Policies\UserActivityLog\UserActivityLogPolicy;
use App\Policies\ZiscoContainer\ZiscoContainerPolicy;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Spatie\Permission\Models\Role;

/** Binding Contract ke implementasinya, pendaftaran Policy, Gate, dan rate limiter aplikasi. */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Total donasi per Campaign dari Transaksi Penghimpunan (PRD 16 §2.3, PRD 22 BR-PHM-31).
        $this->app->bind(CampaignDonationSource::class, DonationTransactionCampaignDonationSource::class);

        // PRD 13 FR-WA-01: provider WA (whatsapp-web.js self-hosted) di belakang Contract.
        $this->app->bind(WhatsappGatewayContract::class, WhatsappWebJsGatewayService::class);

        // PRD 21: driver Push dari config, supaya lokal/test tidak butuh kredensial FCM.
        $this->app->bind(PushGatewayContract::class, NullPushGatewayService::class);

        // PRD 09 §25 D-12: login, logout, konfirmasi password, dan 2FA memakai route aplikasi
        // sendiri (Auth::routes() + controller 2FA custom). Route bawaan Fortify (mis.
        // `POST user/confirm-password`) tetap terdaftar walau `features => []`, jadi dimatikan.
        Fortify::ignoreRoutes();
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
        Gate::policy(UserActivityLog::class, UserActivityLogPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(UserAccess::class, UserAccessPolicy::class);
        Gate::policy(DonaturType::class, DonaturTypePolicy::class);
        Gate::policy(DonaturCategory::class, DonaturCategoryPolicy::class);
        Gate::policy(PaymentMethod::class, PaymentMethodPolicy::class);
        Gate::policy(ReceivingAccount::class, ReceivingAccountPolicy::class);
        Gate::policy(ZiscoContainer::class, ZiscoContainerPolicy::class);
        Gate::policy(PickupSchedule::class, PickupSchedulePolicy::class);
        Gate::policy(Occupation::class, OccupationPolicy::class);
        Gate::policy(BusinessField::class, BusinessFieldPolicy::class);
        Gate::policy(Donatur::class, DonaturPolicy::class);
        Gate::policy(Mustahik::class, MustahikPolicy::class);
        Gate::policy(ProgramCluster::class, ProgramClusterPolicy::class);
        Gate::policy(ProgramField::class, ProgramFieldPolicy::class);
        Gate::policy(AsnafCategory::class, AsnafCategoryPolicy::class);
        Gate::policy(FundSource::class, FundSourcePolicy::class);
        Gate::policy(DistributionType::class, DistributionTypePolicy::class);
        Gate::policy(AnnualGoal::class, AnnualGoalPolicy::class);
        Gate::policy(Program::class, ProgramPolicy::class);
        Gate::policy(ProgramCampaign::class, ProgramCampaignPolicy::class);
        Gate::policy(ProgramDisbursement::class, ProgramDisbursementPolicy::class);
        Gate::policy(DonationTransaction::class, DonationTransactionPolicy::class);

        Gate::define('log-viewer', function ($user) {
            return in_array($user->email, [
                'abdulmuinnudin@gmail.com',
            ]);
        });

        // Limiter pertama di project ini (msd-laravel-rate-limiting). Key by email, fallback
        // IP — mencegah credential-stuffing tanpa menebak 2FA sama sekali.
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower((string) $request->input('data.attributes.email', $request->input('email')))
                .'|'.$request->ip();

            return Limit::perMinutes(
                config('rate-limit.login.decay_minutes'),
                config('rate-limit.login.max_attempts'),
            )->by($key)->response(function (Request $request, array $headers) {
                // Lockout login API dicatat lewat event yang sama dengan web (AC-ACT-01).
                // Melempar exception bawaan supaya response 429 tidak berubah.
                event(new Lockout($request));

                throw new ThrottleRequestsException('Too Many Attempts.', null, $headers);
            });
        });

        // Key by challenge token (bukan IP saja) — penyerang dengan password valid yang
        // hanya perlu menebak kode 2FA harus dibatasi per-challenge, bukan per-IP.
        RateLimiter::for('two-factor-verify', function (Request $request) {
            $key = (string) $request->input('data.attributes.challenge_token', $request->input('challenge_token'));

            return Limit::perMinutes(
                config('rate-limit.two_factor_verify.decay_minutes'),
                config('rate-limit.two_factor_verify.max_attempts'),
            )->by($key !== '' ? $key : $request->ip());
        });

        // Dipasang di seluruh grup API bisnis (routes/api.php); hanya request tulis yang
        // dihitung, supaya halaman dengan banyak dropdown/list (GET) tidak ikut terblokir.
        RateLimiter::for('api-write', function (Request $request) {
            if ($request->isMethodSafe()) {
                return Limit::none();
            }

            return Limit::perMinutes(
                config('rate-limit.api_write.decay_minutes'),
                config('rate-limit.api_write.max_attempts'),
            )->by($request->user()?->id ?: $request->ip());
        });

        // Endpoint API Android: GET juga dihitung (polling/refresh client mobile), per user.
        RateLimiter::for('api-mobile', function (Request $request) {
            return Limit::perMinutes(
                config('rate-limit.api_mobile.decay_minutes'),
                config('rate-limit.api_mobile.max_attempts'),
            )->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinutes(
                config('rate-limit.password_reset.decay_minutes'),
                config('rate-limit.password_reset.max_attempts'),
            )->by(Str::lower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('email-verification', function (Request $request) {
            return Limit::perMinutes(
                config('rate-limit.email_verification.decay_minutes'),
                config('rate-limit.email_verification.max_attempts'),
            )->by($request->user()?->id ?: $request->ip());
        });

        // Export Excel Audit Trail (§25 D-07): sinkron, jadi dibatasi per user.
        RateLimiter::for('audit-export', function (Request $request) {
            return Limit::perMinutes(
                config('rate-limit.audit_export.decay_minutes'),
                config('rate-limit.audit_export.max_attempts'),
            )->by($request->user()?->id ?: $request->ip());
        });

        // Export Excel Penghimpunan (PRD 22 §15 CR-E-02): sinkron, jadi dibatasi per user.
        RateLimiter::for('penghimpunan-export', function (Request $request) {
            return Limit::perMinutes(
                config('rate-limit.penghimpunan_export.decay_minutes'),
                config('rate-limit.penghimpunan_export.max_attempts'),
            )->by($request->user()?->id ?: $request->ip());
        });
    }
}
