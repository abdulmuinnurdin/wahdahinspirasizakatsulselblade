<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreProvinceRequest;
use App\Http\Requests\Api\UpdateProvinceRequest;
use App\Http\Services\ProvinceService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\ProvinceSerializer;
use App\Models\Province\Province;
use Illuminate\Http\Request;

/** Master geografi (00PRD/features/01-master-organization.md). Tanpa delete, hanya activate/deactivate. */
class ProvinceController extends Controller
{
    public function index(Request $request, ProvinceService $service)
    {
        $size = min(
            $request->integer('page.size', config('masterdata.page_size.provinces')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'country_id' => $request->input('filter.country_id'),
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            ProvinceSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(Province $province, ProvinceService $service)
    {
        return JsonApi::response(JsonApi::document(
            ProvinceSerializer::resource($service->show($province)),
        ));
    }

    public function store(StoreProvinceRequest $request, ProvinceService $service)
    {
        $province = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(ProvinceSerializer::resource($province)),
            201,
            ['Location' => url("/api/v1/provinces/{$province->id}")],
        );
    }

    public function update(UpdateProvinceRequest $request, Province $province, ProvinceService $service)
    {
        $province = $service->update($province, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            ProvinceSerializer::resource($province),
        ));
    }

    public function activate(Province $province, ProvinceService $service)
    {
        return JsonApi::response(JsonApi::document(
            ProvinceSerializer::resource($service->activate($province)),
        ));
    }

    public function deactivate(Province $province, ProvinceService $service)
    {
        return JsonApi::response(JsonApi::document(
            ProvinceSerializer::resource($service->deactivate($province)),
        ));
    }
}
