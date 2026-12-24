<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreOrganizationUnitRequest;
use App\Http\Requests\Api\UpdateOrganizationUnitRequest;
use App\Http\Services\CodeGeneratorService;
use App\Http\Services\OrganizationUnitService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\OrganizationUnitSerializer;
use App\Models\OrganizationUnit\OrganizationUnit;
use Illuminate\Http\Request;

/**
 * API Organization Unit: CRUD, aktif/nonaktif, saran kode, serta daftar unit di atas dan di
 * bawahnya.
 */
class OrganizationUnitController extends Controller
{
    /** Daftar Organization Unit (paginate). Filter: `unit_type`, `parent_id`, `is_active`. */
    public function index(Request $request, OrganizationUnitService $service)
    {
        $this->authorize('viewAny', OrganizationUnit::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.organization_units')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'unit_type' => $request->input('filter.unit_type'),
            'parent_id' => $request->input('filter.parent_id'),
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
        ], $size, $page, $request->user());

        return JsonApi::response(JsonApi::document(
            OrganizationUnitSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(OrganizationUnit $organizationUnit, OrganizationUnitService $service)
    {
        $this->authorize('view', $organizationUnit);

        return JsonApi::response(JsonApi::document(
            OrganizationUnitSerializer::resource($service->show($organizationUnit)),
        ));
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md). */
    public function nextCode(Request $request, OrganizationUnitService $service, CodeGeneratorService $codeGenerator)
    {
        $this->authorize('create', OrganizationUnit::class);

        $code = $service->suggestCode($request->integer('parent_id') ?: null, $codeGenerator);

        return JsonApi::response(JsonApi::document(['code' => $code]));
    }

    /** Membuat Organization Unit baru. Hak akses dicek terhadap parent yang dipilih. */
    public function store(StoreOrganizationUnitRequest $request, OrganizationUnitService $service)
    {
        $this->authorize('create', [OrganizationUnit::class, $request->input('data.attributes.parent_id')]);

        $unit = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(OrganizationUnitSerializer::resource($unit)),
            201,
            ['Location' => url("/api/v1/organization-units/{$unit->id}")],
        );
    }

    public function update(UpdateOrganizationUnitRequest $request, OrganizationUnit $organizationUnit, OrganizationUnitService $service)
    {
        $this->authorize('update', $organizationUnit);

        $unit = $service->update($organizationUnit, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            OrganizationUnitSerializer::resource($unit),
        ));
    }

    public function activate(OrganizationUnit $organizationUnit, OrganizationUnitService $service)
    {
        $this->authorize('manage', $organizationUnit);

        $unit = $service->activate($organizationUnit);

        return JsonApi::response(JsonApi::document(
            OrganizationUnitSerializer::resource($unit),
        ));
    }

    public function deactivate(OrganizationUnit $organizationUnit, OrganizationUnitService $service)
    {
        $this->authorize('manage', $organizationUnit);

        $unit = $service->deactivate($organizationUnit);

        return JsonApi::response(JsonApi::document(
            OrganizationUnitSerializer::resource($unit),
        ));
    }

    public function ancestors(OrganizationUnit $organizationUnit, OrganizationUnitService $service)
    {
        $this->authorize('view', $organizationUnit);

        return JsonApi::response(JsonApi::document(
            OrganizationUnitSerializer::collection($service->ancestorsOf($organizationUnit)),
        ));
    }

    public function descendants(OrganizationUnit $organizationUnit, OrganizationUnitService $service)
    {
        $this->authorize('view', $organizationUnit);

        return JsonApi::response(JsonApi::document(
            OrganizationUnitSerializer::collection($service->descendantsOf($organizationUnit)),
        ));
    }
}
