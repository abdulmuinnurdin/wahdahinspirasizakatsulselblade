<?php

namespace Database\Seeders;

use App\Http\Services\AmilCertificationService;
use App\Http\Services\AmilService;
use App\Http\Services\AnnualGoalService;
use App\Http\Services\AssignmentService;
use App\Http\Services\AttendanceService;
use App\Http\Services\CodeGeneratorService;
use App\Http\Services\DistributionTypeService;
use App\Http\Services\DonationTransactionCancellationService;
use App\Http\Services\DonationTransactionService;
use App\Http\Services\DonationTransactionVerificationService;
use App\Http\Services\DonaturService;
use App\Http\Services\EmploymentService;
use App\Http\Services\FundSourceService;
use App\Http\Services\LeaveRequestService;
use App\Http\Services\LeaveTypeService;
use App\Http\Services\MembershipService;
use App\Http\Services\MustahikService;
use App\Http\Services\OrganizationUnitAccessService;
use App\Http\Services\OrganizationUnitService;
use App\Http\Services\PickupCorrectionService;
use App\Http\Services\PickupResultService;
use App\Http\Services\ProgramCampaignService;
use App\Http\Services\ProgramClusterService;
use App\Http\Services\ProgramDisbursementApprovalService;
use App\Http\Services\ProgramDisbursementService;
use App\Http\Services\ProgramFieldService;
use App\Http\Services\ProgramService;
use App\Http\Services\ReceivingAccountService;
use App\Http\Services\RoleService;
use App\Http\Services\ZiscoContainerService;
use App\Models\AccessLevel\AccessLevel;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilAttendance\AmilAttendance;
use App\Models\AnnualGoal\AnnualGoal;
use App\Models\AsnafCategory\AsnafCategory;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\DistributionType\DistributionType;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\DonaturType\DonaturType;
use App\Models\EmploymentType\EmploymentType;
use App\Models\FundSource\FundSource;
use App\Models\LeaveRequest\LeaveRequest;
use App\Models\LeaveType\LeaveType;
use App\Models\Mustahik\Mustahik;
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
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;

/**
 * Data skenario lintas PRD (Gerai Parepare → Kota → Sulsel → Indonesia → Pusat, plus Makassar
 * sebagai pembanding scope). TIDAK dipanggil DatabaseSeeder:
 * `php artisan db:seed --class=ScenarioSeeder`.
 *
 * - Semua mutasi lewat Service yang sama dengan aplikasi, dan hak aksesnya dicek lewat Policy,
 *   jadi aturan bisnis, nomor/kode, Audit Trail, dan Notifikasi in-app ikut terbentuk.
 * - Satu DB transaction: gagal di tengah tidak menyisakan data setengah jadi.
 * - Dilewati bila akun skenario sudah ada; data lama tidak pernah diubah.
 * - Nama fiktif, email `@example.com`, password acak yang hanya ditampilkan di console.
 * - Email tidak dikirim (mailer `array`); waktu kejadian dimundurkan lewat Carbon::setTestNow().
 */
class ScenarioSeeder extends Seeder
{
    private const EMAIL_DOMAIN = '.skenario@example.com';

    private const SETUP_DAY = -90;

    /** Role baru skenario. Permission hanya diisi saat role baru dibuat, seperti role keuangan. */
    public const ROLES = [
        'ketua-unit' => [
            'program.view', 'program-campaign.view', 'program-disbursement.view',
            'program-disbursement.approve', 'leave.view',
        ],
        'admin-program' => [
            'mustahik.view', 'mustahik.create', 'mustahik.update', 'mustahik.manage',
            'program.view', 'program.create', 'program.update',
            'program-campaign.view', 'program-campaign.create', 'program-campaign.update',
            'program-disbursement.view', 'program-disbursement.create', 'program-disbursement.update',
            'annual-goal.view', 'program-cluster.view', 'program-field.view', 'asnaf-category.view',
            'fund-source.view', 'distribution-type.view', 'donatur-category.view',
            'occupation.view', 'business-field.view',
        ],
    ];

    /** Role yang biasanya sudah dibuat lewat halaman Role; hanya dibuat bila belum ada. */
    private const FALLBACK_ROLES = [
        'admin' => [
            'donatur.view', 'donatur.create', 'donatur.update', 'donatur.manage',
            'zisco-container.view', 'zisco-container.create', 'zisco-container.update', 'zisco-container.manage',
            'pickup-schedule.view', 'pickup-schedule.assign', 'pickup-schedule.record', 'pickup-schedule.record-on-behalf',
            'receiving-account.view', 'receiving-account.create', 'receiving-account.update', 'receiving-account.manage',
            'donation-transaction.view', 'donation-transaction.create', 'donation-transaction.cancel-request',
            'leave.view', 'leave.create', 'leave.manage', 'attendance.view', 'attendance.create', 'attendance.manage',
        ],
        'amil' => [
            'donatur.view', 'donatur.create', 'donation-transaction.view', 'donation-transaction.create',
            'donation-transaction.cancel-request', 'pickup-schedule.view', 'pickup-schedule.record',
            'zisco-container.view', 'receiving-account.view', 'payment-method.view',
        ],
    ];

    private Carbon $today;

    private string $password;

    private User $superAdmin;

    /** @var array<string, OrganizationUnit> */
    private array $units = [];

    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, Amil> */
    private array $amils = [];

    /** @var array<string, Donatur> */
    private array $donaturs = [];

    /** @var array<string, ProgramCampaign> */
    private array $campaigns = [];

    public function run(): void
    {
        if (User::withTrashed()->where('email', $this->email('ketua.indonesia'))->exists()) {
            $this->command?->warn('Data skenario sudah ada, tidak ada yang diubah.');

            return;
        }

        $this->superAdmin = $this->findSuperAdmin();
        $this->today = now(config('api-format.timezone'))->startOfDay();
        $this->password = Str::password(16, symbols: false);

        $previousConfig = [
            'queue.default' => config('queue.default'),
            'mail.default' => config('mail.default'),
            'broadcasting.default' => config('broadcasting.default'),
        ];
        $previousNow = Carbon::getTestNow();
        $previousUser = Auth::user();

        try {
            // Notifikasi in-app langsung tersimpan; email dan broadcast tidak keluar.
            config(['queue.default' => 'sync', 'mail.default' => 'array', 'broadcasting.default' => 'null']);

            DB::transaction(function () {
                $this->seedOrganization();
                $this->seedPeople();
                $this->seedHr();
                $this->seedDonaturs();
                $this->seedMustahiks();
                $this->seedPrograms();
                $this->seedReceivingAccounts();
                $this->seedZisco();
                $this->seedDonations();
                $this->seedDisbursements();
                $this->at(0);
            });
        } finally {
            config($previousConfig);
            Carbon::setTestNow($previousNow);
            $previousUser ? Auth::setUser($previousUser) : Auth::forgetUser();
        }

        $this->report();
    }

    // ---------------------------------------------------------------- 1. Organisasi (PRD 01)

    private function seedOrganization(): void
    {
        $this->at(self::SETUP_DAY);
        $this->actAs($this->superAdmin);

        $country = Country::firstOrCreate(['code' => 'ID'], ['name' => 'Indonesia', 'is_active' => true]);
        $province = Province::firstOrCreate(
            ['country_id' => $country->id, 'code' => 'ID-Sulsel'],
            ['name' => 'Sulawesi Selatan', 'is_active' => true],
        );
        $parepare = City::firstOrCreate(
            ['province_id' => $province->id, 'code' => 'Sulsel-Parepare'],
            ['name' => 'Kota Parepare', 'is_active' => true],
        );
        $makassar = City::firstOrCreate(
            ['province_id' => $province->id, 'code' => 'SulSel-Makassar'],
            ['name' => 'Kota Makassar', 'is_active' => true],
        );
        $outletParepare = Outlet::firstOrCreate(
            ['city_id' => $parepare->id, 'code' => 'ID-Sulsel-Parepare-GU'],
            ['name' => 'Gerai Utama', 'is_active' => true],
        );
        $outletMakassar = Outlet::firstOrCreate(
            ['city_id' => $makassar->id, 'code' => 'ID-Sulsel-Makassar-GU'],
            ['name' => 'Gerai Utama', 'is_active' => true],
        );

        $this->unit('pusat', 'pusat', 'WIZ Pusat', OrganizationUnit::TYPE_GLOBAL, null);
        $this->unit('indonesia', 'negara-indonesia', 'WIZ Indonesia', OrganizationUnit::TYPE_COUNTRY, 'pusat', ['country_id' => $country->id]);
        $this->unit('sulsel', 'wilayah-sulsel', 'WIZ Sulsel', OrganizationUnit::TYPE_PROVINCE, 'indonesia', ['province_id' => $province->id]);
        $this->unit('kota_parepare', 'kota-parepare', 'WIZ Parepare', OrganizationUnit::TYPE_CITY, 'sulsel', ['city_id' => $parepare->id]);
        $this->unit('gerai_parepare', 'gerai-parepare', 'WIZ Gerai Parepare', OrganizationUnit::TYPE_OUTLET, 'kota_parepare', ['outlet_id' => $outletParepare->id]);
        $this->unit('kota_makassar', 'kota-makassar', 'WIZ Makassar', OrganizationUnit::TYPE_CITY, 'sulsel', ['city_id' => $makassar->id]);
        $this->unit('gerai_makassar', 'gerai-makassar', 'WIZ Gerai Makassar', OrganizationUnit::TYPE_OUTLET, 'kota_makassar', ['outlet_id' => $outletMakassar->id]);

        // bumpScopeCacheVersion() baru berjalan setelah commit, sedangkan langkah berikutnya di
        // transaction yang sama sudah butuh scope yang memuat unit baru.
        Cache::add(OrganizationUnitAccessService::CACHE_VERSION_KEY, 0);
        Cache::increment(OrganizationUnitAccessService::CACHE_VERSION_KEY);
    }

    private function unit(string $key, string $code, string $name, string $type, ?string $parentKey, array $geography = []): void
    {
        $this->units[$key] = OrganizationUnit::query()->where('code', $code)->first()
            ?? app(OrganizationUnitService::class)->create([
                'code' => $code,
                'name' => $name,
                'unit_type' => $type,
                'parent_id' => $parentKey ? $this->units[$parentKey]->id : null,
                'is_active' => true,
            ] + $geography);
    }

    // ------------------------------------------------- 2. Role, akun, Amil (PRD 02, 03, 05-08, 17)

    private function seedPeople(): void
    {
        foreach (self::ROLES + self::FALLBACK_ROLES as $name => $permissions) {
            if (! Role::query()->where('name', $name)->where('guard_name', 'web')->exists()) {
                app(RoleService::class)->syncPermissions(app(RoleService::class)->create(['name' => $name]), $permissions);
            }
        }

        // [email, nama, role, level akses, unit akses, unit tugas, jabatan]
        $people = [
            'ketua_indonesia' => ['ketua.indonesia', 'Harun Pratama', 'ketua-unit', AccessLevel::COUNTRY, 'indonesia', 'pusat', 'pusat-ketua'],
            'ketua_sulsel' => ['ketua.sulsel', 'Syamsul Bahri', 'ketua-unit', AccessLevel::PROVINCE, 'sulsel', 'sulsel', 'wilayah-ketua'],
            'ketua_kota' => ['ketua.kota.parepare', 'Mansur Lapatta', 'ketua-unit', AccessLevel::LOCAL, 'kota_parepare', 'kota_parepare', 'kota-ketua'],
            'ketua_gerai' => ['ketua.gerai.parepare', 'Rahmat Hidayat', 'ketua-unit', AccessLevel::LOCAL, 'gerai_parepare', 'gerai_parepare', 'gerai-ketua'],
            'bendahara' => ['bendahara.sulsel', 'Nurhayati Saleh', 'keuangan', AccessLevel::PROVINCE, 'sulsel', 'sulsel', 'wilayah-bendahara'],
            'admin' => ['admin.sulsel', 'Fitriani Amir', 'admin', AccessLevel::PROVINCE, 'sulsel', 'sulsel', 'amil'],
            'program_sulsel' => ['program.sulsel', 'Ahmad Fauzan', 'admin-program', AccessLevel::PROVINCE, 'sulsel', 'sulsel', 'amil'],
            'program_gerai' => ['program.parepare', 'Sitti Aminah', 'admin-program', AccessLevel::LOCAL, 'gerai_parepare', 'gerai_parepare', 'amil'],
            'petugas' => ['petugas.parepare', 'Irfan Maulana', 'amil', AccessLevel::LOCAL, 'gerai_parepare', 'gerai_parepare', 'amil'],
            'petugas_pindah' => ['petugas.pindah', 'Yusuf Ramli', 'amil', AccessLevel::LOCAL, 'kota_parepare', 'gerai_parepare', 'amil'],
            'petugas_berhenti' => ['petugas.berhenti', 'Basri Tahir', 'amil', AccessLevel::LOCAL, 'gerai_parepare', 'gerai_parepare', 'amil'],
            'petugas_makassar' => ['petugas.makassar', 'Dewi Lestari', 'amil', AccessLevel::LOCAL, 'gerai_makassar', 'gerai_makassar', 'amil'],
        ];

        foreach ($people as $key => [$email, $name, $role, $level, $accessUnit, $workUnit, $position]) {
            $this->person($key, $email, $name, $role, $level, $accessUnit, $workUnit, $position);
        }

        $assignments = app(AssignmentService::class);

        // Satu Amil, dua amanah aktif di unit berbeda (BR-ASG-01/02).
        $assignments->create($this->amils['petugas'], [
            'organization_unit_id' => $this->units['kota_parepare']->id,
            'position_id' => $this->position('amil')->id,
            'starts_at' => $this->day(self::SETUP_DAY),
        ]);

        // Pindah unit = akhiri amanah lama + buat amanah baru (BR-ASG-07).
        $this->at(-25);
        $moved = $assignments->change($this->amils['petugas_pindah'], $this->primaryAssignment('petugas_pindah'), [
            'organization_unit_id' => $this->units['kota_parepare']->id,
            'position_id' => $this->position('amil')->id,
            'starts_at' => $this->day(-25),
        ], 'Kebutuhan petugas di kantor Kota Parepare');
        $assignments->setPrimary($moved, 'Amanah utama setelah pindah unit');

        // Berhenti: amanah, kepegawaian, role, dan akses ikut dicabut (PRD 06 FR-MEM-02).
        $this->at(-15);
        app(MembershipService::class)->end($this->amils['petugas_berhenti']->fresh()->membership, $this->day(-15));
    }

    private function person(string $key, string $email, string $name, string $role, string $level, string $accessUnit, string $workUnit, string $position): void
    {
        $amil = app(AmilService::class)->create([
            'user' => ['name' => $name, 'email' => $this->email($email), 'password' => $this->password],
            'code' => app(AmilService::class)->suggestCode(app(CodeGeneratorService::class)),
            'full_name' => $name,
            'started_at' => $this->day(self::SETUP_DAY),
            'create_membership' => true,
            'membership_starts_at' => $this->day(self::SETUP_DAY),
            'role' => $role,
            'access_level_id' => AccessLevel::query()->where('code', $level)->firstOrFail()->id,
            'organization_unit_id' => $this->units[$accessUnit]->id,
        ], $this->superAdmin);

        // example.com tidak bisa menerima email verifikasi, sedangkan semua halaman memakai `verified`.
        $amil->user->forceFill(['email_verified_at' => now()])->save();

        $assignment = app(AssignmentService::class)->create($amil->fresh(), [
            'organization_unit_id' => $this->units[$workUnit]->id,
            'position_id' => $this->position($position)->id,
            'starts_at' => $this->day(self::SETUP_DAY),
        ]);
        app(AssignmentService::class)->setPrimary($assignment, 'Amanah utama');

        // Kontrak satu petugas berakhir tepat H-30 (PRD 12), lainnya pegawai tetap.
        $isContract = $key === 'petugas';
        app(EmploymentService::class)->create($amil, [
            'employment_type_id' => EmploymentType::query()->where('code', $isContract ? 'KONTRAK' : 'TETAP')->firstOrFail()->id,
            'starts_at' => $this->day(self::SETUP_DAY),
            'ends_at' => $isContract ? $this->day(30) : null,
            'contract_number' => 'SKENARIO/'.Str::upper(str_replace('_', '-', $key)),
        ]);

        $this->amils[$key] = $amil->fresh();
        $this->users[$key] = User::query()->findOrFail($amil->user_id);
    }

    private function position(string $code): Position
    {
        $definitions = [
            'pusat-ketua' => ['Ketua WIZ Pusat', []],
            'wilayah-ketua' => ['Ketua WIZ Wilayah', ['province']],
            'kota-ketua' => ['Ketua WIZ Kota', ['city']],
            'gerai-ketua' => ['Ketua WIZ Gerai', ['outlet']],
            'wilayah-bendahara' => ['Bendahara WIZ Wilayah', ['province']],
            'amil' => ['Amil', ['country', 'province', 'city', 'outlet']],
        ];
        [$name, $unitTypes] = $definitions[$code];

        $position = Position::firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);

        if ($position->wasRecentlyCreated) {
            foreach ($unitTypes as $unitType) {
                $position->eligibleUnitTypes()->create(['unit_type' => $unitType]);
            }
        }

        return $position;
    }

    private function primaryAssignment(string $key): AmilAssignment
    {
        return $this->amils[$key]->assignments()
            ->where('amil_assignments.is_primary', true)
            ->where('amil_assignments.status', AmilAssignment::STATUS_ACTIVE)
            ->firstOrFail();
    }

    // ------------------------------------------------------------ 3. SDM (PRD 10, 11, 12)

    private function seedHr(): void
    {
        $this->at(self::SETUP_DAY);
        $this->actAs($this->superAdmin);

        $types = [];
        foreach (['CUTI-TAHUNAN' => 'Cuti Tahunan', 'CUTI-SAKIT' => 'Cuti Sakit', 'CUTI-PENTING' => 'Cuti Alasan Penting'] as $code => $name) {
            $types[$code] = LeaveType::query()->where('code', $code)->first()
                ?? app(LeaveTypeService::class)->create(['code' => $code, 'name' => $name, 'is_active' => true]);
        }

        // Disetujui, ditolak, dan masih menunggu.
        $approved = $this->requestLeave('petugas', $types['CUTI-TAHUNAN'], -22, -18, -16, 'Acara keluarga di Barru');
        $this->decideLeave($approved, -21);
        $rejected = $this->requestLeave('petugas_pindah', $types['CUTI-PENTING'], -12, -9, -5, 'Urusan pribadi');
        $this->decideLeave($rejected, -11, 'Bertepatan dengan jadwal penjemputan akhir bulan');
        $this->requestLeave('program_gerai', $types['CUTI-TAHUNAN'], -1, 10, 12, 'Mendampingi orang tua');

        // Jam masuk/pulang sengaja tidak dibuat: jam absensi masih tersimpan UTC
        // (docs/prd/issues/fix-jam-absensi-wita/01).
        $this->at(-7);
        $this->actAs($this->users['admin']);
        $attendance = app(AttendanceService::class);
        $attendance->recordNonAttendance($this->primaryAssignment('petugas'), AmilAttendance::STATUS_SAKIT, $this->day(-8), 'Demam, ada surat dokter');
        $attendance->recordNonAttendance($this->primaryAssignment('petugas_pindah'), AmilAttendance::STATUS_IZIN, $this->day(-8), 'Mengurus dokumen kependudukan');
        $attendance->recordNonAttendance($this->primaryAssignment('petugas_makassar'), AmilAttendance::STATUS_ALPHA, $this->day(-7), null);

        // Sertifikasi: satu tepat H-30, satu belum masuk masa reminder.
        $certifications = app(AmilCertificationService::class);
        $certifications->create($this->amils['bendahara'], [
            'name' => 'Sertifikasi Amil Dasar', 'issuer' => 'Lembaga Sertifikasi Contoh',
            'issued_at' => $this->day(-335), 'expires_at' => $this->day(30),
        ]);
        $certifications->create($this->amils['ketua_gerai'], [
            'name' => 'Sertifikasi Amil Madya', 'issuer' => 'Lembaga Sertifikasi Contoh',
            'issued_at' => $this->day(-100), 'expires_at' => $this->day(265),
        ]);
    }

    private function requestLeave(string $key, LeaveType $type, int $requestDay, int $startDay, int $endDay, string $reason): LeaveRequest
    {
        $this->at($requestDay);
        $this->actAs($this->users['admin'], 'create', [LeaveRequest::class, $this->amils[$key]]);

        return app(LeaveRequestService::class)->create($this->amils[$key], [
            'leave_type_id' => $type->id,
            'start_date' => $this->day($startDay),
            'end_date' => $this->day($endDay),
            'reason' => $reason,
        ], $this->users['admin']);
    }

    private function decideLeave(LeaveRequest $leave, int $day, ?string $rejectionReason = null): void
    {
        $service = app(LeaveRequestService::class);
        $this->at($day);

        $approver = $service->resolveApprover($leave->amil) ?? throw new RuntimeException('Approver cuti tidak ditemukan.');
        $this->actAs($approver, 'manage', $leave);

        $rejectionReason === null
            ? $service->approve($leave, $approver)
            : $service->reject($leave, $approver, $rejectionReason);
    }

    // ------------------------------------------------------------------- 4a. Donatur (PRD 14)

    private function seedDonaturs(): void
    {
        $this->at(-85);

        // [nama, jenis, gerai, kategori awal]
        $rows = [
            'ibu_ratna' => ['Ratna Dewi', 'Individu', 'gerai_parepare', DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED],
            'pak_hasan' => ['Hasan Basri', 'Individu', 'gerai_parepare', DonaturCategory::FUND_TYPE_ZAKAT],
            'bu_marwah' => ['Marwah Idris', 'Individu', 'gerai_parepare', DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED],
            'pak_ilham' => ['Ilham Saputra', 'Individu', 'gerai_parepare', DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED],
            'masjid' => ['Masjid Al-Contoh Parepare', 'Masjid', 'gerai_parepare', DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED],
            'warung' => ['Warung Contoh Berkah', 'Toko/Warung', 'gerai_parepare', DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED],
            'diblokir' => ['Donatur Nomor Tidak Valid', 'Individu', 'gerai_parepare', DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED],
            'pt_contoh' => ['PT Contoh Niaga Makassar', 'Institusi', 'gerai_makassar', DonaturCategory::FUND_TYPE_ZAKAT],
            'bu_nisa' => ['Khaerunnisa Yusuf', 'Individu', 'gerai_makassar', DonaturCategory::FUND_TYPE_ZAKAT],
            'pak_arman' => ['Arman Syah', 'Individu', 'gerai_makassar', DonaturCategory::FUND_TYPE_INFAQ_RESTRICTED],
        ];

        $number = 0;
        foreach ($rows as $key => [$name, $type, $unit, $fundType]) {
            $number++;
            $geography = $this->geography($unit);
            $this->actAs($this->users['admin'], 'create', Donatur::class);
            $this->authorize($this->users['admin'], 'canCreateForOutlet', [Donatur::class, $geography['outlet_id']]);

            $this->donaturs[$key] = app(DonaturService::class)->create([
                'donatur_type_id' => DonaturType::query()->where('name', $type)->firstOrFail()->id,
                'donatur_category_ids' => [$this->category($fundType)->id],
                'name' => $name,
                'address' => 'Jl. Contoh No. '.$number,
                'phone' => sprintf('0800000%04d', $number),
                'email' => "donatur{$number}".self::EMAIL_DOMAIN,
            ] + $geography);
        }

        $this->at(-60);
        $this->authorize($this->users['admin'], 'manage', $this->donaturs['diblokir']);
        app(DonaturService::class)->transitionStatus($this->donaturs['diblokir'], Donatur::STATUS_BLOCKED);
    }

    // ------------------------------------------------------------------ 4b. Mustahik (PRD 15)

    private function seedMustahiks(): void
    {
        $this->at(-80);

        // [nama, gerai, domisili, penghasilan utama, tanggungan]
        $rows = [
            ['Saharuddin Contoh', 'gerai_parepare', 'tetap', 900000, 4],
            ['Hasnah Contoh', 'gerai_parepare', 'tetap', 600000, 3],
            ['Rusli Contoh', 'gerai_parepare', 'sementara', 750000, 5],
            ['Murni Contoh', 'gerai_parepare', 'mengungsi', 0, 2],
            ['Kamaruddin Contoh', 'gerai_parepare', 'tetap', 1200000, 6],
            ['Jumriah Contoh', 'gerai_makassar', 'tetap', 500000, 3],
            ['Suardi Contoh', 'gerai_makassar', 'sementara', 850000, 4],
            ['Nurlina Contoh', 'gerai_makassar', 'tetap', 700000, 2],
        ];

        $mustahiks = [];
        foreach ($rows as $index => [$name, $unit, $domicile, $income, $dependents]) {
            $actor = $this->users[$unit === 'gerai_parepare' ? 'program_gerai' : 'program_sulsel'];
            $geography = $this->geography($unit);
            $this->actAs($actor, 'create', Mustahik::class);
            $this->authorize($actor, 'canCreateForOutlet', [Mustahik::class, $geography['outlet_id']]);

            $mustahiks[] = app(MustahikService::class)->create([
                'name' => $name,
                'ktp_address' => 'Jl. Contoh Mustahik No. '.($index + 1),
                'domicile_address' => 'Jl. Contoh Mustahik No. '.($index + 1),
                'district_name' => 'Kecamatan Contoh',
                'village_name' => 'Kelurahan Contoh',
                'domicile_status' => $domicile,
                'phone' => sprintf('0800100%04d', $index + 1),
                'nik' => sprintf('%016d', $index + 1),
                'primary_income' => $income,
                'additional_income' => 150000,
                'dependent_count' => $dependents,
            ] + $geography);
        }

        // Sudah mandiri: dinonaktifkan, tidak dihapus (BR-MHK-04).
        $this->at(-20);
        $this->actAs($this->users['program_gerai'], 'manage', $mustahiks[4]);
        app(MustahikService::class)->transitionStatus($mustahiks[4], Mustahik::STATUS_INACTIVE);
    }

    // ------------------------------------------------------------ 5a. Program (PRD 16)

    private function seedPrograms(): void
    {
        $this->at(-80);
        $this->actAs($this->superAdmin);

        $year = $this->today->year;
        $goal = AnnualGoal::query()->where('year', $year)->first()
            ?? app(AnnualGoalService::class)->create([
                'year' => $year, 'name' => "Goals Penyaluran {$year}", 'target_amount' => 500000000,
                'status' => AnnualGoal::STATUS_ACTIVE,
            ]);

        $economy = $this->master(ProgramCluster::class, ProgramClusterService::class, 'Pemberdayaan Ekonomi');
        $social = $this->master(ProgramCluster::class, ProgramClusterService::class, 'Sosial dan Dakwah');
        $education = $this->master(ProgramField::class, ProgramFieldService::class, 'Pendidikan');
        $business = $this->master(ProgramField::class, ProgramFieldService::class, 'Ekonomi');
        $health = $this->master(ProgramField::class, ProgramFieldService::class, 'Kesehatan');

        $program = fn (User $actor, string $unit, string $name, string $fundType, Model $cluster, Model $field, int $target) => $this->program(
            $actor, $unit, ['name' => $name, 'annual_goal_id' => $goal->id, 'cluster_id' => $cluster->id,
                'field_id' => $field->id, 'target_amount' => $target,
                'donatur_category_id' => $this->category($fundType)->id],
        );

        $umkm = $program($this->superAdmin, 'pusat', 'Zakat Produktif UMKM', DonaturCategory::FUND_TYPE_ZAKAT, $economy, $business, 200000000);
        $scholarship = $program($this->users['program_sulsel'], 'sulsel', 'Beasiswa Santri Dhuafa', DonaturCategory::FUND_TYPE_INFAQ_RESTRICTED, $social, $education, 100000000);
        $clinic = $program($this->users['program_gerai'], 'gerai_parepare', 'Layanan Sehat Parepare', DonaturCategory::FUND_TYPE_INFAQ_RESTRICTED, $social, $health, 50000000);

        $this->campaign('modal', $this->superAdmin, $umkm, 'Paket Modal Usaha Mikro', -70, 60, 75000000, ProgramCampaign::STATUS_ONGOING);
        $this->campaign('spp_santri', $this->users['program_sulsel'], $scholarship, 'Bantuan SPP Santri', -60, 90, 40000000, ProgramCampaign::STATUS_ONGOING);
        $this->campaign('kitab', $this->users['program_sulsel'], $scholarship, 'Paket Kitab Santri', 20, 60, 10000000, ProgramCampaign::STATUS_PLANNED);
        $this->campaign('ambulans', $this->users['program_gerai'], $clinic, 'Operasional Ambulans Gratis', -60, 30, 25000000, ProgramCampaign::STATUS_ONGOING);
        $this->campaign('khitan', $this->users['program_gerai'], $clinic, 'Khitan Massal', -70, -40, 15000000, ProgramCampaign::STATUS_ONGOING);
    }

    private function program(User $actor, string $unit, array $attributes): Program
    {
        $this->actAs($actor, 'create', Program::class);
        $this->authorize($actor, 'canCreateForUnit', [Program::class, $this->units[$unit]->id]);

        return app(ProgramService::class)->create($attributes + [
            'organization_unit_id' => $this->units[$unit]->id,
            'status' => Program::STATUS_ACTIVE,
        ]);
    }

    private function campaign(string $key, User $actor, Program $program, string $name, int $startDay, int $endDay, int $target, string $status): void
    {
        $this->actAs($actor, 'create', ProgramCampaign::class);
        $this->authorize($actor, 'canCreateForProgram', [ProgramCampaign::class, $program]);

        $this->campaigns[$key] = app(ProgramCampaignService::class)->create([
            'program_id' => $program->id, 'name' => $name, 'target_amount' => $target, 'status' => $status,
            'start_date' => $this->day($startDay), 'end_date' => $this->day($endDay),
        ]);
    }

    // --------------------------------------------------------- 6. Zisco (PRD 22 BR-PHM-05..16, 28)

    private function seedZisco(): void
    {
        $petugas = $this->users['petugas'];
        $admin = $this->users['admin'];

        // Pundi rutin: satu penjemputan selesai, jadwal berikutnya jatuh hari ini.
        $routine = $this->container(ZiscoContainer::TYPE_PUNDI, 'ibu_ratna', 'gerai_parepare', -60, 'petugas', 'Di ruang tamu');
        $this->collect($petugas, $routine, -30, 150000);

        // Pundi kosong: Rp0 menutup jadwal tanpa transaksi; jadwal berikutnya kini terlambat.
        $empty = $this->container(ZiscoContainer::TYPE_PUNDI, 'bu_marwah', 'gerai_parepare', -75, 'petugas', null);
        $this->collect($petugas, $empty, -45, 0);

        // Ditunda ke tanggal baru dengan petugas yang sama.
        $postponed = $this->container(ZiscoContainer::TYPE_PUNDI, 'pak_ilham', 'gerai_parepare', -40, 'petugas', null);
        $this->at(-10);
        $schedule = $this->openSchedule($postponed);
        $this->actAs($petugas, 'record', $schedule);
        app(PickupResultService::class)->record($petugas, $schedule, [
            'outcome' => PickupResultService::OUTCOME_POSTPONED,
            'postponed_reason' => 'Donatur sedang di luar kota',
            'rescheduled_date' => $this->day(3),
        ]);

        // Pundi ditarik: jadwal terbukanya ikut ditutup sistem.
        $withdrawn = $this->container(ZiscoContainer::TYPE_PUNDI, 'pak_hasan', 'gerai_parepare', -20, 'petugas', null);
        $this->at(-5);
        $this->actAs($admin, 'manage', $withdrawn);
        app(ZiscoContainerService::class)->changeStatus($withdrawn, ZiscoContainer::STATUS_WITHDRAWN, 'Donatur beralih ke donasi transfer');

        // Kotak Amal masjid: selesai dan terverifikasi Keuangan.
        $mosque = $this->container(ZiscoContainer::TYPE_KOTAK_AMAL, 'masjid', 'gerai_parepare', -35, 'petugas', 'Dekat pintu utama');
        $transaction = $this->collect($petugas, $mosque, -5, 1250000);
        $this->verify($transaction, -4);

        // Salah hitung: transaksi dibatalkan lalu dicatat koreksinya; jadwal berikutnya terlambat.
        $shop = $this->container(ZiscoContainer::TYPE_KOTAK_AMAL, 'warung', 'gerai_parepare', -65, 'petugas', 'Di meja kasir');
        $wrong = $this->collect($petugas, $shop, -35, 480000);
        $this->cancel($wrong, $petugas, -34, 'Salah hitung, seharusnya Rp840.000', -33, true, null);
        $completed = PickupSchedule::query()->where('donation_transaction_id', $wrong->id)->firstOrFail();
        $this->actAs($admin, 'correct', $completed);
        app(PickupCorrectionService::class)->record($admin, $completed, ['amount' => 840000, 'notes' => 'Koreksi salah hitung']);

        // Kotak Amal Makassar: belum ada petugas, menunggu bagi tugas.
        $this->container(ZiscoContainer::TYPE_KOTAK_AMAL, 'pt_contoh', 'gerai_makassar', -20, null, 'Lobi kantor');
    }

    private function container(string $type, string $donatur, string $unit, int $day, ?string $collector, ?string $note): ZiscoContainer
    {
        $this->at($day);
        $this->actAs($this->users['admin'], 'create', ZiscoContainer::class);

        return app(ZiscoContainerService::class)->create($this->users['admin'], [
            'type' => $type,
            'donatur_id' => $this->donaturs[$donatur]->id,
            'organization_unit_id' => $this->units[$unit]->id,
            'placed_at' => $this->day($day),
            'pickup_interval_days' => 30,
            'preferred_amil_id' => $collector ? $this->amils[$collector]->id : null,
            'location_note' => $note,
        ]);
    }

    private function openSchedule(ZiscoContainer $container): PickupSchedule
    {
        return PickupSchedule::query()->where('zisco_container_id', $container->id)->open()->firstOrFail();
    }

    private function collect(User $collector, ZiscoContainer $container, int $day, int $amount): ?DonationTransaction
    {
        $this->at($day);
        $schedule = $this->openSchedule($container);
        $this->actAs($collector, 'record', $schedule);

        return app(PickupResultService::class)->record($collector, $schedule, [
            'outcome' => PickupResultService::OUTCOME_COMPLETED,
            'collected_amount' => $amount,
        ])['transaction'];
    }

    // ---------------------------------------------- 7. Rekening & Transaksi Program (PRD 22)

    private function seedReceivingAccounts(): void
    {
        $this->at(-75);
        $this->account('sulsel', 'BSI', '9990000001', 'WIZ Sulsel (Skenario)');
        $this->account('gerai_parepare', 'QRIS', 'SKENARIO-QRIS-0001', 'WIZ Gerai Parepare (Skenario)');
    }

    private function account(string $unit, string $method, string $number, string $name): void
    {
        $this->actAs($this->users['admin'], 'create', ReceivingAccount::class);
        app(ReceivingAccountService::class)->create($this->users['admin'], [
            'payment_method_id' => $this->paymentMethod($method)->id,
            'account_number' => $number,
            'account_name' => $name,
            'organization_unit_id' => $this->units[$unit]->id,
        ]);
    }

    private function seedDonations(): void
    {
        $petugas = $this->users['petugas'];
        $makassar = $this->users['petugas_makassar'];

        // Terverifikasi, termasuk satu yang tanggal terimanya lebih awal dari tanggal pencatatan.
        $this->verify($this->donate($petugas, 'gerai_parepare', 'pak_hasan', -55, 6000000, 'BSI', 'modal'), -54);
        $this->verify($this->donate($petugas, 'gerai_parepare', 'ibu_ratna', -50, 3500000, 'Tunai', 'khitan'), -49);
        $this->verify($this->donate($petugas, 'gerai_parepare', 'pak_ilham', -40, 5000000, 'BSI', 'ambulans', receivedDay: -43), -39);
        $this->verify($this->donate($makassar, 'gerai_makassar', 'pak_arman', -38, 7500000, 'BSI', 'spp_santri'), -37);

        // Belum diverifikasi: Hamba Allah (Dana Tidak Terikat), zakat QRIS, dan zakat dari Makassar.
        $this->donate($petugas, 'gerai_parepare', 'bu_marwah', -8, 250000, 'Tunai', null, DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED, anonymous: true);
        $this->donate($petugas, 'gerai_parepare', 'pak_hasan', -3, 1250000, 'QRIS', null, DonaturCategory::FUND_TYPE_ZAKAT);
        $this->donate($makassar, 'gerai_makassar', 'bu_nisa', -2, 2000000, 'BSI', 'modal');

        // Pengajuan Batal: disetujui (input ganda), ditolak, dan masih menunggu.
        $this->donate($petugas, 'gerai_parepare', 'ibu_ratna', -15, 500000, 'BSI', 'ambulans');
        $duplicate = $this->donate($petugas, 'gerai_parepare', 'ibu_ratna', -15, 500000, 'BSI', 'ambulans');
        $this->cancel($duplicate, $petugas, -14, 'Tercatat dua kali', -13, true, 'Mutasi rekening hanya satu kali masuk');

        $kept = $this->donate($petugas, 'gerai_parepare', 'pak_ilham', -12, 1000000, 'BSI', 'ambulans');
        $this->cancel($kept, $petugas, -11, 'Donatur meminta dana dikembalikan', -10, false, 'Dana sudah masuk, donatur mengonfirmasi tetap berdonasi');

        $waiting = $this->donate($petugas, 'gerai_parepare', 'bu_marwah', -4, 300000, 'Tunai', 'ambulans');
        $this->cancel($waiting, $petugas, -1, 'Nominal salah ketik');
    }

    private function donate(
        User $recorder, string $unit, string $donatur, int $day, int $amount, string $method,
        ?string $campaign, ?string $fundType = null, bool $anonymous = false, ?int $receivedDay = null,
    ): DonationTransaction {
        $this->at($day);
        $this->actAs($recorder, 'create', DonationTransaction::class);
        $paymentMethod = $this->paymentMethod($method);
        $unitId = $this->units[$unit]->id;

        $accountId = $paymentMethod->isCash() ? null : app(ReceivingAccountService::class)
            ->usableFor($recorder, $unitId, $paymentMethod->id)->firstOrFail()->id;

        return app(DonationTransactionService::class)->createProgramTransaction($recorder, [
            'organization_unit_id' => $unitId,
            'donatur_id' => $this->donaturs[$donatur]->id,
            'campaign_id' => $campaign ? $this->campaigns[$campaign]->id : null,
            'donatur_category_id' => $fundType ? $this->category($fundType)->id : null,
            'payment_method_id' => $paymentMethod->id,
            'receiving_account_id' => $accountId,
            'amount' => $amount,
            'received_date' => $this->day($receivedDay ?? $day),
            'is_anonymous' => $anonymous,
        ]);
    }

    private function verify(DonationTransaction $transaction, int $day): void
    {
        $this->at($day);
        $this->actAs($this->users['bendahara'], 'verify', $transaction);
        app(DonationTransactionVerificationService::class)->verify($this->users['bendahara'], $transaction);
    }

    /** $approve null-able lewat $decisionDay: tanpa hari keputusan, pengajuan dibiarkan terbuka. */
    private function cancel(DonationTransaction $transaction, User $requester, int $day, string $reason, ?int $decisionDay = null, bool $approve = true, ?string $note = null): void
    {
        $service = app(DonationTransactionCancellationService::class);

        $this->at($day);
        $this->actAs($requester, 'requestCancel', $transaction);
        $cancellation = $service->request($transaction, $requester, $reason);

        if ($decisionDay === null) {
            return;
        }

        $this->at($decisionDay);
        $this->actAs($this->users['bendahara'], 'decideCancel', $transaction);
        $approve
            ? $service->approve($cancellation, $this->users['bendahara'], $note)
            : $service->reject($cancellation, $this->users['bendahara'], (string) $note);
    }

    // ---------------------------------------------------------- 5b. SPP & approval (PRD 16)

    private function seedDisbursements(): void
    {
        $gerai = $this->users['program_gerai'];
        $allTiers = ['ketua_gerai', 'ketua_kota', 'ketua_sulsel', 'ketua_indonesia'];

        // Dicairkan. Tier Pusat dilewati: tidak ada level akses yang terikat ke unit Pusat.
        $disbursed = $this->submitDisbursement($gerai, 'khitan', -45, 3000000, 20, 'Miskin');
        $this->approve($disbursed, $allTiers, -44);
        $this->at(-39);
        $this->actAs($this->users['bendahara'], 'disburse', $disbursed);
        app(ProgramDisbursementApprovalService::class)->disburse($disbursed, $this->users['bendahara'], $this->day(-39));

        // Disetujui, menunggu dicairkan. Diajukan Wilayah, jadi tier pertama adalah Sulsel.
        $approved = $this->submitDisbursement($this->users['program_sulsel'], 'spp_santri', -20, 4500000, 15, 'Fakir');
        $this->approve($approved, ['ketua_sulsel', 'ketua_indonesia'], -19);

        // Ditolak di tingkat Wilayah.
        $rejected = $this->submitDisbursement($gerai, 'ambulans', -18, 9000000, 5, 'Miskin');
        $this->approve($rejected, ['ketua_gerai', 'ketua_kota'], -17);
        $this->at(-14);
        $this->actAs($this->users['ketua_sulsel'], 'approve', $rejected);
        app(ProgramDisbursementApprovalService::class)->reject($rejected, $this->users['ketua_sulsel'], 'Melebihi donasi yang terkumpul untuk kegiatan ini');

        // Sedang ditinjau: Gerai setuju, menunggu Kota.
        $this->approve($this->submitDisbursement($gerai, 'ambulans', -6, 1500000, 10, 'Miskin'), ['ketua_gerai'], -5);

        // Baru diajukan: menunggu Gerai.
        $this->submitDisbursement($gerai, 'ambulans', -1, 750000, 4, 'Ibnu Sabil');
    }

    private function submitDisbursement(User $actor, string $campaign, int $day, int $amount, int $mustahikCount, string $asnaf): ProgramDisbursement
    {
        $this->at($day);
        $this->actAs($this->superAdmin);
        $fundSource = $this->master(FundSource::class, FundSourceService::class, 'Infaq Terikat');
        $distributionType = $this->master(DistributionType::class, DistributionTypeService::class, 'Bantuan Langsung');

        $this->actAs($actor, 'create', ProgramDisbursement::class);
        $this->authorize($actor, 'canSubmitForCampaign', [ProgramDisbursement::class, $this->campaigns[$campaign]]);

        return app(ProgramDisbursementService::class)->create($actor, [
            'campaign_id' => $this->campaigns[$campaign]->id,
            'activity_date' => $this->day($day + 7),
            'asnaf_category_id' => AsnafCategory::query()->where('name', $asnaf)->firstOrFail()->id,
            'mustahik_count' => $mustahikCount,
            'pm_count' => $mustahikCount,
            'requested_amount' => $amount,
            'fund_source_id' => $fundSource->id,
            'distribution_type_id' => $distributionType->id,
            'notes' => 'Data skenario',
        ]);
    }

    /** Satu keputusan per hari, berurutan dari tier terbawah. */
    private function approve(ProgramDisbursement $disbursement, array $approverKeys, int $fromDay): void
    {
        foreach ($approverKeys as $offset => $key) {
            $this->at($fromDay + $offset);
            $this->actAs($this->users[$key], 'approve', $disbursement);
            app(ProgramDisbursementApprovalService::class)->approve($disbursement, $this->users[$key], null);
        }
    }

    // ----------------------------------------------------------------------------- Helper

    /** Pindahkan "sekarang" ke pukul 09:00 zona operasional pada hari ke-$day; 0 = waktu nyata. */
    private function at(int $day): void
    {
        Carbon::setTestNow($day === 0 ? null : $this->today->copy()->addDays($day)->setTime(9, 0)->utc());
    }

    private function day(int $offset): string
    {
        return $this->today->copy()->addDays($offset)->toDateString();
    }

    /** Jadikan $user Pelaku, dan pastikan Policy mengizinkan aksinya bila $ability diisi. */
    private function actAs(User $user, ?string $ability = null, mixed $arguments = []): void
    {
        Auth::setUser($user);

        if ($ability !== null) {
            $this->authorize($user, $ability, $arguments);
        }
    }

    private function authorize(User $user, string $ability, mixed $arguments): void
    {
        Gate::forUser($user)->authorize($ability, $arguments);
    }

    private function email(string $name): string
    {
        return $name.self::EMAIL_DOMAIN;
    }

    private function category(string $fundType): DonaturCategory
    {
        return DonaturCategory::query()->where('fund_type', $fundType)->firstOrFail();
    }

    private function paymentMethod(string $name): PaymentMethod
    {
        return PaymentMethod::query()->where('name', $name)->where('is_active', true)->firstOrFail();
    }

    /**
     * @param  class-string<Model>  $model
     * @param  class-string  $service
     */
    private function master(string $model, string $service, string $name): Model
    {
        return $model::query()->where('name', $name)->first()
            ?? app($service)->create(['name' => $name, 'is_active' => true]);
    }

    /** @return array{country_id: int, province_id: int, city_id: int, outlet_id: int} */
    private function geography(string $unitKey): array
    {
        $outlet = Outlet::query()->with('city.province')->findOrFail($this->units[$unitKey]->outlet_id);

        return [
            'country_id' => $outlet->city->province->country_id,
            'province_id' => $outlet->city->province_id,
            'city_id' => $outlet->city_id,
            'outlet_id' => $outlet->id,
        ];
    }

    private function findSuperAdmin(): User
    {
        $id = User::query()->role(Role::findByName('super-admin', 'web'))->orderBy('id')->get()
            ->first(fn (User $user) => app(OrganizationUnitAccessService::class)->hasAllScope($user))?->id
            ?? throw new RuntimeException('ScenarioSeeder butuh satu user super-admin dengan akses ALL.');

        // Dimuat ulang sendiri: model dari hasil banyak baris tidak boleh lazy load relasi (`amil`).
        return User::query()->findOrFail($id);
    }

    private function report(): void
    {
        $this->command?->info('Data skenario dibuat. Password semua akun skenario: '.$this->password);

        foreach ($this->users as $user) {
            $this->command?->line(' - '.$user->email.' ('.$user->name.')');
        }
    }
}
