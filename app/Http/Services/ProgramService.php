<?php

namespace App\Http\Services;

use App\Models\Program\Program;
use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Program (docs/prd/feature/16-program-management.md §3.7). list() menerapkan scoping wilayah
 * (BR-PRG-13) lewat OrganizationUnitAccessService — SELALU dipanggil dengan $user, sama
 * pola MustahikService/DonaturService. create()/update() WAJIB audit (data finansial)
 * lewat AuditService DI DALAM transaction yang sama (BR-AUD-03/04), pakai TransactionRetry.
 */
class ProgramService
{
    protected $headerLog = '[ProgramService] => ';

    protected $channelLog = 'frontend';

    public function __construct(
        private OrganizationUnitAccessService $accessService,
        private AuditService $auditService,
    ) {}

    /**
     * Daftar Program (paginate) di unit yang boleh diakses user.
     *
     * @param  array{annual_goal_id?: int|string|null, cluster_id?: int|string|null, field_id?: int|string|null, organization_unit_id?: int|string|null, status?: string|null, search?: string|null}  $filters
     */
    public function list(User $user, array $filters, int $size, int $page): LengthAwarePaginator
    {
        $accessibleUnitIds = $this->accessService->accessibleUnitIds($user);

        $query = Program::query()->whereIn('organization_unit_id', $accessibleUnitIds);

        if (array_key_exists('annual_goal_id', $filters) && filled($filters['annual_goal_id'])) {
            $query->where('annual_goal_id', $filters['annual_goal_id']);
        }

        if (array_key_exists('cluster_id', $filters) && filled($filters['cluster_id'])) {
            $query->where('cluster_id', $filters['cluster_id']);
        }

        if (array_key_exists('field_id', $filters) && filled($filters['field_id'])) {
            $query->where('field_id', $filters['field_id']);
        }

        if (array_key_exists('organization_unit_id', $filters) && filled($filters['organization_unit_id'])) {
            $query->where('organization_unit_id', $filters['organization_unit_id']);
        }

        if (array_key_exists('status', $filters) && filled($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('program_code', 'like', "%{$search}%");
            });
        }

        return $query->latest('id')->paginate($size, ['*'], 'page', $page);
    }

    public function show(Program $program): Program
    {
        return $program;
    }

    /** Membuat Program dengan kode unik otomatis beserta Audit Trail. Status default-nya draft. */
    public function create(array $attributes): Program
    {
        $traceId = TraceId::current();

        $attributes['status'] ??= Program::STATUS_DRAFT;

        $program = TransactionRetry::run(function () use ($attributes) {
            $attributes['program_code'] = $this->generateUniqueCode();

            $program = $this->retryOnCodeCollision($attributes);

            $this->auditService->log('program.created', $program, null, $program->getAttributes());

            return $program;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'program_id' => $program->id]
        );

        return $program;
    }

    /** Mengubah Program beserta Audit Trail. `program_code` tidak bisa diubah. */
    public function update(Program $program, array $attributes): Program
    {
        $traceId = TraceId::current();

        unset($attributes['program_code']);

        $program = TransactionRetry::run(function () use ($program, $attributes) {
            $program->update($attributes);
            $changes = $program->getChanges();
            unset($changes['updated_at']);

            if (! empty($changes)) {
                $old = array_intersect_key($program->getPrevious(), $changes);
                $this->auditService->log('program.updated', $program, $old, $changes);
            }

            return $program;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'program_id' => $program->id]
        );

        return $program->fresh();
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = 'PRG-'.Str::padLeft((string) random_int(1, 999999), 6, '0');
        } while (Program::query()->where('program_code', $code)->exists());

        return $code;
    }

    /** Jaga-jaga race condition unique constraint (BR-PRG-02) — retry sekali dengan kode baru. */
    private function retryOnCodeCollision(array $attributes, int $attemptsLeft = 3): Program
    {
        try {
            return Program::query()->create($attributes);
        } catch (QueryException $exception) {
            if ($attemptsLeft <= 0 || ! str_contains($exception->getMessage(), 'program_code')) {
                throw $exception;
            }

            $attributes['program_code'] = $this->generateUniqueCode();

            return $this->retryOnCodeCollision($attributes, $attemptsLeft - 1);
        }
    }
}
