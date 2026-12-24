<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreBusinessFieldRequest;
use App\Http\Requests\Api\UpdateBusinessFieldRequest;
use App\Http\Services\BusinessFieldService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\BusinessFieldSerializer;
use App\Models\BusinessField\BusinessField;
use Illuminate\Http\Request;

/** Master Bidang Usaha Donatur (docs/prd/feature/14-master-donatur.md §3.1b). Tanpa delete, hanya activate/deactivate. */
class BusinessFieldController extends Controller
{
    /** Daftar bidang usaha (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, BusinessFieldService $service)
    {
        $this->authorize('viewAny', BusinessField::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.business_fields')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            BusinessFieldSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(BusinessField $businessField, BusinessFieldService $service)
    {
        $this->authorize('view', BusinessField::class);

        return JsonApi::response(JsonApi::document(
            BusinessFieldSerializer::resource($service->show($businessField)),
        ));
    }

    /** Membuat bidang usaha baru. Balas 201 beserta header Location. */
    public function store(StoreBusinessFieldRequest $request, BusinessFieldService $service)
    {
        $this->authorize('create', BusinessField::class);

        $businessField = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(BusinessFieldSerializer::resource($businessField)),
            201,
            ['Location' => url("/api/v1/business-fields/{$businessField->id}")],
        );
    }

    public function update(UpdateBusinessFieldRequest $request, BusinessField $businessField, BusinessFieldService $service)
    {
        $this->authorize('update', BusinessField::class);

        $businessField = $service->update($businessField, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            BusinessFieldSerializer::resource($businessField),
        ));
    }

    public function activate(BusinessField $businessField, BusinessFieldService $service)
    {
        $this->authorize('manage', BusinessField::class);

        return JsonApi::response(JsonApi::document(
            BusinessFieldSerializer::resource($service->activate($businessField)),
        ));
    }

    public function deactivate(BusinessField $businessField, BusinessFieldService $service)
    {
        $this->authorize('manage', BusinessField::class);

        return JsonApi::response(JsonApi::document(
            BusinessFieldSerializer::resource($service->deactivate($businessField)),
        ));
    }
}
