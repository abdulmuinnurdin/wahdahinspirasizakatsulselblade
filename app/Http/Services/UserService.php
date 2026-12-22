<?php

namespace App\Http\Services;

use App\JsonApi\JsonApi;
use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Manajemen User (menu "Access -> User"). Password selalu di-hash di layer ini,
 * tidak pernah diserialisasikan balik (lihat UserSerializer).
 */
class UserService
{
    /**
     * @var string
     */
    protected $headerLog = '[UserService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(
        private readonly OrganizationUnitAccessService $accessService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Listing di-scope ke Organization Unit milik $viewer (.prd/feature/19 BR-SCP-02/03/04).
     *
     * @param  array{search?: string|null}  $filters
     */
    public function list(User $viewer, array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = $this->accessService->scopeUserQuery(User::query(), $viewer)->with('roles');

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $query->where(function ($query) use ($filters) {
                $query->where('name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('email', 'like', '%'.$filters['search'].'%');
            });
        }

        return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
    }

    public function show(User $user): User
    {
        return $user->load('roles');
    }

    public function create(array $attributes): User
    {
        $traceId = TraceId::current();

        $user = User::create([
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'password' => Hash::make($attributes['password']),
        ]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'email' => $user->email]
        );

        return $user;
    }

    public function update(User $user, array $attributes): User
    {
        $traceId = TraceId::current();

        $payload = array_intersect_key($attributes, ['name' => null, 'email' => null]);

        if (array_key_exists('password', $attributes) && filled($attributes['password'])) {
            $payload['password'] = Hash::make($attributes['password']);
        }

        $user->update($payload);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'email' => $user->email]
        );

        return $user->fresh();
    }

    /**
     * Soft delete (.prd/feature/09-audit-trail.md §25 D-03, ADR 0001): baris user tetap ada
     * supaya Audit Trail tetap menunjuk ke Pelaku/Subjek yang jelas. Token Sanctum dan session
     * database ikut dicabut, dan `user.deleted` dicatat, semuanya dalam satu transaction.
     * Tidak ada restore.
     */
    public function delete(User $user, User $actingUser): void
    {
        if ($user->is($actingUser)) {
            throw new HttpResponseException(JsonApi::response(['errors' => [
                JsonApi::error(409, 'Conflict', __('errors.user.cannot_delete_self')),
            ]], 409));
        }

        // Dulu FK amils.user_id (restrictOnDelete) menolak hard delete user yang masih punya
        // data Amil. Soft delete tidak memicu FK, jadi aturan yang sama dijaga di sini.
        if ($user->amil()->exists()) {
            throw new HttpResponseException(JsonApi::response(['errors' => [
                JsonApi::error(409, 'Conflict', __('errors.user.linked_to_amil')),
            ]], 409));
        }

        $traceId = TraceId::current();
        $userId = $user->id;

        try {
            TransactionRetry::run(function () use ($user) {
                $user->tokens()->delete();
                $this->deleteDatabaseSessions($user);

                $user->delete();

                // BR-ACT-05 (§25 D-01): email/telepon tidak pernah masuk audit.
                $this->auditService->log(
                    'user.deleted',
                    $user,
                    ['name' => $user->name, 'deleted_at' => null],
                    ['deleted_at' => $user->deleted_at?->toDateTimeString()],
                    subjectUserId: $user->id,
                );
            });
        } catch (QueryException $e) {
            Log::channel('urgent')->error(
                $this->headerLog.'DELETE => '.$traceId.' => delete : FAILED',
                ['trace_id' => $traceId, 'source' => $this->channelLog, 'user_id' => $userId, 'error' => $e->getMessage()]
            );

            throw $e;
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $userId]
        );
    }

    /** Session hanya bisa dicabut dari server kalau disimpan di database (SESSION_DRIVER=database). */
    private function deleteDatabaseSessions(User $user): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))
            ->table(config('session.table'))
            ->where('user_id', $user->id)
            ->delete();
    }
}
