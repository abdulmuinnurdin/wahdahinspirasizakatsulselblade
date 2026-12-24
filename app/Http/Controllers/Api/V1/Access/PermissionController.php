<?php

namespace App\Http\Controllers\Api\V1\Access;

use App\Http\Controllers\Controller;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\PermissionSerializer;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Permission catalog read-only (docs/prd/feature/03-master-access-rbac.md FR-RBAC-02) —
 * tidak ada create/update dari UI (keputusan user), hanya dipakai untuk assign
 * ke Role di halaman Role. Reuse RolePolicy (tidak ada Policy terpisah untuk
 * Permission::class karena cuma dipakai dalam konteks kelola Role).
 */
class PermissionController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Role::class);

        $permissions = Permission::query()->orderBy('name')->get();

        return JsonApi::response(JsonApi::document(
            PermissionSerializer::collection($permissions),
        ));
    }
}
