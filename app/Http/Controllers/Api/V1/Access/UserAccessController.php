<?php

namespace App\Http\Controllers\Api\V1\Access;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AssignUserRoleRequest;
use App\Http\Requests\Api\StoreUserAccessRequest;
use App\Http\Requests\Api\UpdateUserAccessRequest;
use App\Http\Services\OrganizationUnitAccessService;
use App\Http\Services\RoleService;
use App\Http\Services\UserAccessService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\UserAccessSerializer;
use App\JsonApi\Serializers\UserSerializer;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Illuminate\Http\Request;

/**
 * Role assignment per user + Access Scope management (docs/prd/feature/03-master-access-rbac.md
 * FR-RBAC-01, FR-ACC-01). CRUD User sendiri ada di UserController (menu "Access -> User") —
 * lookupUsers() di sini hanya untuk autocomplete di halaman "User Access".
 */
class UserAccessController extends Controller
{
    /** Pencarian user (nama/email, maksimal 20) yang hak aksesnya boleh dikelola oleh user login. */
    public function lookupUsers(Request $request, OrganizationUnitAccessService $accessService)
    {
        $this->authorize('viewAny', UserAccess::class);

        $search = $request->string('filter.search')->toString();

        $query = $accessService->scopeAccessManageableUserQuery(User::query(), $request->user())->with([
            'roles',
            'userAccesses' => fn ($query) => $query->where('is_active', true)->with('accessLevel'),
        ]);

        if (filled($search)) {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('name')->limit(20)->get();

        return JsonApi::response(JsonApi::document(
            UserSerializer::collection($users),
        ));
    }

    /** Detail satu user beserta role dan seluruh access scope-nya (di `meta`). */
    public function showUserAccess(User $user, UserAccessService $service)
    {
        $this->authorize('view', [UserAccess::class, $user]);

        $user->load('roles');
        $userAccesses = $service->listForUser($user);

        return JsonApi::response(JsonApi::document(
            UserSerializer::resource($user),
            [
                'meta' => [
                    'roles' => $user->roles->pluck('name')->values()->all(),
                    'user_accesses' => UserAccessSerializer::collection($userAccesses),
                ],
            ],
        ));
    }

    /** Memberikan satu role ke user. */
    public function assignRole(AssignUserRoleRequest $request, User $user, RoleService $service)
    {
        $this->authorize('manage', [UserAccess::class, $user]);

        $service->assignToUser($user, $request->validated('data.attributes.role'));

        $user->load('roles');

        return JsonApi::response(JsonApi::document(
            UserSerializer::resource($user),
        ), 201);
    }

    public function revokeRole(User $user, string $role, RoleService $service)
    {
        $this->authorize('manage', [UserAccess::class, $user]);

        $service->revokeFromUser($user, $role);

        return response()->noContent();
    }

    /**
     * Memberikan access scope (level dan unit) ke user. Service menolak scope di luar jangkauan
     * pemberi.
     */
    public function storeAccess(StoreUserAccessRequest $request, User $user, UserAccessService $service)
    {
        $this->authorize('create', [UserAccess::class, $user]);

        $userAccess = $service->create($user, $request->validated('data.attributes'), $request->user());

        return JsonApi::response(
            JsonApi::document(UserAccessSerializer::resource($userAccess)),
            201,
            ['Location' => url("/api/v1/user-accesses/{$userAccess->id}")],
        );
    }

    public function updateAccess(UpdateUserAccessRequest $request, UserAccess $userAccess, UserAccessService $service)
    {
        $this->authorize('update', $userAccess);

        $userAccess = $service->update($userAccess, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            UserAccessSerializer::resource($userAccess),
        ));
    }

    public function destroyAccess(UserAccess $userAccess, UserAccessService $service)
    {
        $this->authorize('manage', $userAccess);

        $service->delete($userAccess);

        return response()->noContent();
    }
}
