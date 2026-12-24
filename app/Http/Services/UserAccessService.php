<?php

namespace App\Http\Services;

use App\Models\AccessLevel\AccessLevel;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Manajemen Access Scope (PRD fitur 03 FR-ACC-01). Validasi level vs unit_type
 * (BR-ACC-04/05/06/07) dilakukan di sini (service layer), bukan di FormRequest,
 * karena butuh query join ke access_levels + organization_units.
 *
 * Privilege-escalation guard (2026-12-02): $actingUser hanya boleh grant scope
 * sebatas yang dia sendiri miliki, lewat OrganizationUnitAccessService::canGrantAccessLevel().
 */
class UserAccessService
{
    /** @var array<string, list<string>> unit_type yang valid per access level code (BR-ACC-05/06/07) */
    private const ALLOWED_UNIT_TYPES = [
        AccessLevel::COUNTRY => [OrganizationUnit::TYPE_COUNTRY],
        AccessLevel::PROVINCE => [OrganizationUnit::TYPE_PROVINCE],
        AccessLevel::LOCAL => [OrganizationUnit::TYPE_CITY, OrganizationUnit::TYPE_OUTLET],
    ];

    /**
     * @var string
     */
    protected $headerLog = '[UserAccessService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(
        private readonly AuditService $auditService,
        private readonly OrganizationUnitAccessService $accessService,
    ) {}

    /** @return Collection<int, UserAccess> */
    public function listForUser(User $user): Collection
    {
        return $user->userAccesses()
            ->with(['accessLevel', 'organizationUnit'])
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Memberikan access scope ke user. Pemberi hanya boleh memberi scope di dalam jangkauannya
     * sendiri.
     */
    public function create(User $user, array $attributes, User $actingUser): UserAccess
    {
        $accessLevel = AccessLevel::query()->findOrFail($attributes['access_level_id']);
        $organizationUnitId = $attributes['organization_unit_id'] ?? null;

        $this->assertUnitMatchesLevel($accessLevel, $organizationUnitId);

        if (! $this->accessService->canGrantAccessLevel($actingUser, $accessLevel->id, $organizationUnitId)) {
            throw new AuthorizationException(
                __('errors.user_access.outside_own_scope')
            );
        }

        $traceId = TraceId::current();

        $userAccess = TransactionRetry::run(function () use ($user, $accessLevel, $organizationUnitId, $attributes) {
            $userAccess = UserAccess::create([
                'user_id' => $user->id,
                'access_level_id' => $accessLevel->id,
                'organization_unit_id' => $organizationUnitId,
                'starts_at' => $attributes['starts_at'] ?? null,
                'ends_at' => $attributes['ends_at'] ?? null,
                'is_active' => $attributes['is_active'] ?? true,
            ]);

            $this->auditService->log('user.access.created', $userAccess, null, $userAccess->getAttributes(), subjectUserId: $user->id);

            return $userAccess;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'user_access_id' => $userAccess->id, 'access_level' => $accessLevel->code]
        );

        return $userAccess->load(['accessLevel', 'organizationUnit']);
    }

    /** Mengubah masa berlaku atau status aktif scope. Level dan unit tidak bisa diubah. */
    public function update(UserAccess $userAccess, array $attributes): UserAccess
    {
        $traceId = TraceId::current();
        $old = $userAccess->only(['starts_at', 'ends_at', 'is_active']);

        TransactionRetry::run(function () use ($userAccess, $attributes, $old) {
            $userAccess->update(array_intersect_key($attributes, array_flip(['starts_at', 'ends_at', 'is_active'])));

            $this->auditService->log(
                'user.access.updated', $userAccess, $old,
                $userAccess->only(['starts_at', 'ends_at', 'is_active']),
                subjectUserId: $userAccess->user_id,
            );
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'user_access_id' => $userAccess->id]
        );

        return $userAccess->fresh(['accessLevel', 'organizationUnit']);
    }

    /** Mencabut access scope dari user beserta Audit Trail. */
    public function delete(UserAccess $userAccess): void
    {
        $traceId = TraceId::current();

        $userAccessId = $userAccess->id;
        $subjectUserId = $userAccess->user_id;

        TransactionRetry::run(function () use ($userAccess, $subjectUserId) {
            $this->auditService->log('user.access.revoked', $userAccess, $userAccess->getAttributes(), null, subjectUserId: $subjectUserId);

            $userAccess->delete();
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'user_access_id' => $userAccessId]
        );
    }

    /** Level ALL tidak boleh punya unit. Level lain wajib punya unit dengan jenis yang sesuai. */
    private function assertUnitMatchesLevel(AccessLevel $accessLevel, ?int $organizationUnitId): void
    {
        if ($accessLevel->code === AccessLevel::ALL) {
            if ($organizationUnitId !== null) {
                throw ValidationException::withMessages([
                    'data.attributes.organization_unit_id' => __('errors.user_access.all_level_without_unit'),
                ]);
            }

            return;
        }

        if ($organizationUnitId === null) {
            throw ValidationException::withMessages([
                'data.attributes.organization_unit_id' => __('errors.user_access.unit_required'),
            ]);
        }

        $allowedTypes = self::ALLOWED_UNIT_TYPES[$accessLevel->code] ?? [];

        $unit = OrganizationUnit::query()->find($organizationUnitId);

        if ($unit === null || ! in_array($unit->unit_type, $allowedTypes, true)) {
            throw ValidationException::withMessages([
                'data.attributes.organization_unit_id' => __('errors.user_access.unit_type_invalid', [
                    'types' => implode(', ', array_map([OrganizationUnit::class, 'unitTypeLabel'], $allowedTypes)),
                    'level' => $accessLevel->name,
                ]),
            ]);
        }
    }
}
