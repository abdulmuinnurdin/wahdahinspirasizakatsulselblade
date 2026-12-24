<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreCityRequest;
use App\Http\Requests\Api\UpdateCityRequest;
use App\Http\Services\CityService;
use App\Http\Services\CodeGeneratorService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\CitySerializer;
use App\Models\City\City;
use Illuminate\Http\Request;

/** Master geografi (00PRD/features/01-master-organization.md). Tanpa delete, hanya activate/deactivate. */
class CityController extends Controller
{
    /** Daftar Kota/Kabupaten (paginate). Filter: `province_id`, `is_active`, `search`. */
    public function index(Request $request, CityService $service)
    {
        $this->authorize('viewAny', City::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.cities')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'province_id' => $request->input('filter.province_id'),
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            CitySerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(City $city, CityService $service)
    {
        $this->authorize('view', City::class);

        return JsonApi::response(JsonApi::document(
            CitySerializer::resource($service->show($city)),
        ));
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md). */
    public function nextCode(Request $request, CityService $service, CodeGeneratorService $codeGenerator)
    {
        $this->authorize('create', City::class);

        $code = $service->suggestCode($request->integer('province_id') ?: null, $codeGenerator);

        return JsonApi::response(JsonApi::document(['code' => $code]));
    }

    /** Membuat Kota/Kabupaten baru. Balas 201 beserta header Location. */
    public function store(StoreCityRequest $request, CityService $service)
    {
        $this->authorize('create', City::class);

        $city = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(CitySerializer::resource($city)),
            201,
            ['Location' => url("/api/v1/cities/{$city->id}")],
        );
    }

    public function update(UpdateCityRequest $request, City $city, CityService $service)
    {
        $this->authorize('update', City::class);

        $city = $service->update($city, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            CitySerializer::resource($city),
        ));
    }

    public function activate(City $city, CityService $service)
    {
        $this->authorize('manage', City::class);

        return JsonApi::response(JsonApi::document(
            CitySerializer::resource($service->activate($city)),
        ));
    }

    public function deactivate(City $city, CityService $service)
    {
        $this->authorize('manage', City::class);

        return JsonApi::response(JsonApi::document(
            CitySerializer::resource($service->deactivate($city)),
        ));
    }
}
