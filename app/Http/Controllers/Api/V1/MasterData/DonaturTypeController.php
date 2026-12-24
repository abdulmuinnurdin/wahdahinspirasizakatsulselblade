<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDonaturTypeRequest;
use App\Http\Requests\Api\UpdateDonaturTypeRequest;
use App\Http\Services\DonaturTypeService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DonaturTypeSerializer;
use App\Models\DonaturType\DonaturType;
use Illuminate\Http\Request;

/** Master jenis donatur (docs/prd/feature/14-master-donatur.md §3.1). Tanpa delete, hanya activate/deactivate. */
class DonaturTypeController extends Controller
{
    /** Daftar jenis Donatur (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, DonaturTypeService $service)
    {
        $this->authorize('viewAny', DonaturType::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.donatur_types')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            DonaturTypeSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(DonaturType $donaturType, DonaturTypeService $service)
    {
        $this->authorize('view', DonaturType::class);

        return JsonApi::response(JsonApi::document(
            DonaturTypeSerializer::resource($service->show($donaturType)),
        ));
    }

    /** Membuat jenis Donatur baru. Balas 201 beserta header Location. */
    public function store(StoreDonaturTypeRequest $request, DonaturTypeService $service)
    {
        $this->authorize('create', DonaturType::class);

        $donaturType = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(DonaturTypeSerializer::resource($donaturType)),
            201,
            ['Location' => url("/api/v1/donatur-types/{$donaturType->id}")],
        );
    }

    public function update(UpdateDonaturTypeRequest $request, DonaturType $donaturType, DonaturTypeService $service)
    {
        $this->authorize('update', DonaturType::class);

        $donaturType = $service->update($donaturType, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            DonaturTypeSerializer::resource($donaturType),
        ));
    }

    public function activate(DonaturType $donaturType, DonaturTypeService $service)
    {
        $this->authorize('manage', DonaturType::class);

        return JsonApi::response(JsonApi::document(
            DonaturTypeSerializer::resource($service->activate($donaturType)),
        ));
    }

    public function deactivate(DonaturType $donaturType, DonaturTypeService $service)
    {
        $this->authorize('manage', DonaturType::class);

        return JsonApi::response(JsonApi::document(
            DonaturTypeSerializer::resource($service->deactivate($donaturType)),
        ));
    }
}
