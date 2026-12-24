<?php

namespace App\Http\Services;

use App\JsonApi\JsonApi;
use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Manajemen Role (PRD fitur 03 FR-RBAC-01, BR-RBAC-03: role selalu GLOBAL, tidak
 * di-scope ke organization unit). Tanpa fitur nonaktifkan role (keputusan user) —
 * hanya create/update(rename)/delete, delete diblokir kalau role masih dipakai
 * user manapun atau role bootstrap `super-admin`.
 */
class RoleService
{
    private const PROTECTED_ROLE = 'super-admin';

    /**
     * @var string
     */
    protected $headerLog = '[RoleService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(private readonly AuditService $auditService) {}

    /**
     * Daftar role (paginate) beserta jumlah permission-nya.
     *
     * @param  array{search?: string|null, exclude_name?: string|null}  $filters
     *
     * `exclude_name` dipakai dropdown Role di halaman amil.create (docs/prd/feature/17-amil-role-scope-access-create.md)
     * untuk menyembunyikan role `super-admin` dari pilihan — TIDAK mengubah default GET /roles
     * untuk menu manajemen Role sendiri, karena filter ini hanya aktif kalau eksplisit dikirim.
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = Role::query()->withCount('permissions');

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }

        if (array_key_exists('exclude_name', $filters) && filled($filters['exclude_name'])) {
            $query->where('name', '!=', $filters['exclude_name']);
        }

        return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
    }

    public function show(Role $role): Role
    {
        return $role->load('permissions');
    }

    /** Membuat role baru (guard `web`) beserta Audit Trail. */
    public function create(array $attributes): Role
    {
        $traceId = TraceId::current();

        $role = TransactionRetry::run(function () use ($attributes) {
            $role = Role::create(['name' => $attributes['name'], 'guard_name' => 'web']);

            $this->auditService->log('role.created', $role, null, ['name' => $role->name]);

            return $role;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'role_id' => $role->id, 'role_name' => $role->name]
        );

        return $role;
    }

    /** Mengganti nama role. Role super-admin ditolak. */
    public function update(Role $role, array $attributes): Role
    {
        $this->guardProtectedRole($role, __('errors.role.super_admin_update'));

        $traceId = TraceId::current();
        $oldName = $role->name;

        $role = TransactionRetry::run(function () use ($role, $attributes, $oldName) {
            $role->update(['name' => $attributes['name']]);

            $this->auditService->log('role.updated', $role, ['name' => $oldName], ['name' => $role->name]);

            return $role;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'role_id' => $role->id, 'role_name' => $role->name]
        );

        return $role->fresh();
    }

    /** Menghapus role. Ditolak untuk super-admin, dan 409 kalau masih dipakai user. */
    public function delete(Role $role): void
    {
        $this->guardProtectedRole($role, __('errors.role.super_admin_delete'));

        if ($role->users()->count() > 0) {
            throw new HttpResponseException(JsonApi::response(['errors' => [
                JsonApi::error(409, 'Conflict', __('errors.role.in_use')),
            ]], 409));
        }

        $traceId = TraceId::current();

        $roleId = $role->id;
        $roleName = $role->name;

        TransactionRetry::run(function () use ($role, $roleName) {
            $this->auditService->log('role.deleted', $role, ['name' => $roleName], null);

            $role->delete();
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'role_id' => $roleId, 'role_name' => $roleName]
        );
    }

    /**
     * Mengganti seluruh permission role. Audit Trail hanya memuat permission yang ditambah dan
     * dicabut.
     *
     * @param  list<string>  $permissionNames
     */
    public function syncPermissions(Role $role, array $permissionNames): Role
    {
        $traceId = TraceId::current();

        TransactionRetry::run(function () use ($role, $permissionNames) {
            $before = $role->permissions()->pluck('name')->sort()->values();

            $role->syncPermissions($permissionNames);

            $after = $role->permissions()->pluck('name')->sort()->values();
            $removed = $before->diff($after)->values()->all();
            $added = $after->diff($before)->values()->all();

            if ($removed === [] && $added === []) {
                return;
            }

            $this->auditService->log(
                'role.permissions.updated',
                $role,
                $removed !== [] ? ['permissions_removed' => $removed] : null,
                $added !== [] ? ['permissions_added' => $added] : null,
            );
        });

        // syncPermissions() mengosongkan cache spatie sebelum commit, jadi request lain bisa
        // mengisinya lagi dengan data lama. Kosongkan sekali lagi setelah commit.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SYNCPERMISSIONS => '.$traceId.' => syncPermissions : SUCCESS',
            ['trace_id' => $traceId, 'role_id' => $role->id, 'permissions' => $permissionNames]
        );

        return $role->load('permissions');
    }

    /** Memberikan role ke user beserta Audit Trail. */
    public function assignToUser(User $user, string $roleName): void
    {
        $traceId = TraceId::current();

        // Pass instance Role (bukan nama string) supaya spatie tidak mencari role
        // via guard default request ('sanctum' saat di dalam middleware auth:sanctum,
        // lihat msd-laravel-authorization §1) — role di-seed dengan guard_name='web'.
        $role = Role::where('name', $roleName)->where('guard_name', 'web')->firstOrFail();

        TransactionRetry::run(function () use ($user, $role, $roleName) {
            $user->assignRole($role);

            $this->auditService->log('user.role.created', $user, null, ['role' => $roleName], subjectUserId: $user->id);
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'ASSIGNTOUSER => '.$traceId.' => assignToUser : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'role_name' => $roleName]
        );
    }

    /** Mencabut role dari user beserta Audit Trail. */
    public function revokeFromUser(User $user, string $roleName): void
    {
        $traceId = TraceId::current();

        $role = Role::where('name', $roleName)->where('guard_name', 'web')->firstOrFail();

        TransactionRetry::run(function () use ($user, $role, $roleName) {
            $user->removeRole($role);

            $this->auditService->log('user.role.revoked', $user, ['role' => $roleName], null, subjectUserId: $user->id);
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REVOKEFROMUSER => '.$traceId.' => revokeFromUser : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'role_name' => $roleName]
        );
    }

    private function guardProtectedRole(Role $role, string $message): void
    {
        if ($role->name === self::PROTECTED_ROLE) {
            throw new HttpResponseException(JsonApi::response(['errors' => [
                JsonApi::error(409, 'Conflict', $message),
            ]], 409));
        }
    }
}
