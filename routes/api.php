<?php

use App\Http\Controllers\Api\V1\Access\AccessLevelController;
use App\Http\Controllers\Api\V1\Access\PermissionController;
use App\Http\Controllers\Api\V1\Access\RoleController;
use App\Http\Controllers\Api\V1\Access\UserAccessController;
use App\Http\Controllers\Api\V1\Access\UserController;
use App\Http\Controllers\Api\V1\Administration\AuditLogController;
use App\Http\Controllers\Api\V1\Administration\UserActivityLogController;
use App\Http\Controllers\Api\V1\Amil\AmilAddressController;
use App\Http\Controllers\Api\V1\Amil\AmilAvatarController;
use App\Http\Controllers\Api\V1\Amil\AmilCertificationController;
use App\Http\Controllers\Api\V1\Amil\AmilController;
use App\Http\Controllers\Api\V1\Amil\AmilDocumentController;
use App\Http\Controllers\Api\V1\Amil\AmilEducationController;
use App\Http\Controllers\Api\V1\Amil\AmilFamilyMemberController;
use App\Http\Controllers\Api\V1\Amil\AmilPasswordController;
use App\Http\Controllers\Api\V1\Amil\AmilTrainingController;
use App\Http\Controllers\Api\V1\Amil\AssignmentController;
use App\Http\Controllers\Api\V1\Amil\EmploymentController;
use App\Http\Controllers\Api\V1\Amil\MembershipController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ContextController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\Donatur\DonaturController;
use App\Http\Controllers\Api\V1\Hr\AttendanceController;
use App\Http\Controllers\Api\V1\Hr\LeaveRequestController;
use App\Http\Controllers\Api\V1\Hr\LeaveTypeController;
use App\Http\Controllers\Api\V1\MasterData\AsnafCategoryController;
use App\Http\Controllers\Api\V1\MasterData\BusinessFieldController;
use App\Http\Controllers\Api\V1\MasterData\CityController;
use App\Http\Controllers\Api\V1\MasterData\CountryController;
use App\Http\Controllers\Api\V1\MasterData\DistributionTypeController;
use App\Http\Controllers\Api\V1\MasterData\DocumentTypeController;
use App\Http\Controllers\Api\V1\MasterData\DonaturCategoryController;
use App\Http\Controllers\Api\V1\MasterData\DonaturTypeController;
use App\Http\Controllers\Api\V1\MasterData\EducationLevelController;
use App\Http\Controllers\Api\V1\MasterData\EmploymentTypeController;
use App\Http\Controllers\Api\V1\MasterData\FundSourceController;
use App\Http\Controllers\Api\V1\MasterData\OccupationController;
use App\Http\Controllers\Api\V1\MasterData\OrganizationUnitController;
use App\Http\Controllers\Api\V1\MasterData\OrganizationUnitLogoController;
use App\Http\Controllers\Api\V1\MasterData\OutletController;
use App\Http\Controllers\Api\V1\MasterData\PaymentMethodController;
use App\Http\Controllers\Api\V1\MasterData\PositionController;
use App\Http\Controllers\Api\V1\MasterData\ProgramClusterController;
use App\Http\Controllers\Api\V1\MasterData\ProgramFieldController;
use App\Http\Controllers\Api\V1\MasterData\ProvinceController;
use App\Http\Controllers\Api\V1\MasterData\ReceivingAccountController;
use App\Http\Controllers\Api\V1\Mustahik\MustahikController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\Penghimpunan\DonationTransactionCancellationController;
use App\Http\Controllers\Api\V1\Penghimpunan\DonationTransactionController;
use App\Http\Controllers\Api\V1\Penghimpunan\DonationTransactionVerificationController;
use App\Http\Controllers\Api\V1\Penghimpunan\MobileDonationTransactionController;
use App\Http\Controllers\Api\V1\Penghimpunan\MobilePickupScheduleController;
use App\Http\Controllers\Api\V1\Penghimpunan\PickupScheduleController;
use App\Http\Controllers\Api\V1\Penghimpunan\ZiscoContainerController;
use App\Http\Controllers\Api\V1\Program\AnnualGoalController;
use App\Http\Controllers\Api\V1\Program\ProgramCampaignController;
use App\Http\Controllers\Api\V1\Program\ProgramController;
use App\Http\Controllers\Api\V1\Program\ProgramDisbursementController;
use App\Http\Controllers\Api\V1\Program\ProgramMonitoringController;
use App\Http\Controllers\Api\V1\TwoFactorController;
use App\Http\Middleware\EnforceJsonApi;
use App\Http\Middleware\RecordDetailView;
use Illuminate\Support\Facades\Route;

Route::middleware(EnforceJsonApi::class)
    ->prefix('v1')
    ->group(function () {
        Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

        // Pre-auth (challenge berjalan SEBELUM token diterbitkan, lihat AuthenticateUser).
        Route::post('/auth/two-factor-challenge', [AuthController::class, 'twoFactorChallenge'])
            ->middleware('throttle:two-factor-verify');
        Route::post('/auth/two-factor-challenge/resend', [AuthController::class, 'resendTwoFactorCode'])
            ->middleware('throttle:two-factor-verify');

        // `verified` (OQ-LGN-03): endpoint bisnis butuh email terverifikasi (403 kalau belum).
        // Endpoint akun milik user sendiri (/auth/*) dikecualikan supaya user yang belum
        // verifikasi tetap bisa cek profil, logout, dan mengelola 2FA.
        // `activity.action`: aksi tulis user login dicatat ke Audit Trail (FR-ACT-04, BR-ACT-07).
        Route::middleware(['auth:sanctum', 'verified', 'throttle:api-write', 'activity.action'])->group(function () {
            Route::withoutMiddleware('verified')->group(function () {
                Route::get('/auth/me', [AuthController::class, 'me']);
                Route::delete('/auth/logout', [AuthController::class, 'logout']);
                // OQ-LGN-04: cabut SEMUA token milik user (device hilang/dicuri).
                Route::delete('/auth/logout-all', [AuthController::class, 'logoutAll']);

                // Self-service 2FA (akun milik user yang login sendiri, tidak ada :id).
                Route::post('/auth/two-factor/totp/setup', [TwoFactorController::class, 'setupTotp']);
                Route::post('/auth/two-factor/email/setup', [TwoFactorController::class, 'setupEmail']);
                Route::post('/auth/two-factor/confirm', [TwoFactorController::class, 'confirm']);
                Route::delete('/auth/two-factor', [TwoFactorController::class, 'disable']);
                Route::post('/auth/two-factor/recovery-codes/regenerate', [TwoFactorController::class, 'regenerateRecoveryCodes']);
            });

            // Permission + access scope dicek via OrganizationUnitPolicy (Gate::authorize
            // di controller), bukan di route/middleware — lihat AppServiceProvider::boot().
            Route::get('/organization-units', [OrganizationUnitController::class, 'index']);
            Route::post('/organization-units', [OrganizationUnitController::class, 'store'])->middleware('idempotent');
            // next-code WAJIB sebelum {organizationUnit} supaya tidak ditangkap route model binding (docs/prd/feature/18-master-data-code-auto-generate.md).
            Route::get('/organization-units/next-code', [OrganizationUnitController::class, 'nextCode']);
            Route::get('/organization-units/{organizationUnit}', [OrganizationUnitController::class, 'show']);
            Route::patch('/organization-units/{organizationUnit}', [OrganizationUnitController::class, 'update']);
            Route::post('/organization-units/{organizationUnit}/activate', [OrganizationUnitController::class, 'activate']);
            Route::post('/organization-units/{organizationUnit}/deactivate', [OrganizationUnitController::class, 'deactivate']);
            Route::get('/organization-units/{organizationUnit}/ancestors', [OrganizationUnitController::class, 'ancestors']);
            Route::get('/organization-units/{organizationUnit}/descendants', [OrganizationUnitController::class, 'descendants']);

            // Logo organisasi OPSIONAL (bukan field wajib), endpoint terpisah sama pola amil avatar.
            Route::post('/organization-units/{organizationUnit}/logo', [OrganizationUnitLogoController::class, 'store']);
            Route::delete('/organization-units/{organizationUnit}/logo', [OrganizationUnitLogoController::class, 'destroy']);

            // Master geografi: tanpa delete, hanya activate/deactivate (konsisten dengan Organization Unit).
            Route::get('/countries', [CountryController::class, 'index']);
            Route::post('/countries', [CountryController::class, 'store'])->middleware('idempotent');
            Route::get('/countries/next-code', [CountryController::class, 'nextCode']);
            Route::get('/countries/{country}', [CountryController::class, 'show']);
            Route::patch('/countries/{country}', [CountryController::class, 'update']);
            Route::post('/countries/{country}/activate', [CountryController::class, 'activate']);
            Route::post('/countries/{country}/deactivate', [CountryController::class, 'deactivate']);

            Route::get('/provinces', [ProvinceController::class, 'index']);
            Route::post('/provinces', [ProvinceController::class, 'store'])->middleware('idempotent');
            Route::get('/provinces/next-code', [ProvinceController::class, 'nextCode']);
            Route::get('/provinces/{province}', [ProvinceController::class, 'show']);
            Route::patch('/provinces/{province}', [ProvinceController::class, 'update']);
            Route::post('/provinces/{province}/activate', [ProvinceController::class, 'activate']);
            Route::post('/provinces/{province}/deactivate', [ProvinceController::class, 'deactivate']);

            Route::get('/cities', [CityController::class, 'index']);
            Route::post('/cities', [CityController::class, 'store'])->middleware('idempotent');
            Route::get('/cities/next-code', [CityController::class, 'nextCode']);
            Route::get('/cities/{city}', [CityController::class, 'show']);
            Route::patch('/cities/{city}', [CityController::class, 'update']);
            Route::post('/cities/{city}/activate', [CityController::class, 'activate']);
            Route::post('/cities/{city}/deactivate', [CityController::class, 'deactivate']);

            Route::get('/outlets', [OutletController::class, 'index']);
            Route::post('/outlets', [OutletController::class, 'store'])->middleware('idempotent');
            Route::get('/outlets/next-code', [OutletController::class, 'nextCode']);
            Route::get('/outlets/{outlet}', [OutletController::class, 'show']);
            Route::patch('/outlets/{outlet}', [OutletController::class, 'update']);
            Route::post('/outlets/{outlet}/activate', [OutletController::class, 'activate']);
            Route::post('/outlets/{outlet}/deactivate', [OutletController::class, 'deactivate']);

            // Master jabatan/amanah (docs/prd/feature/02-master-position.md): tanpa delete, hanya activate/deactivate.
            Route::get('/positions', [PositionController::class, 'index']);
            Route::post('/positions', [PositionController::class, 'store'])->middleware('idempotent');
            Route::get('/positions/next-code', [PositionController::class, 'nextCode']);
            Route::get('/positions/{position}', [PositionController::class, 'show']);
            Route::patch('/positions/{position}', [PositionController::class, 'update']);
            Route::post('/positions/{position}/activate', [PositionController::class, 'activate']);
            Route::post('/positions/{position}/deactivate', [PositionController::class, 'deactivate']);

            Route::get('/employment-types', [EmploymentTypeController::class, 'index']);
            Route::post('/employment-types', [EmploymentTypeController::class, 'store'])->middleware('idempotent');
            Route::get('/employment-types/next-code', [EmploymentTypeController::class, 'nextCode']);
            Route::get('/employment-types/{employmentType}', [EmploymentTypeController::class, 'show']);
            Route::patch('/employment-types/{employmentType}', [EmploymentTypeController::class, 'update']);
            Route::post('/employment-types/{employmentType}/activate', [EmploymentTypeController::class, 'activate']);
            Route::post('/employment-types/{employmentType}/deactivate', [EmploymentTypeController::class, 'deactivate']);

            // Master pendidikan/dokumen (docs/prd/feature/04-master-education-document.md): tanpa delete, hanya activate/deactivate.
            Route::get('/education-levels', [EducationLevelController::class, 'index']);
            Route::post('/education-levels', [EducationLevelController::class, 'store'])->middleware('idempotent');
            Route::get('/education-levels/next-code', [EducationLevelController::class, 'nextCode']);
            Route::get('/education-levels/{educationLevel}', [EducationLevelController::class, 'show']);
            Route::patch('/education-levels/{educationLevel}', [EducationLevelController::class, 'update']);
            Route::post('/education-levels/{educationLevel}/activate', [EducationLevelController::class, 'activate']);
            Route::post('/education-levels/{educationLevel}/deactivate', [EducationLevelController::class, 'deactivate']);

            Route::get('/document-types', [DocumentTypeController::class, 'index']);
            Route::post('/document-types', [DocumentTypeController::class, 'store'])->middleware('idempotent');
            Route::get('/document-types/next-code', [DocumentTypeController::class, 'nextCode']);
            Route::get('/document-types/{documentType}', [DocumentTypeController::class, 'show']);
            Route::patch('/document-types/{documentType}', [DocumentTypeController::class, 'update']);
            Route::post('/document-types/{documentType}/activate', [DocumentTypeController::class, 'activate']);
            Route::post('/document-types/{documentType}/deactivate', [DocumentTypeController::class, 'deactivate']);

            // Master Donatur (docs/prd/feature/14-master-donatur.md): tanpa delete, hanya activate/deactivate.
            Route::get('/donatur-types', [DonaturTypeController::class, 'index']);
            Route::post('/donatur-types', [DonaturTypeController::class, 'store'])->middleware('idempotent');
            Route::get('/donatur-types/{donaturType}', [DonaturTypeController::class, 'show']);
            Route::patch('/donatur-types/{donaturType}', [DonaturTypeController::class, 'update']);
            Route::post('/donatur-types/{donaturType}/activate', [DonaturTypeController::class, 'activate']);
            Route::post('/donatur-types/{donaturType}/deactivate', [DonaturTypeController::class, 'deactivate']);

            // Kategori Donatur (docs/prd/feature/14-master-donatur.md §16, FR-DNT-12): tanpa delete.
            Route::get('/donatur-categories', [DonaturCategoryController::class, 'index']);
            Route::post('/donatur-categories', [DonaturCategoryController::class, 'store'])->middleware('idempotent');
            Route::get('/donatur-categories/{donaturCategory}', [DonaturCategoryController::class, 'show']);
            Route::patch('/donatur-categories/{donaturCategory}', [DonaturCategoryController::class, 'update']);
            Route::post('/donatur-categories/{donaturCategory}/activate', [DonaturCategoryController::class, 'activate']);
            Route::post('/donatur-categories/{donaturCategory}/deactivate', [DonaturCategoryController::class, 'deactivate']);

            // Metode Pembayaran (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-01): tanpa delete.
            Route::get('/payment-methods', [PaymentMethodController::class, 'index']);
            Route::post('/payment-methods', [PaymentMethodController::class, 'store'])->middleware('idempotent');
            Route::get('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'show']);
            Route::patch('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update']);
            Route::post('/payment-methods/{paymentMethod}/activate', [PaymentMethodController::class, 'activate']);
            Route::post('/payment-methods/{paymentMethod}/deactivate', [PaymentMethodController::class, 'deactivate']);

            // Rekening Penerimaan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-02): tanpa delete, scoped unit.
            Route::get('/receiving-accounts', [ReceivingAccountController::class, 'index']);
            Route::post('/receiving-accounts', [ReceivingAccountController::class, 'store'])->middleware('idempotent');
            Route::get('/receiving-accounts/{receivingAccount}', [ReceivingAccountController::class, 'show']);
            Route::patch('/receiving-accounts/{receivingAccount}', [ReceivingAccountController::class, 'update']);
            Route::post('/receiving-accounts/{receivingAccount}/activate', [ReceivingAccountController::class, 'activate']);
            Route::post('/receiving-accounts/{receivingAccount}/deactivate', [ReceivingAccountController::class, 'deactivate']);

            // Pundi Sedekah & Kotak Amal (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-03/04):
            // tanpa delete, scoped unit. collector-options didaftar SEBELUM /{ziscoContainer}.
            Route::get('/zisco-containers', [ZiscoContainerController::class, 'index']);
            Route::get('/zisco-containers/collector-options', [ZiscoContainerController::class, 'collectorOptions']);
            Route::post('/zisco-containers', [ZiscoContainerController::class, 'store'])->middleware('idempotent');
            Route::get('/zisco-containers/{ziscoContainer}', [ZiscoContainerController::class, 'show'])->whereNumber('ziscoContainer');
            // Detail/History Pundi/Kotak (FR-PHM-03/04/11): riwayat jadwal, dan History ringkas untuk Android.
            Route::get('/zisco-containers/{ziscoContainer}/pickup-schedules', [ZiscoContainerController::class, 'pickupSchedules'])->whereNumber('ziscoContainer');
            Route::get('/zisco-containers/{ziscoContainer}/history', [ZiscoContainerController::class, 'history'])->whereNumber('ziscoContainer')->middleware('throttle:api-mobile');
            Route::patch('/zisco-containers/{ziscoContainer}', [ZiscoContainerController::class, 'update'])->whereNumber('ziscoContainer');
            Route::post('/zisco-containers/{ziscoContainer}/withdraw', [ZiscoContainerController::class, 'withdraw'])->whereNumber('ziscoContainer');
            Route::post('/zisco-containers/{ziscoContainer}/mark-lost', [ZiscoContainerController::class, 'markLost'])->whereNumber('ziscoContainer');

            // Jadwal Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-05): tanpa delete,
            // scoped unit pemilik Pundi/Kotak. Lookup & bulk-assign didaftar SEBELUM /{pickupSchedule}.
            Route::get('/pickup-schedules', [PickupScheduleController::class, 'index']);
            Route::get('/pickup-schedules/collector-options', [PickupScheduleController::class, 'collectorOptions']);
            Route::get('/pickup-schedules/container-options', [PickupScheduleController::class, 'containerOptions']);
            Route::post('/pickup-schedules', [PickupScheduleController::class, 'store'])->middleware('idempotent');
            Route::post('/pickup-schedules/bulk-assign', [PickupScheduleController::class, 'bulkAssign']);
            // API Android Petugas Penjemputan (FR-PHM-11 butir 1–3): jadwal milik Amil user login,
            // tanpa scope unit selain penugasan. GET juga di-throttle (polling client mobile).
            Route::get('/pickup-schedules/mine', [MobilePickupScheduleController::class, 'mine'])->middleware('throttle:api-mobile');
            Route::get('/pickup-schedules/mine/summary', [MobilePickupScheduleController::class, 'summary'])->middleware('throttle:api-mobile');
            Route::get('/pickup-schedules/mine/{pickupSchedule}', [MobilePickupScheduleController::class, 'show'])->whereNumber('pickupSchedule')->middleware('throttle:api-mobile');
            Route::get('/pickup-schedules/{pickupSchedule}', [PickupScheduleController::class, 'show'])->whereNumber('pickupSchedule');
            Route::patch('/pickup-schedules/{pickupSchedule}', [PickupScheduleController::class, 'update'])->whereNumber('pickupSchedule');
            Route::post('/pickup-schedules/{pickupSchedule}/assign', [PickupScheduleController::class, 'assign'])->whereNumber('pickupSchedule');
            // Catat hasil Penjemputan (BR-PHM-14/15): satu jadwal hanya bisa dicatat sekali. Dipakai
            // juga oleh aplikasi Android (FR-PHM-11 butir 2), maka ikut throttle:api-mobile.
            Route::post('/pickup-schedules/{pickupSchedule}/result', [PickupScheduleController::class, 'recordResult'])->whereNumber('pickupSchedule')->middleware(['throttle:api-mobile', 'idempotent']);
            // Catat koreksi (BR-PHM-28): Transaksi Zisco pengganti untuk jadwal yang sudah selesai.
            Route::post('/pickup-schedules/{pickupSchedule}/corrections', [PickupScheduleController::class, 'storeCorrection'])->whereNumber('pickupSchedule')->middleware('idempotent');

            // FR-DNT-10: store() juga dipakai inline-add dari form Donatur (autocomplete Pekerjaan).
            Route::get('/occupations', [OccupationController::class, 'index']);
            Route::post('/occupations', [OccupationController::class, 'store'])->middleware('idempotent');
            Route::get('/occupations/{occupation}', [OccupationController::class, 'show']);
            Route::patch('/occupations/{occupation}', [OccupationController::class, 'update']);
            Route::post('/occupations/{occupation}/activate', [OccupationController::class, 'activate']);
            Route::post('/occupations/{occupation}/deactivate', [OccupationController::class, 'deactivate']);

            Route::get('/business-fields', [BusinessFieldController::class, 'index']);
            Route::post('/business-fields', [BusinessFieldController::class, 'store'])->middleware('idempotent');
            Route::get('/business-fields/{businessField}', [BusinessFieldController::class, 'show']);
            Route::patch('/business-fields/{businessField}', [BusinessFieldController::class, 'update']);
            Route::post('/business-fields/{businessField}/activate', [BusinessFieldController::class, 'activate']);
            Route::post('/business-fields/{businessField}/deactivate', [BusinessFieldController::class, 'deactivate']);

            // Master Klaster & Bidang Program (docs/prd/feature/16-program-management.md §2.2):
            // KEDUANYA INDEPENDEN (dikonfirmasi) — tidak ada hierarki/cascading antar
            // keduanya, beda dari implementasi awal. Tanpa delete, hanya activate/deactivate.
            Route::get('/program-clusters', [ProgramClusterController::class, 'index']);
            Route::post('/program-clusters', [ProgramClusterController::class, 'store'])->middleware('idempotent');
            Route::get('/program-clusters/{programCluster}', [ProgramClusterController::class, 'show']);
            Route::patch('/program-clusters/{programCluster}', [ProgramClusterController::class, 'update']);
            Route::post('/program-clusters/{programCluster}/activate', [ProgramClusterController::class, 'activate']);
            Route::post('/program-clusters/{programCluster}/deactivate', [ProgramClusterController::class, 'deactivate']);

            Route::get('/program-fields', [ProgramFieldController::class, 'index']);
            Route::post('/program-fields', [ProgramFieldController::class, 'store'])->middleware('idempotent');
            Route::get('/program-fields/{programField}', [ProgramFieldController::class, 'show']);
            Route::patch('/program-fields/{programField}', [ProgramFieldController::class, 'update']);
            Route::post('/program-fields/{programField}/activate', [ProgramFieldController::class, 'activate']);
            Route::post('/program-fields/{programField}/deactivate', [ProgramFieldController::class, 'deactivate']);

            // Master Kategori Asnaf / Sumber Dana / Jenis Penyaluran (docs/prd/feature/16-program-management.md
            // §3.3–3.5, FR-PRG-01) — dipakai form SPP. Tanpa delete, hanya activate/deactivate.
            Route::get('/asnaf-categories', [AsnafCategoryController::class, 'index']);
            Route::post('/asnaf-categories', [AsnafCategoryController::class, 'store'])->middleware('idempotent');
            Route::get('/asnaf-categories/{asnafCategory}', [AsnafCategoryController::class, 'show']);
            Route::patch('/asnaf-categories/{asnafCategory}', [AsnafCategoryController::class, 'update']);
            Route::post('/asnaf-categories/{asnafCategory}/activate', [AsnafCategoryController::class, 'activate']);
            Route::post('/asnaf-categories/{asnafCategory}/deactivate', [AsnafCategoryController::class, 'deactivate']);
            Route::get('/fund-sources', [FundSourceController::class, 'index']);
            Route::post('/fund-sources', [FundSourceController::class, 'store'])->middleware('idempotent');
            Route::get('/fund-sources/{fundSource}', [FundSourceController::class, 'show']);
            Route::patch('/fund-sources/{fundSource}', [FundSourceController::class, 'update']);
            Route::post('/fund-sources/{fundSource}/activate', [FundSourceController::class, 'activate']);
            Route::post('/fund-sources/{fundSource}/deactivate', [FundSourceController::class, 'deactivate']);
            Route::get('/distribution-types', [DistributionTypeController::class, 'index']);
            Route::post('/distribution-types', [DistributionTypeController::class, 'store'])->middleware('idempotent');
            Route::get('/distribution-types/{distributionType}', [DistributionTypeController::class, 'show']);
            Route::patch('/distribution-types/{distributionType}', [DistributionTypeController::class, 'update']);
            Route::post('/distribution-types/{distributionType}/activate', [DistributionTypeController::class, 'activate']);
            Route::post('/distribution-types/{distributionType}/deactivate', [DistributionTypeController::class, 'deactivate']);

            // Route 'programs' lama dihapus — Program kini entitas kaya (program_code,
            // annual_goal_id, organization_unit_id, Campaign, SPP, approval berjenjang),
            // endpoint JSON:API-nya dibangun menyusul di sesi terpisah, bukan di bawah
            // namespace MasterData lagi.

            // Goals Tahunan (docs/prd/feature/16-program-management.md §2.1): TANPA delete,
            // TANPA activate/deactivate endpoint (status diubah lewat update biasa, enum
            // draft/active/closed, bukan boolean is_active seperti master data lain).
            Route::get('/annual-goals', [AnnualGoalController::class, 'index']);
            Route::post('/annual-goals', [AnnualGoalController::class, 'store'])->middleware('idempotent');
            Route::get('/annual-goals/{annualGoal}', [AnnualGoalController::class, 'show']);
            Route::patch('/annual-goals/{annualGoal}', [AnnualGoalController::class, 'update']);

            // Program (docs/prd/feature/16-program-management.md §3.7): skema baru, scoping
            // wilayah lewat OrganizationUnitAccessService (BR-PRG-13). TANPA delete, status
            // via update biasa.
            Route::get('/programs', [ProgramController::class, 'index']);
            Route::post('/programs', [ProgramController::class, 'store'])->middleware('idempotent');
            Route::get('/programs/{program}', [ProgramController::class, 'show']);
            Route::patch('/programs/{program}', [ProgramController::class, 'update']);

            // Campaign/Kegiatan (docs/prd/feature/16-program-management.md §3.8, FR-PRG-04):
            // scope diwarisi dari Program induk. TANPA delete (SPP terikat ke Campaign).
            Route::get('/program-campaigns', [ProgramCampaignController::class, 'index']);
            Route::post('/program-campaigns', [ProgramCampaignController::class, 'store'])->middleware('idempotent');
            Route::get('/program-campaigns/{programCampaign}', [ProgramCampaignController::class, 'show']);
            Route::patch('/program-campaigns/{programCampaign}', [ProgramCampaignController::class, 'update']);

            // SPP & Approval berjenjang (docs/prd/feature/16-program-management.md FR-PRG-05..08).
            // TANPA delete. Approve/reject/disburse lewat endpoint aksi (row-locked di Service).
            Route::get('/program-disbursements', [ProgramDisbursementController::class, 'index']);
            Route::post('/program-disbursements', [ProgramDisbursementController::class, 'store'])->middleware('idempotent');
            Route::get('/program-disbursements/{programDisbursement}', [ProgramDisbursementController::class, 'show']);
            Route::patch('/program-disbursements/{programDisbursement}', [ProgramDisbursementController::class, 'update']);
            Route::post('/program-disbursements/{programDisbursement}/approve', [ProgramDisbursementController::class, 'approve']);
            Route::post('/program-disbursements/{programDisbursement}/reject', [ProgramDisbursementController::class, 'reject']);
            Route::post('/program-disbursements/{programDisbursement}/disburse', [ProgramDisbursementController::class, 'disburse']);

            // Dashboard Monitoring Program (docs/prd/feature/16-program-management.md FR-PRG-10). Hanya baca.
            Route::get('/program-monitoring', [ProgramMonitoringController::class, 'index']);
            Route::get('/program-monitoring/{program}/campaigns', [ProgramMonitoringController::class, 'campaigns']);

            // Transaksi Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-06/11).
            // SENGAJA tanpa PATCH/PUT/DELETE: transaksi tidak pernah diedit/dihapus (ADR 0003).
            // /campaign-options dan /summary didaftar SEBELUM /{donationTransaction} supaya tidak tertangkap wildcard.
            Route::get('/donation-transactions', [DonationTransactionController::class, 'index']);
            Route::post('/donation-transactions', [DonationTransactionController::class, 'store'])->middleware('idempotent');
            Route::get('/donation-transactions/campaign-options', [DonationTransactionController::class, 'campaignOptions']);
            Route::get('/donation-transactions/summary', [DonationTransactionController::class, 'summary']);
            // API Android (FR-PHM-11 butir 4–5): "transaksi saya" + ringkasan, dan lookup Metode/Rekening.
            // Dibatasi juga untuk GET (throttle:api-mobile) karena dipanggil berulang oleh client mobile.
            Route::get('/donation-transactions/mine', [MobileDonationTransactionController::class, 'mine'])->middleware('throttle:api-mobile');
            Route::get('/donation-transactions/payment-options', [MobileDonationTransactionController::class, 'paymentOptions'])->middleware('throttle:api-mobile');
            Route::get('/donation-transactions/{donationTransaction}', [DonationTransactionController::class, 'show'])->whereNumber('donationTransaction');
            Route::post('/donation-transactions/{donationTransaction}/proof', [DonationTransactionController::class, 'uploadProof'])->whereNumber('donationTransaction');
            Route::get('/donation-transactions/{donationTransaction}/proof/download', [DonationTransactionController::class, 'downloadProof'])->whereNumber('donationTransaction');
            // Kwitansi PDF (§15 CR-C-01..09): web + Android, dibuat on-demand, dibatasi per user.
            Route::get('/donation-transactions/{donationTransaction}/receipt', [DonationTransactionController::class, 'downloadReceipt'])->whereNumber('donationTransaction')->middleware('throttle:api-mobile');
            // Verifikasi Keuangan (FR-PHM-09, BR-PHM-25): tunggal + massal, tanpa endpoint pencabutan.
            Route::post('/donation-transactions/verifications', [DonationTransactionVerificationController::class, 'bulk']);
            Route::post('/donation-transactions/{donationTransaction}/verification', [DonationTransactionVerificationController::class, 'verify'])->whereNumber('donationTransaction');

            // Pengajuan Batal (docs/prd/feature/22-penghimpunan-transaksi.md BR-PHM-26/27, FR-PHM-09/11):
            // tanpa update/delete; keputusan lewat endpoint aksi (row-locked di service).
            Route::post('/donation-transactions/{donationTransaction}/cancellations', [DonationTransactionCancellationController::class, 'store'])->whereNumber('donationTransaction')->middleware('idempotent');
            Route::get('/donation-transaction-cancellations', [DonationTransactionCancellationController::class, 'index']);
            Route::get('/donation-transaction-cancellations/{donationTransactionCancellation}', [DonationTransactionCancellationController::class, 'show'])->whereNumber('donationTransactionCancellation');
            Route::post('/donation-transaction-cancellations/{donationTransactionCancellation}/approve', [DonationTransactionCancellationController::class, 'approve'])->whereNumber('donationTransactionCancellation');
            Route::post('/donation-transaction-cancellations/{donationTransactionCancellation}/reject', [DonationTransactionCancellationController::class, 'reject'])->whereNumber('donationTransactionCancellation');

            // Donatur (docs/prd/feature/14-master-donatur.md): tanpa delete, hanya transisi status
            // (BR-DNT-14). List di-scope per wilayah lewat OrganizationUnitAccessService (BR-DNT-13).
            Route::get('/donaturs', [DonaturController::class, 'index']);
            Route::post('/donaturs', [DonaturController::class, 'store'])->middleware('idempotent');
            // Tambah Donatur cepat (PRD 22 FR-PHM-06/11.4) — sebelum {donatur} supaya tidak tertangkap binding.
            Route::post('/donaturs/quick', [DonaturController::class, 'quickStore'])->middleware('idempotent');
            Route::get('/donaturs/quick-outlet-options', [DonaturController::class, 'quickOutletOptions']);
            // record.viewed (09-audit-trail §25 D-05) untuk client ber-token; panggilan dari halaman web tidak dobel.
            Route::get('/donaturs/{donatur}', [DonaturController::class, 'show'])->middleware(RecordDetailView::class);
            Route::patch('/donaturs/{donatur}', [DonaturController::class, 'update']);
            Route::post('/donaturs/{donatur}/activate', [DonaturController::class, 'activate']);
            Route::post('/donaturs/{donatur}/deactivate', [DonaturController::class, 'deactivate']);
            Route::post('/donaturs/{donatur}/block', [DonaturController::class, 'block']);
            Route::post('/donaturs/{donatur}/home-photo', [DonaturController::class, 'uploadHomePhoto']);
            Route::post('/donaturs/{donatur}/ktp-photo', [DonaturController::class, 'uploadKtpPhoto']);
            Route::get('/donaturs/{donatur}/ktp-photo/download', [DonaturController::class, 'downloadKtpPhoto']);
            Route::post('/donaturs/{donatur}/kk-photo', [DonaturController::class, 'uploadKkPhoto']);
            Route::get('/donaturs/{donatur}/kk-photo/download', [DonaturController::class, 'downloadKkPhoto']);

            // Mustahik (docs/prd/feature/15-master-mustahik.md): tanpa delete, hanya transisi
            // status (BR-MHK-04/13). List di-scope per wilayah (BR-MHK-09). FR-MHK-07:
            // endpoint ini juga dipakai mobile app survey/verifikasi lapangan.
            Route::get('/mustahiks', [MustahikController::class, 'index']);
            Route::post('/mustahiks', [MustahikController::class, 'store'])->middleware('idempotent');
            Route::get('/mustahiks/{mustahik}', [MustahikController::class, 'show'])->middleware(RecordDetailView::class);
            Route::patch('/mustahiks/{mustahik}', [MustahikController::class, 'update']);
            Route::post('/mustahiks/{mustahik}/activate', [MustahikController::class, 'activate']);
            Route::post('/mustahiks/{mustahik}/deactivate', [MustahikController::class, 'deactivate']);
            Route::post('/mustahiks/{mustahik}/home-photo', [MustahikController::class, 'uploadHomePhoto']);
            Route::get('/mustahiks/{mustahik}/home-photo/download', [MustahikController::class, 'downloadHomePhoto']);
            Route::post('/mustahiks/{mustahik}/profile-photo', [MustahikController::class, 'uploadProfilePhoto']);
            Route::get('/mustahiks/{mustahik}/profile-photo/download', [MustahikController::class, 'downloadProfilePhoto']);
            Route::post('/mustahiks/{mustahik}/ktp-photo', [MustahikController::class, 'uploadKtpPhoto']);
            Route::get('/mustahiks/{mustahik}/ktp-photo/download', [MustahikController::class, 'downloadKtpPhoto']);
            Route::post('/mustahiks/{mustahik}/kk-photo', [MustahikController::class, 'uploadKkPhoto']);
            Route::get('/mustahiks/{mustahik}/kk-photo/download', [MustahikController::class, 'downloadKkPhoto']);

            // RBAC: Role & Permission management (docs/prd/feature/03-master-access-rbac.md FR-RBAC-01/02)
            Route::get('/roles', [RoleController::class, 'index']);
            Route::post('/roles', [RoleController::class, 'store'])->middleware('idempotent');
            Route::get('/roles/{role}', [RoleController::class, 'show']);
            Route::patch('/roles/{role}', [RoleController::class, 'update']);
            Route::delete('/roles/{role}', [RoleController::class, 'destroy']);
            Route::patch('/roles/{role}/permissions', [RoleController::class, 'syncPermissions']);
            Route::get('/permissions', [PermissionController::class, 'index']);
            Route::get('/access-levels', [AccessLevelController::class, 'index']);

            // User CRUD (menu "Access -> User"). /users/lookup didaftar SEBELUM
            // /users/{user} supaya tidak tertangkap wildcard-nya.
            Route::get('/users/lookup', [UserAccessController::class, 'lookupUsers']);
            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store'])->middleware('idempotent');
            Route::get('/users/{user}', [UserController::class, 'show']);
            Route::patch('/users/{user}', [UserController::class, 'update']);
            Route::delete('/users/{user}', [UserController::class, 'destroy']);

            // Access Scope management (FR-ACC-01) + role assignment ke user
            Route::get('/users/{user}/access', [UserAccessController::class, 'showUserAccess']);
            Route::post('/users/{user}/roles', [UserAccessController::class, 'assignRole'])->middleware('idempotent');
            Route::delete('/users/{user}/roles/{role}', [UserAccessController::class, 'revokeRole']);
            Route::post('/users/{user}/user-accesses', [UserAccessController::class, 'storeAccess'])->middleware('idempotent');
            Route::patch('/user-accesses/{userAccess}', [UserAccessController::class, 'updateAccess']);
            Route::delete('/user-accesses/{userAccess}', [UserAccessController::class, 'destroyAccess']);

            // Amil profile (docs/prd/feature/05-amil-profile-personal-data.md). Tanpa delete.
            Route::get('/amils', [AmilController::class, 'index']);
            Route::post('/amils', [AmilController::class, 'store'])->middleware('idempotent');
            Route::get('/amils/next-code', [AmilController::class, 'nextCode']);
            Route::get('/amils/{amil}', [AmilController::class, 'show'])->middleware(RecordDetailView::class);
            Route::patch('/amils/{amil}', [AmilController::class, 'update']);

            Route::post('/amils/{amil}/addresses', [AmilAddressController::class, 'store'])->middleware('idempotent');
            Route::patch('/amils/{amil}/addresses/{address}', [AmilAddressController::class, 'update']);
            Route::delete('/amils/{amil}/addresses/{address}', [AmilAddressController::class, 'destroy']);

            Route::post('/amils/{amil}/family-members', [AmilFamilyMemberController::class, 'store'])->middleware('idempotent');
            Route::patch('/amils/{amil}/family-members/{familyMember}', [AmilFamilyMemberController::class, 'update']);
            Route::delete('/amils/{amil}/family-members/{familyMember}', [AmilFamilyMemberController::class, 'destroy']);

            Route::post('/amils/{amil}/educations', [AmilEducationController::class, 'store'])->middleware('idempotent');
            Route::patch('/amils/{amil}/educations/{education}', [AmilEducationController::class, 'update']);
            Route::delete('/amils/{amil}/educations/{education}', [AmilEducationController::class, 'destroy']);

            Route::post('/amils/{amil}/certifications', [AmilCertificationController::class, 'store'])->middleware('idempotent');
            Route::patch('/amils/{amil}/certifications/{certification}', [AmilCertificationController::class, 'update']);
            Route::delete('/amils/{amil}/certifications/{certification}', [AmilCertificationController::class, 'destroy']);

            Route::post('/amils/{amil}/trainings', [AmilTrainingController::class, 'store'])->middleware('idempotent');
            Route::patch('/amils/{amil}/trainings/{training}', [AmilTrainingController::class, 'update']);
            Route::delete('/amils/{amil}/trainings/{training}', [AmilTrainingController::class, 'destroy']);

            Route::post('/amils/{amil}/documents', [AmilDocumentController::class, 'store'])->middleware('idempotent');
            Route::get('/amils/{amil}/documents/{document}/download', [AmilDocumentController::class, 'download']);
            Route::delete('/amils/{amil}/documents/{document}', [AmilDocumentController::class, 'destroy']);
            Route::post('/amils/{amil}/documents/{document}/set-as-avatar', [AmilDocumentController::class, 'setAsAvatar']);

            Route::post('/amils/{amil}/avatar', [AmilAvatarController::class, 'store']);
            Route::delete('/amils/{amil}/avatar', [AmilAvatarController::class, 'destroy']);

            Route::patch('/amils/{amil}/password', [AmilPasswordController::class, 'update']);

            // Membership (docs/prd/feature/06-membership.md).
            Route::post('/amils/{amil}/membership', [MembershipController::class, 'store'])->middleware('idempotent');
            Route::post('/amils/{amil}/membership/end', [MembershipController::class, 'end']);

            // Assignment (docs/prd/feature/07-assignment-context-switching.md).
            Route::get('/amils/{amil}/assignments', [AssignmentController::class, 'index']);
            Route::post('/amils/{amil}/assignments', [AssignmentController::class, 'store'])->middleware('idempotent');
            Route::post('/amils/{amil}/assignments/{assignment}/end', [AssignmentController::class, 'end']);
            Route::post('/amils/{amil}/assignments/{assignment}/set-primary', [AssignmentController::class, 'setPrimary']);
            Route::post('/amils/{amil}/assignments/{assignment}/change', [AssignmentController::class, 'change'])->middleware('idempotent');

            // Employment (docs/prd/feature/08-employment.md).
            Route::get('/amils/{amil}/employments', [EmploymentController::class, 'index']);
            Route::post('/amils/{amil}/employments', [EmploymentController::class, 'store'])->middleware('idempotent');
            Route::post('/amils/{amil}/employments/{employment}/end', [EmploymentController::class, 'end']);

            // Context Switching (FR-CTX-01/02/03).
            Route::get('/me/assignments', [ContextController::class, 'assignments']);
            Route::get('/me/active-assignment', [ContextController::class, 'activeAssignment']);
            Route::patch('/me/active-assignment', [ContextController::class, 'switch']);

            // Audit Trail (docs/prd/feature/09-audit-trail.md). Read-only — FR-AUD-04.
            Route::get('/audit-logs', [AuditLogController::class, 'index']);
            // Aktivitas user (FR-ACT-07). Read-only — tidak ada ubah/hapus (AC-ACT-10).
            Route::get('/user-activity-logs', [UserActivityLogController::class, 'index']);

            // Leave Management (docs/prd/feature/10-leave-management.md).
            Route::get('/leave-types', [LeaveTypeController::class, 'index']);
            Route::post('/leave-types', [LeaveTypeController::class, 'store'])->middleware('idempotent');
            Route::get('/leave-types/next-code', [LeaveTypeController::class, 'nextCode']);
            Route::get('/leave-types/{leaveType}', [LeaveTypeController::class, 'show']);
            Route::patch('/leave-types/{leaveType}', [LeaveTypeController::class, 'update']);
            Route::post('/leave-types/{leaveType}/activate', [LeaveTypeController::class, 'activate']);
            Route::post('/leave-types/{leaveType}/deactivate', [LeaveTypeController::class, 'deactivate']);

            // Notifikasi milik user sendiri (docs/prd/feature/21-notification-locale-web-android.md Q13).
            Route::get('/notifications', [NotificationController::class, 'index']);
            Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
            Route::post('/notifications/{notification}/read', [NotificationController::class, 'read']);
            // Perangkat Terdaftar untuk Push FCM (PRD 21 Q8). Token FCM bisa berisi ':'.
            Route::post('/device-tokens', [DeviceTokenController::class, 'store'])->middleware('idempotent');
            Route::delete('/device-tokens/{token}', [DeviceTokenController::class, 'destroy'])->where('token', '.+');

            Route::get('/leave-requests', [LeaveRequestController::class, 'index']);
            Route::get('/leave-requests/{leaveRequest}', [LeaveRequestController::class, 'show']);
            Route::post('/amils/{amil}/leave-requests', [LeaveRequestController::class, 'store'])->middleware('idempotent');
            Route::delete('/leave-requests/{leaveRequest}', [LeaveRequestController::class, 'destroy']);
            Route::post('/leave-requests/{leaveRequest}/approve', [LeaveRequestController::class, 'approve']);
            Route::post('/leave-requests/{leaveRequest}/reject', [LeaveRequestController::class, 'reject']);

            // Attendance (docs/prd/feature/11-attendance.md).
            Route::get('/attendances', [AttendanceController::class, 'index']);
            Route::get('/attendances/{amilAttendance}', [AttendanceController::class, 'show']);
            Route::post('/attendances/check-in', [AttendanceController::class, 'checkIn'])->middleware('idempotent');
            Route::post('/attendances/check-out', [AttendanceController::class, 'checkOut']);
            Route::post('/attendances/non-attendance', [AttendanceController::class, 'recordNonAttendance'])->middleware('idempotent');
        });
    });
