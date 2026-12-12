<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreOrganizationUnitLogoRequest;
use App\Http\Services\OrganizationUnitLogoService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\OrganizationUnitSerializer;
use App\Models\OrganizationUnit\OrganizationUnit;

/** Logo organisasi OPSIONAL — endpoint terpisah dari CRUD utama, sama pola dengan AmilAvatarController. */
class OrganizationUnitLogoController extends Controller
{
    public function store(StoreOrganizationUnitLogoRequest $request, OrganizationUnit $organizationUnit, OrganizationUnitLogoService $service)
    {
        $this->authorize('update', $organizationUnit);

        $unit = $service->replace($organizationUnit, $request->file('logo'));

        return JsonApi::response(JsonApi::document(
            OrganizationUnitSerializer::resource($unit),
        ));
    }

    public function destroy(OrganizationUnit $organizationUnit, OrganizationUnitLogoService $service)
    {
        $this->authorize('update', $organizationUnit);

        $unit = $service->remove($organizationUnit);

        return JsonApi::response(JsonApi::document(
            OrganizationUnitSerializer::resource($unit),
        ));
    }
}
