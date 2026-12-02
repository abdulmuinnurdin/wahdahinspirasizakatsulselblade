<?php

namespace App\Http\Controllers\Api\V1\Access;

use App\Http\Controllers\Controller;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AccessLevelSerializer;
use App\Models\AccessLevel\AccessLevel;
use App\Models\UserAccess\UserAccess;

/**
 * Access Level catalog read-only (ALL/COUNTRY/PROVINCE/LOCAL, fixed, seed lewat
 * AccessLevelSeeder) — dipakai form tambah Access Scope di halaman User Access.
 * Reuse UserAccessPolicy (bukan Policy terpisah untuk AccessLevel::class).
 */
class AccessLevelController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', UserAccess::class);

        $accessLevels = AccessLevel::query()->orderBy('id')->get();

        return JsonApi::response(JsonApi::document(
            AccessLevelSerializer::collection($accessLevels),
        ));
    }
}
