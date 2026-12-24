<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDistributionTypeRequest;
use App\Http\Requests\Api\UpdateDistributionTypeRequest;
use App\Http\Services\DistributionTypeService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DistributionTypeSerializer;
use App\Models\DistributionType\DistributionType;
use Illuminate\Http\Request;

/** Master Jenis Penyaluran (PRD Modul Program & SPP). Tanpa delete, hanya activate/deactivate. */
class DistributionTypeController extends Controller
{
    /** Daftar jenis penyaluran (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, DistributionTypeService $service)
    {
        $this->authorize('viewAny', DistributionType::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.distribution_types')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            DistributionTypeSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(DistributionType $distributionType, DistributionTypeService $service)
    {
        $this->authorize('view', DistributionType::class);

        return JsonApi::response(JsonApi::document(
            DistributionTypeSerializer::resource($service->show($distributionType)),
        ));
    }

    /** Membuat jenis penyaluran baru. Balas 201 beserta header Location. */
    public function store(StoreDistributionTypeRequest $request, DistributionTypeService $service)
    {
        $this->authorize('create', DistributionType::class);

        $distributionType = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(DistributionTypeSerializer::resource($distributionType)),
            201,
            ['Location' => url("/api/v1/distribution-types/{$distributionType->id}")],
        );
    }

    public function update(UpdateDistributionTypeRequest $request, DistributionType $distributionType, DistributionTypeService $service)
    {
        $this->authorize('update', DistributionType::class);

        $distributionType = $service->update($distributionType, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            DistributionTypeSerializer::resource($distributionType),
        ));
    }

    public function activate(DistributionType $distributionType, DistributionTypeService $service)
    {
        $this->authorize('manage', DistributionType::class);

        return JsonApi::response(JsonApi::document(
            DistributionTypeSerializer::resource($service->activate($distributionType)),
        ));
    }

    public function deactivate(DistributionType $distributionType, DistributionTypeService $service)
    {
        $this->authorize('manage', DistributionType::class);

        return JsonApi::response(JsonApi::document(
            DistributionTypeSerializer::resource($service->deactivate($distributionType)),
        ));
    }
}
