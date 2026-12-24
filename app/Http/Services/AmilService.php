<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use App\Support\WhatsappNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/** Orkestrasi profil Amil inti (docs/prd/feature/05-amil-profile-personal-data.md). */
class AmilService
{
    /**
     * @var string
     */
    protected $headerLog = '[AmilService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(
        private readonly MembershipService $membershipService,
        private readonly AuditService $auditService,
        private readonly UserService $userService,
        private readonly RoleService $roleService,
        private readonly UserAccessService $userAccessService,
        private readonly OrganizationUnitAccessService $accessService,
    ) {}

    /**
     * Listing di-scope ke Organization Unit milik $viewer (docs/prd/feature/19 BR-SCP-01/03/04)
     * lewat OrganizationUnitAccessService — berlaku untuk API maupun halaman Blade.
     *
     * @param  array{search?: string|null, country_id?: int|string|null, province_id?: int|string|null, city_id?: int|string|null, outlet_id?: int|string|null}  $filters
     */
    public function list(User $viewer, array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = $this->accessService->scopeAmilQuery(Amil::query(), $viewer);

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($query) use ($search) {
                $query->where('full_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $this->applyLocationFilter($query, $filters);

        return $query->with(['membership', 'user'])->orderBy('updated_at', 'desc')->paginate($size, ['*'], 'page', $page);
    }

    /**
     * Filter lokasi (Negara/Provinsi/Kota/Outlet) ditelusuri lewat assignment AKTIF Amil
     * (AmilAssignment::STATUS_ACTIVE -> organizationUnit -> outlet -> city -> province -> country).
     * Hanya filter yang paling spesifik yang dipakai (outlet > city > province > country),
     * sesuai cascading select di halaman index.
     *
     * ASUMSI: Amil dengan assignment non-aktif (sudah ended) tidak ikut muncul saat difilter
     * lokasi — belum ada ketentuan eksplisit di PRD soal ini, sesuaikan kalau keliru.
     *
     * @param  array{country_id?: int|string|null, province_id?: int|string|null, city_id?: int|string|null, outlet_id?: int|string|null}  $filters
     */
    private function applyLocationFilter(Builder $query, array $filters): void
    {
        // Kolom harus dikualifikasi nama tabel: Amil::assignments() adalah hasManyThrough
        // via organization_members, yang juga punya kolom `status` sendiri — tanpa prefix
        // tabel, query jadi "ambiguous column name: status" di beberapa driver (mis. SQLite).
        $activeAssignment = static fn (Builder $q): Builder => $q->where('amil_assignments.status', AmilAssignment::STATUS_ACTIVE);

        if (filled($filters['outlet_id'] ?? null)) {
            $outletId = $filters['outlet_id'];

            $query->whereHas('assignments', function (Builder $q) use ($activeAssignment, $outletId) {
                $activeAssignment($q)->whereHas('organizationUnit', function (Builder $q) use ($outletId) {
                    $q->where('outlet_id', $outletId);
                });
            });

            return;
        }

        if (filled($filters['city_id'] ?? null)) {
            $cityId = $filters['city_id'];

            $query->whereHas('assignments', function (Builder $q) use ($activeAssignment, $cityId) {
                $activeAssignment($q)->whereHas('organizationUnit.outlet', function (Builder $q) use ($cityId) {
                    $q->where('city_id', $cityId);
                });
            });

            return;
        }

        if (filled($filters['province_id'] ?? null)) {
            $provinceId = $filters['province_id'];

            $query->whereHas('assignments', function (Builder $q) use ($activeAssignment, $provinceId) {
                $activeAssignment($q)->whereHas('organizationUnit.outlet.city', function (Builder $q) use ($provinceId) {
                    $q->where('province_id', $provinceId);
                });
            });

            return;
        }

        if (filled($filters['country_id'] ?? null)) {
            $countryId = $filters['country_id'];

            $query->whereHas('assignments', function (Builder $q) use ($activeAssignment, $countryId) {
                $activeAssignment($q)->whereHas('organizationUnit.outlet.city.province', function (Builder $q) use ($countryId) {
                    $q->where('country_id', $countryId);
                });
            });
        }
    }

    /**
     * Saran kode untuk tombol "Generate" di amil.create (docs/prd/feature/18-master-data-code-auto-generate.md
     * BR-CODE-06) — bukan auto-fill otomatis seperti master data lain, basis parent tidak
     * relevan di sini karena assignment ke organization unit baru dibuat setelah Amil ada.
     */
    public function suggestCode(CodeGeneratorService $codeGenerator): string
    {
        return 'AMIL-'.$codeGenerator->nextSequential(Amil::class);
    }

    public function show(Amil $amil): Amil
    {
        return $amil->loadMissing(['user.roles', 'user.userAccesses.accessLevel', 'addresses', 'familyMembers', 'educations.educationLevel', 'certifications', 'trainings', 'documents.documentType', 'membership', 'assignments.organizationUnit.ancestorClosures', 'assignments.position', 'employments.employmentType']);
    }

    /**
     * BR-AMIL-04/BR-MEM-07: kalau `create_membership` dikirim, pembuatan Amil + Membership
     * WAJIB satu transaction (gagal salah satu = gagal semua), bukan dua request terpisah.
     *
     * Mendukung dua mode pengisian `user_id` (lihat StoreAmilRequest, salah satu wajib):
     * - `user_id`: link ke User yang sudah ada (jalur lama, dipakai API/test existing).
     * - `user`: array {name, email, password} untuk BUAT User baru sekaligus (halaman
     *   amil.create) — beserta `role` dan `access_level_id`/`organization_unit_id` opsional,
     *   semua dibungkus TransactionRetry yang sama supaya atomic (gagal salah satu = rollback
     *   semua, tidak ada User "yatim" tanpa profil Amil).
     */
    public function create(array $attributes, ?User $actingUser = null): Amil
    {
        $traceId = TraceId::current();

        $createMembership = (bool) ($attributes['create_membership'] ?? false);
        $membershipStartsAt = $attributes['membership_starts_at'] ?? null;
        $newUserAttributes = $attributes['user'] ?? null;
        $role = $attributes['role'] ?? null;
        $accessLevelId = $attributes['access_level_id'] ?? null;
        $organizationUnitId = $attributes['organization_unit_id'] ?? null;
        $attributes = $this->normalizeWhatsappNumber($attributes);
        unset(
            $attributes['create_membership'], $attributes['membership_starts_at'],
            $attributes['user'], $attributes['role'], $attributes['access_level_id'], $attributes['organization_unit_id'],
        );

        $amil = TransactionRetry::run(function () use (
            $attributes, $createMembership, $membershipStartsAt,
            $newUserAttributes, $role, $accessLevelId, $organizationUnitId, $actingUser,
        ) {
            $newUser = null;

            if ($newUserAttributes && empty($attributes['user_id'])) {
                $newUser = $this->userService->create($newUserAttributes);
                $attributes['user_id'] = $newUser->id;
            }

            $amil = Amil::query()->create($attributes);

            if ($createMembership) {
                $this->membershipService->create($amil, [
                    'starts_at' => $membershipStartsAt ?? now()->toDateString(),
                ]);
            }

            if ($newUser) {
                if ($role) {
                    $this->roleService->assignToUser($newUser, $role);
                }

                if ($accessLevelId) {
                    $this->userAccessService->create($newUser, [
                        'access_level_id' => $accessLevelId,
                        'organization_unit_id' => $organizationUnitId,
                    ], $actingUser);
                }
            }

            // BR-AUD-03/04: audit DI DALAM transaction yang sama dengan mutasi utama.
            $this->auditService->log('amil.created', $amil, null, $amil->getAttributes());

            return $amil;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'user_id' => $amil->user_id, 'with_membership' => $createMembership, 'with_new_user' => (bool) $newUserAttributes]
        );

        return $amil;
    }

    /**
     * Mengubah data Amil. Nomor WhatsApp dinormalisasi lebih dulu, dan Audit Trail hanya memuat
     * field yang berubah.
     */
    public function update(Amil $amil, array $attributes): Amil
    {
        $traceId = TraceId::current();

        $attributes = $this->normalizeWhatsappNumber($attributes);

        $amil = TransactionRetry::run(function () use ($amil, $attributes) {
            $amil->update($attributes);
            $changes = $amil->getChanges();
            unset($changes['updated_at']);

            if (! empty($changes)) {
                // getPrevious(): nilai mentah SEBELUM update. getOriginal()/getRawOriginal() sudah
                // disamakan Eloquent dengan nilai baru begitu update() selesai.
                $old = array_intersect_key($amil->getPrevious(), $changes);
                $this->auditService->log('amil.updated', $amil, $old, $changes);
            }

            return $amil;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id]
        );

        return $amil->fresh();
    }

    /** OQ-WA-04: input 08xxx/+62xxx/62xxx (sudah tervalidasi) disimpan kanonik 62xxx. */
    private function normalizeWhatsappNumber(array $attributes): array
    {
        if (array_key_exists('whatsapp_number', $attributes)) {
            $attributes['whatsapp_number'] = WhatsappNumber::normalize($attributes['whatsapp_number']);
        }

        return $attributes;
    }

    /** Admin set password baru langsung untuk akun (User) yang terhubung ke Amil ini. */
    public function resetPassword(Amil $amil, string $newPassword): Amil
    {
        $traceId = TraceId::current();
        $amil->loadMissing('user');

        TransactionRetry::run(function () use ($amil, $newPassword) {
            $amil->user->update(['password' => Hash::make($newPassword)]);

            // BR-AUD-05: field password otomatis diredaksi AuditService, event ini
            // hanya penanda bahwa password subject_user_id diubah oleh actor.
            $this->auditService->log('amil.password_reset', $amil, null, null, null, $amil->user_id);
        });

        Log::channel('auth')->info(
            $this->headerLog.'RESET_PASSWORD => '.$traceId.' => resetPassword : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'user_id' => $amil->user_id]
        );

        return $amil->fresh('user');
    }
}
