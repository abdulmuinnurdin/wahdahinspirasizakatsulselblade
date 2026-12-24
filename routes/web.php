<?php

use App\Http\Controllers\Access\RoleController;
use App\Http\Controllers\Access\UserAccessController;
use App\Http\Controllers\Access\UserController;
use App\Http\Controllers\Administration\AuditLogController;
use App\Http\Controllers\Administration\AuditLogExportController;
use App\Http\Controllers\Amil\AmilController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Donatur\DonaturController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Hr\AttendanceController;
use App\Http\Controllers\Hr\LeaveRequestController;
use App\Http\Controllers\Hr\LeaveTypeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MasterData\AsnafCategoryController;
use App\Http\Controllers\MasterData\BusinessFieldController;
use App\Http\Controllers\MasterData\CityController;
use App\Http\Controllers\MasterData\CountryController;
use App\Http\Controllers\MasterData\DistributionTypeController;
use App\Http\Controllers\MasterData\DocumentTypeController;
use App\Http\Controllers\MasterData\DonaturCategoryController;
use App\Http\Controllers\MasterData\DonaturTypeController;
use App\Http\Controllers\MasterData\EducationLevelController;
use App\Http\Controllers\MasterData\EmploymentTypeController;
use App\Http\Controllers\MasterData\FundSourceController;
use App\Http\Controllers\MasterData\OccupationController;
use App\Http\Controllers\MasterData\OrganizationUnitController;
use App\Http\Controllers\MasterData\OutletController;
use App\Http\Controllers\MasterData\PaymentMethodController;
use App\Http\Controllers\MasterData\PositionController;
use App\Http\Controllers\MasterData\ProgramClusterController;
use App\Http\Controllers\MasterData\ProgramFieldController;
use App\Http\Controllers\MasterData\ProvinceController;
use App\Http\Controllers\MasterData\ReceivingAccountController;
use App\Http\Controllers\Mustahik\MustahikController;
use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\Penghimpunan\CancellationRequestController;
use App\Http\Controllers\Penghimpunan\PenghimpunanExportController;
use App\Http\Controllers\Penghimpunan\PickupScheduleController;
use App\Http\Controllers\Penghimpunan\ProgramTransactionController;
use App\Http\Controllers\Penghimpunan\VerificationController;
use App\Http\Controllers\Penghimpunan\ZiscoContainerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Program\AnnualGoalController;
use App\Http\Controllers\Program\ProgramCampaignController;
use App\Http\Controllers\Program\ProgramController;
use App\Http\Controllers\Program\ProgramDisbursementController;
use App\Http\Controllers\Program\ProgramMonitoringController;
use App\Http\Controllers\TutorialController;
use App\Http\Middleware\RecordDetailView;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // return view('welcome');
    //
    return redirect(route('login'));
});

// OQ-LGN-02/03 (docs/prd/Fix/PRD-Login.md): self-registration publik dimatikan (akun
// diprovisioning admin lewat UserService), verifikasi email diaktifkan.
// `activity.action`: konfirmasi password dan kirim ulang email verifikasi (user login, belum
// dicatat sebagai `auth`) jadi baris `action` (BR-ACT-07). Login/logout/reset password ada
// di RecordWriteAction::EXCLUDED_ROUTES karena sudah dicatat sebagai kategori `auth`.
Route::middleware('activity.action')->group(function () {
    Auth::routes(['register' => false, 'verify' => true]);
});

// Login challenge 2FA — berdiri sendiri dari LoginController, middleware 'guest' sama
// seperti login (lihat TwoFactorChallengeController::__construct()).
Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'show'])
    ->name('two-factor.challenge');
Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
    ->middleware('throttle:two-factor-verify');
Route::post('/two-factor-challenge/resend', [TwoFactorChallengeController::class, 'resend'])
    ->name('two-factor.challenge.resend')
    ->middleware('throttle:two-factor-verify');

Route::get('/home', [HomeController::class, 'index'])->middleware('activity.page')->name('home');

// Language switcher (./.claude/skills/msd-laravel-i18n/SKILL.md). Diakses guest maupun
// user login, jadi sengaja di luar middleware 'auth'.
Route::post('/locale/{locale}', [LocaleController::class, 'switch'])
    ->middleware('activity.action')
    ->name('locale.switch');

// `verified`: user dengan email belum terverifikasi diarahkan ke verification.notice.
// `activity.page`: akses menu dicatat ke Audit Trail (docs/prd/feature/09-audit-trail.md FR-ACT-03).
// `activity.action`: aksi tulis (POST/PUT/PATCH/DELETE) dicatat ke Audit Trail (FR-ACT-04).
Route::middleware(['auth', 'verified', 'activity.page', 'activity.action'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Tutorial penggunaan aplikasi (mode baca), dibuka di tab baru dari ikon navbar.
    Route::prefix('tutorial')->name('tutorial.')->group(function () {
        Route::get('/', [TutorialController::class, 'index'])->name('index');
        Route::get('/{slug}', [TutorialController::class, 'show'])
            ->where('slug', '[a-z0-9-]+')
            ->name('show');
        Route::get('/{slug}/pdf', [TutorialController::class, 'pdf'])
            ->where('slug', '[a-z0-9-]+')
            ->name('pdf');
    });
    // Daftar Notifikasi milik user (docs/prd/feature/21-notification-locale-web-android.md Q11).
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.destroy');

    // Self-service 2FA — sejajar panel Avatar/Account/Language di profile/edit.blade.php.
    Route::post('/profile/two-factor/totp', [ProfileController::class, 'setupTwoFactorTotp'])
        ->name('profile.two-factor.totp.setup');
    Route::post('/profile/two-factor/email', [ProfileController::class, 'setupTwoFactorEmail'])
        ->name('profile.two-factor.email.setup');
    Route::post('/profile/two-factor/email/resend', [ProfileController::class, 'resendTwoFactorSetupEmailOtp'])
        ->name('profile.two-factor.email.resend');
    Route::post('/profile/two-factor/confirm', [ProfileController::class, 'confirmTwoFactor'])
        ->name('profile.two-factor.confirm');
    Route::delete('/profile/two-factor', [ProfileController::class, 'disableTwoFactor'])
        ->name('profile.two-factor.disable');
    Route::post('/profile/two-factor/recovery-codes', [ProfileController::class, 'regenerateTwoFactorRecoveryCodes'])
        ->name('profile.two-factor.recovery-codes.regenerate');

    // Master Data (00PRD/features/01-master-organization.md). Digating auth, berbeda
    // dari halaman /admin-ui/* demo lain yang masih terbuka publik.
    Route::prefix('master-data')->name('master-data.')->group(function () {
        Route::get('/countries', [CountryController::class, 'index'])
            ->name('countries');
        Route::get('/provinces', [ProvinceController::class, 'index'])
            ->name('provinces');
        Route::get('/cities', [CityController::class, 'index'])
            ->name('cities');
        Route::get('/outlets', [OutletController::class, 'index'])
            ->name('outlets');
        Route::get('/organization-units', [OrganizationUnitController::class, 'index'])
            ->name('organization-units');
        Route::get('/positions', [PositionController::class, 'index'])
            ->name('positions');
        Route::get('/employment-types', [EmploymentTypeController::class, 'index'])
            ->name('employment-types');
        Route::get('/education-levels', [EducationLevelController::class, 'index'])
            ->name('education-levels');
        Route::get('/document-types', [DocumentTypeController::class, 'index'])
            ->name('document-types');
        Route::get('/donatur-types', [DonaturTypeController::class, 'index'])
            ->name('donatur-types');
        Route::get('/donatur-categories', [DonaturCategoryController::class, 'index'])
            ->name('donatur-categories');
        Route::get('/occupations', [OccupationController::class, 'index'])
            ->name('occupations');
        Route::get('/business-fields', [BusinessFieldController::class, 'index'])
            ->name('business-fields');
        Route::get('/payment-methods', [PaymentMethodController::class, 'index'])
            ->name('payment-methods');
        Route::get('/receiving-accounts', [ReceivingAccountController::class, 'index'])
            ->name('receiving-accounts');
        Route::get('/program-clusters', [ProgramClusterController::class, 'index'])
            ->name('program-clusters');
        Route::get('/program-fields', [ProgramFieldController::class, 'index'])
            ->name('program-fields');
        Route::get('/asnaf-categories', [AsnafCategoryController::class, 'index'])
            ->name('asnaf-categories');
        Route::get('/fund-sources', [FundSourceController::class, 'index'])
            ->name('fund-sources');
        Route::get('/distribution-types', [DistributionTypeController::class, 'index'])
            ->name('distribution-types');
        // Route 'programs' lama dihapus — Program kini entitas kaya (PRD
        // docs/prd/feature/16-program-management.md), halamannya dibangun di sidebar group
        // "Program" tersendiri (bukan Master Data), menyusul di sesi terpisah.
    });

    // Program (docs/prd/feature/16-program-management.md) — sidebar sendiri "Program",
    // terpisah dari "Master Data".
    Route::prefix('program')->name('program.')->group(function () {
        Route::get('/annual-goals', [AnnualGoalController::class, 'index'])
            ->name('annual-goals');
        Route::get('/programs', [ProgramController::class, 'index'])
            ->name('programs');
        Route::get('/campaigns', [ProgramCampaignController::class, 'index'])
            ->name('campaigns');
        Route::get('/disbursements', [ProgramDisbursementController::class, 'index'])
            ->name('disbursements');
        Route::get('/monitoring', [ProgramMonitoringController::class, 'index'])
            ->name('monitoring');
    });

    // Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md): CRM › Donasi Program (FR-PHM-06) dan Zisco (FR-PHM-03/04).
    // Sengaja tanpa route edit/hapus: transaksi tidak pernah diedit atau dihapus (ADR 0003).
    Route::prefix('penghimpunan')->name('penghimpunan.')->group(function () {
        Route::prefix('program-transactions')->name('program-transactions.')->group(function () {
            Route::get('/', [ProgramTransactionController::class, 'index'])->name('index');
            // /create didaftar SEBELUM /{donationTransaction:encrypted} supaya tidak tertangkap wildcard-nya.
            Route::get('/create', [ProgramTransactionController::class, 'create'])->name('create');
            // msd-laravel-url: ID di URL berupa token terenkripsi.
            Route::get('/{donationTransaction:encrypted}', [ProgramTransactionController::class, 'show'])->name('show');
        });
        // Pengajuan Batal (FR-PHM-09): antrean pengajuan terbuka untuk pemutus (BR-PHM-27).
        Route::get('/cancellation-requests', [CancellationRequestController::class, 'index'])->name('cancellation-requests.index');
        // Verifikasi Keuangan (FR-PHM-09): semua sumber transaksi, hanya web (Q27).
        Route::get('/verifications', [VerificationController::class, 'index'])->name('verifications.index');
        foreach (['pundi' => 'pundi', 'kotak-amal' => 'kotak_amal'] as $slug => $containerType) {
            Route::prefix($slug)->name($slug.'.')->group(function () use ($containerType) {
                Route::get('/', [ZiscoContainerController::class, 'index'])
                    ->defaults('containerType', $containerType)->name('index');
                Route::get('/create', [ZiscoContainerController::class, 'create'])
                    ->defaults('containerType', $containerType)->name('create');
                Route::get('/{ziscoContainer:encrypted}/edit', [ZiscoContainerController::class, 'edit'])
                    ->defaults('containerType', $containerType)->name('edit');
                // Detail/History (FR-PHM-03/04): identitas, riwayat jadwal, Transaksi Zisco, Catat koreksi.
                Route::get('/{ziscoContainer:encrypted}', [ZiscoContainerController::class, 'show'])
                    ->defaults('containerType', $containerType)->name('show');
            });
        }
        // Zisco › Jadwal Penjemputan (FR-PHM-05).
        Route::get('/pickup-schedules', [PickupScheduleController::class, 'index'])->name('pickup-schedules.index');
        // Export Excel (§15 CR-E-01..05): sinkron, dibatasi per user (rate-limit.penghimpunan_export).
        Route::prefix('export')->name('export.')->middleware('throttle:penghimpunan-export')->group(function () {
            Route::get('/transactions', [PenghimpunanExportController::class, 'transactions'])->name('transactions');
            Route::get('/pundi', [PenghimpunanExportController::class, 'containers'])
                ->defaults('containerType', 'pundi')->name('pundi');
            Route::get('/kotak-amal', [PenghimpunanExportController::class, 'containers'])
                ->defaults('containerType', 'kotak_amal')->name('kotak-amal');
            Route::get('/pickup-schedules', [PenghimpunanExportController::class, 'schedules'])->name('pickup-schedules');
        });
    });

    // Donatur (docs/prd/feature/14-master-donatur.md) — sidebar sendiri "Donatur".
    Route::prefix('donatur')->name('donatur.')->group(function () {
        Route::get('/', [DonaturController::class, 'index'])->name('index');
        // /create didaftar SEBELUM /{donatur:encrypted} supaya tidak tertangkap wildcard-nya.
        Route::get('/create', [DonaturController::class, 'create'])->name('create');
        // msd-laravel-url: ID di URL berupa token terenkripsi ({donatur:encrypted}).
        Route::get('/{donatur:encrypted}/edit', [DonaturController::class, 'edit'])->name('edit');
        // record.viewed (09-audit-trail §25 D-05): satu baris per buka detail.
        Route::get('/{donatur:encrypted}', [DonaturController::class, 'show'])->middleware(RecordDetailView::class)->name('show');
    });

    // Mustahik (docs/prd/feature/15-master-mustahik.md) — submenu di grup sidebar yang sama
    // dengan Amil/Donatur.
    Route::prefix('mustahik')->name('mustahik.')->group(function () {
        Route::get('/', [MustahikController::class, 'index'])->name('index');
        // /create didaftar SEBELUM /{mustahik:encrypted} supaya tidak tertangkap wildcard-nya.
        Route::get('/create', [MustahikController::class, 'create'])->name('create');
        // msd-laravel-url: ID di URL berupa token terenkripsi ({mustahik:encrypted}).
        Route::get('/{mustahik:encrypted}', [MustahikController::class, 'show'])->middleware(RecordDetailView::class)->name('show');
        Route::get('/{mustahik:encrypted}/edit', [MustahikController::class, 'edit'])->name('edit');
    });

    // Amil (docs/prd/feature/05-amil-profile-personal-data.md) — submenu "Amil" di bawah
    // grup sidebar "Data" (terpisah dari grup "Master Data"), sesuai permintaan user.
    Route::prefix('amil')->name('amil.')->group(function () {
        Route::get('/', [AmilController::class, 'index'])->name('index');
        // /create didaftar SEBELUM /{amil:encrypted} supaya tidak tertangkap wildcard-nya.
        Route::get('/create', [AmilController::class, 'create'])->name('create');
        // msd-laravel-url: ID di URL berupa token terenkripsi ({amil:encrypted}).
        Route::get('/{amil:encrypted}', [AmilController::class, 'show'])->middleware(RecordDetailView::class)->name('show');
        Route::get('/{amil:encrypted}/edit', [AmilController::class, 'edit'])->name('edit');
    });

    // Administration (docs/prd/feature/09-audit-trail.md FR-AUD-03): menu "Administration -> Audit Trail".
    Route::prefix('administration')->name('administration.')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs');
        // Export Excel (FR-ACT-07, §25 D-07): sinkron, dibatasi per user (rate-limit.audit_export).
        Route::middleware('throttle:audit-export')->group(function () {
            Route::get('/audit-logs/export/activities', [AuditLogExportController::class, 'activities'])
                ->name('audit-logs.export.activities');
            Route::get('/audit-logs/export/changes', [AuditLogExportController::class, 'changes'])
                ->name('audit-logs.export.changes');
        });
    });

    // Access (docs/prd/feature/03-master-access-rbac.md) — sidebar sendiri "Access":
    // User, Role, User Access. Dipindah dari Master Data supaya folder controller/view
    // konsisten dengan grouping sidebar (msd-laravel-folder §6).
    Route::prefix('access')->name('access.')->group(function () {
        Route::get('/users', [UserController::class, 'index'])
            ->name('users');
        Route::get('/roles', [RoleController::class, 'index'])
            ->name('roles');
        Route::get('/user-accesses', [UserAccessController::class, 'index'])
            ->name('user-accesses');
    });

    // HR (docs/prd/feature/10-leave-management.md, 11-attendance.md) — sidebar sendiri "HR".
    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('/leave-types', [LeaveTypeController::class, 'index'])->name('leave-types');
        Route::get('/leave-requests', [LeaveRequestController::class, 'index'])->name('leave-requests');
        Route::get('/attendances', [AttendanceController::class, 'index'])->name('attendances');
    });
});

// Admin UI template pages (converted from public/*.html into resources/views/admin/*.blade.php)
Route::view('/admin-ui/404', 'admin-ui.404')->name('admin.404');
Route::view('/admin-ui/505', 'admin-ui.505')->name('admin.505');
Route::view('/admin-ui/blank', 'admin-ui.blank')->name('admin.blank');
Route::view('/admin-ui/buttons', 'admin-ui.buttons')->name('admin.buttons');
Route::view('/admin-ui/calender', 'admin-ui.calender')->name('admin.calender');
Route::view('/admin-ui/carousel', 'admin-ui.carousel')->name('admin.carousel');
Route::view('/admin-ui/charts_Js', 'admin-ui.charts_Js')->name('admin.charts_Js');
Route::view('/admin-ui/charts_am', 'admin-ui.charts_am')->name('admin.charts_am');
Route::view('/admin-ui/charts_flot', 'admin-ui.charts_flot')->name('admin.charts_flot');
Route::view('/admin-ui/charts_morris', 'admin-ui.charts_morris')->name('admin.charts_morris');
Route::view('/admin-ui/charts_sparkline', 'admin-ui.charts_sparkline')->name('admin.charts_sparkline');
Route::view('/admin-ui/code_editor', 'admin-ui.code_editor')->name('admin.code_editor');
Route::view('/admin-ui/compose', 'admin-ui.compose')->name('admin.compose');
Route::view('/admin-ui/custom-product-create', 'admin-ui.custom-product-create')->name('admin.custom-product-create');
Route::view('/admin-ui/custom-product-create-config-inserted', 'admin-ui.custom-product-create-config-inserted')->name('admin.custom-product-create-config-inserted');
Route::view('/admin-ui/custom-product-create-config-step-01', 'admin-ui.custom-product-create-config-step-01')->name('admin.custom-product-create-config-step-01');
Route::view('/admin-ui/custom-product-create-config-step-02', 'admin-ui.custom-product-create-config-step-02')->name('admin.custom-product-create-config-step-02');
Route::view('/admin-ui/custom-product-create-config-step-03', 'admin-ui.custom-product-create-config-step-03')->name('admin.custom-product-create-config-step-03');
Route::view('/admin-ui/custom-product-create-config-step-04', 'admin-ui.custom-product-create-config-step-04')->name('admin.custom-product-create-config-step-04');
Route::view('/admin-ui/custom-product-list', 'admin-ui.custom-product-list')->name('admin.custom-product-list');
Route::view('/admin-ui/custom-table-data', 'admin-ui.custom-table-data')->name('admin.custom-table-data');
Route::view('/admin-ui', 'admin-ui.dashboard')->name('admin.dashboard');
Route::view('/admin-ui/dataTables', 'admin-ui.dataTables')->name('admin.dataTables');
Route::view('/admin-ui/footable', 'admin-ui.footable')->name('admin.footable');
Route::view('/admin-ui/forget_password', 'admin-ui.forget_password')->name('admin.forget_password');
Route::view('/admin-ui/form-mask', 'admin-ui.form-mask')->name('admin.form-mask');
Route::view('/admin-ui/form_editor_wysihtml5', 'admin-ui.form_editor_wysihtml5')->name('admin.form_editor_wysihtml5');
Route::view('/admin-ui/form_file_upload', 'admin-ui.form_file_upload')->name('admin.form_file_upload');
Route::view('/admin-ui/form_input_group', 'admin-ui.form_input_group')->name('admin.form_input_group');
Route::view('/admin-ui/form_select', 'admin-ui.form_select')->name('admin.form_select');
Route::view('/admin-ui/form_touchspin', 'admin-ui.form_touchspin')->name('admin.form_touchspin');
Route::view('/admin-ui/form_wizard', 'admin-ui.form_wizard')->name('admin.form_wizard');
Route::view('/admin-ui/forms_basic', 'admin-ui.forms_basic')->name('admin.forms_basic');
Route::view('/admin-ui/forms_cropper', 'admin-ui.forms_cropper')->name('admin.forms_cropper');
Route::view('/admin-ui/forms_editor_ck', 'admin-ui.forms_editor_ck')->name('admin.forms_editor_ck');
Route::view('/admin-ui/forms_editor_markdown', 'admin-ui.forms_editor_markdown')->name('admin.forms_editor_markdown');
Route::view('/admin-ui/forms_editor_summernote', 'admin-ui.forms_editor_summernote')->name('admin.forms_editor_summernote');
Route::view('/admin-ui/forms_editor_trumbowyg', 'admin-ui.forms_editor_trumbowyg')->name('admin.forms_editor_trumbowyg');
Route::view('/admin-ui/forms_validation', 'admin-ui.forms_validation')->name('admin.forms_validation');
Route::view('/admin-ui/gridSystem', 'admin-ui.gridSystem')->name('admin.gridSystem');
Route::view('/admin-ui/horizontal_timeline', 'admin-ui.horizontal_timeline')->name('admin.horizontal_timeline');
Route::view('/admin-ui/icheck_toggle_pagination', 'admin-ui.icheck_toggle_pagination')->name('admin.icheck_toggle_pagination');
Route::view('/admin-ui/icon_socicon', 'admin-ui.icon_socicon')->name('admin.icon_socicon');
Route::view('/admin-ui/icons_bootstrap', 'admin-ui.icons_bootstrap')->name('admin.icons_bootstrap');
Route::view('/admin-ui/icons_flag', 'admin-ui.icons_flag')->name('admin.icons_flag');
Route::view('/admin-ui/icons_fontawesome', 'admin-ui.icons_fontawesome')->name('admin.icons_fontawesome');
Route::view('/admin-ui/icons_line', 'admin-ui.icons_line')->name('admin.icons_line');
Route::view('/admin-ui/icons_material', 'admin-ui.icons_material')->name('admin.icons_material');
Route::view('/admin-ui/icons_pe', 'admin-ui.icons_pe')->name('admin.icons_pe');
Route::view('/admin-ui/icons_weather', 'admin-ui.icons_weather')->name('admin.icons_weather');
Route::view('/admin-ui/invoice', 'admin-ui.invoice')->name('admin.invoice');
Route::view('/admin-ui/labels-badges-alerts', 'admin-ui.labels-badges-alerts')->name('admin.labels-badges-alerts');
Route::view('/admin-ui/list', 'admin-ui.list')->name('admin.list');
Route::view('/admin-ui/lockscreen', 'admin-ui.lockscreen')->name('admin.lockscreen');
Route::view('/admin-ui/login', 'admin-ui.login')->name('admin.login');
Route::view('/admin-ui/mailDetails', 'admin-ui.mailDetails')->name('admin.mailDetails');
Route::view('/admin-ui/mailbox', 'admin-ui.mailbox')->name('admin.mailbox');
Route::view('/admin-ui/maps_amcharts', 'admin-ui.maps_amcharts')->name('admin.maps_amcharts');
Route::view('/admin-ui/maps_data', 'admin-ui.maps_data')->name('admin.maps_data');
Route::view('/admin-ui/maps_gmaps', 'admin-ui.maps_gmaps')->name('admin.maps_gmaps');
Route::view('/admin-ui/maps_google', 'admin-ui.maps_google')->name('admin.maps_google');
Route::view('/admin-ui/maps_jvector', 'admin-ui.maps_jvector')->name('admin.maps_jvector');
Route::view('/admin-ui/maps_snazzy', 'admin-ui.maps_snazzy')->name('admin.maps_snazzy');
Route::view('/admin-ui/modals', 'admin-ui.modals')->name('admin.modals');
Route::view('/admin-ui/notification', 'admin-ui.notification')->name('admin.notification');
Route::view('/admin-ui/panels', 'admin-ui.panels')->name('admin.panels');
Route::view('/admin-ui/pricing', 'admin-ui.pricing')->name('admin.pricing');
Route::view('/admin-ui/profile', 'admin-ui.profile')->name('admin.profile');
Route::view('/admin-ui/progressbars', 'admin-ui.progressbars')->name('admin.progressbars');
Route::view('/admin-ui/register', 'admin-ui.register')->name('admin.register');
Route::view('/admin-ui/slider', 'admin-ui.slider')->name('admin.slider');
Route::view('/admin-ui/table', 'admin-ui.table')->name('admin.table');
Route::view('/admin-ui/tabs', 'admin-ui.tabs')->name('admin.tabs');
Route::view('/admin-ui/timeline', 'admin-ui.timeline')->name('admin.timeline');
Route::view('/admin-ui/tree-view', 'admin-ui.tree-view')->name('admin.tree-view');
Route::view('/admin-ui/typography', 'admin-ui.typography')->name('admin.typography');
Route::view('/admin-ui/widgets', 'admin-ui.widgets')->name('admin.widgets');
Route::view('/admin-ui/x-editable', 'admin-ui.x-editable')->name('admin.x-editable');
