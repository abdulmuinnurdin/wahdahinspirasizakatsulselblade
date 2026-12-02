<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/** Orkestrasi profil Amil inti (.prd/feature/05-amil-profile-personal-data.md). */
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
    ) {}

    /** @param array{search?: string|null} $filters */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = Amil::query();

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($query) use ($search) {
                $query->where('full_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('full_name')->paginate($size, ['*'], 'page', $page);
    }

    public function show(Amil $amil): Amil
    {
        return $amil->loadMissing(['addresses', 'familyMembers', 'educations.educationLevel', 'certifications', 'trainings', 'documents.documentType', 'membership', 'assignments.organizationUnit', 'assignments.position', 'employments.employmentType']);
    }

    /**
     * BR-AMIL-04/BR-MEM-07: kalau `create_membership` dikirim, pembuatan Amil + Membership
     * WAJIB satu transaction (gagal salah satu = gagal semua), bukan dua request terpisah.
     */
    public function create(array $attributes): Amil
    {
        $traceId = TraceId::current();

        $createMembership = (bool) ($attributes['create_membership'] ?? false);
        $membershipStartsAt = $attributes['membership_starts_at'] ?? null;
        unset($attributes['create_membership'], $attributes['membership_starts_at']);

        $amil = TransactionRetry::run(function () use ($attributes, $createMembership, $membershipStartsAt) {
            $amil = Amil::query()->create($attributes);

            if ($createMembership) {
                $this->membershipService->create($amil, [
                    'starts_at' => $membershipStartsAt ?? now()->toDateString(),
                ]);
            }

            // BR-AUD-03/04: audit DI DALAM transaction yang sama dengan mutasi utama.
            $this->auditService->log('amil.created', $amil, null, $amil->getAttributes());

            return $amil;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'user_id' => $amil->user_id, 'with_membership' => $createMembership]
        );

        return $amil;
    }

    public function update(Amil $amil, array $attributes): Amil
    {
        $traceId = TraceId::current();

        $amil = TransactionRetry::run(function () use ($amil, $attributes) {
            $amil->update($attributes);
            $changes = $amil->getChanges();
            unset($changes['updated_at']);

            if (! empty($changes)) {
                $old = array_intersect_key($amil->getOriginal(), $changes);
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
}
