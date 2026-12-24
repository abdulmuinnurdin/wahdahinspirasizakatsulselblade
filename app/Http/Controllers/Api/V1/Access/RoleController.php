<?php

namespace App\Http\Controllers\Api\V1\Access;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreRoleRequest;
use App\Http\Requests\Api\SyncRolePermissionsRequest;
use App\Http\Requests\Api\UpdateRoleRequest;
use App\Http\Services\RoleService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\RoleSerializer;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

/** Manajemen Role (docs/prd/feature/03-master-access-rbac.md FR-RBAC-01/02). Tanpa activate/deactivate. */
class RoleController extends Controller
{
    /** Daftar role (paginate). Filter: `search`, `exclude_name`. */
    public function index(Request $request, RoleService $service)
    {
        $this->authorize('viewAny', Role::class);

        $size = min(
            $request->integer('page.size', config('access.page_size.roles')),
            config('access.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'search' => $request->string('filter.search')->toString() ?: null,
            'exclude_name' => $request->string('filter.exclude_name')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            RoleSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(Role $role, RoleService $service)
    {
        $this->authorize('view', Role::class);

        return JsonApi::response(JsonApi::document(
            RoleSerializer::resource($service->show($role)),
        ));
    }

    /** Membuat role baru. Balas 201 beserta header Location. */
    public function store(StoreRoleRequest $request, RoleService $service)
    {
        $this->authorize('create', Role::class);

        $role = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(RoleSerializer::resource($role)),
            201,
            ['Location' => url("/api/v1/roles/{$role->id}")],
        );
    }

    public function update(UpdateRoleRequest $request, Role $role, RoleService $service)
    {
        $this->authorize('update', Role::class);

        $role = $service->update($role, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            RoleSerializer::resource($role),
        ));
    }

    public function destroy(Role $role, RoleService $service)
    {
        $this->authorize('manage', Role::class);

        $service->delete($role);

        return response()->noContent();
    }

    public function syncPermissions(SyncRolePermissionsRequest $request, Role $role, RoleService $service)
    {
        $this->authorize('manage', Role::class);

        $role = $service->syncPermissions($role, $request->validated('data.attributes.permissions', []));

        return JsonApi::response(JsonApi::document(
            RoleSerializer::resource($role),
        ));
    }
}
