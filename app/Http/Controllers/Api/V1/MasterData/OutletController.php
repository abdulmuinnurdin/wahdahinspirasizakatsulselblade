<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreOutletRequest;
use App\Http\Requests\Api\UpdateOutletRequest;
use App\Http\Services\CodeGeneratorService;
use App\Http\Services\OutletService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\OutletSerializer;
use App\Models\Outlet\Outlet;
use Illuminate\Http\Request;

/** Master geografi (00PRD/features/01-master-organization.md). Tanpa delete, hanya activate/deactivate. */
class OutletController extends Controller
{
    /** Daftar Gerai (paginate). Filter: `city_id`, `is_active`, `search`. */
    public function index(Request $request, OutletService $service)
    {
        $this->authorize('viewAny', Outlet::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.outlets')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'city_id' => $request->input('filter.city_id'),
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            OutletSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(Outlet $outlet, OutletService $service)
    {
        $this->authorize('view', Outlet::class);

        return JsonApi::response(JsonApi::document(
            OutletSerializer::resource($service->show($outlet)),
        ));
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md). */
    public function nextCode(Request $request, OutletService $service, CodeGeneratorService $codeGenerator)
    {
        $this->authorize('create', Outlet::class);

        $code = $service->suggestCode($request->integer('city_id') ?: null, $codeGenerator);

        return JsonApi::response(JsonApi::document(['code' => $code]));
    }

    /** Membuat Gerai baru. Balas 201 beserta header Location. */
    public function store(StoreOutletRequest $request, OutletService $service)
    {
        $this->authorize('create', Outlet::class);

        $outlet = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(OutletSerializer::resource($outlet)),
            201,
            ['Location' => url("/api/v1/outlets/{$outlet->id}")],
        );
    }

    public function update(UpdateOutletRequest $request, Outlet $outlet, OutletService $service)
    {
        $this->authorize('update', Outlet::class);

        $outlet = $service->update($outlet, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            OutletSerializer::resource($outlet),
        ));
    }

    public function activate(Outlet $outlet, OutletService $service)
    {
        $this->authorize('manage', Outlet::class);

        return JsonApi::response(JsonApi::document(
            OutletSerializer::resource($service->activate($outlet)),
        ));
    }

    public function deactivate(Outlet $outlet, OutletService $service)
    {
        $this->authorize('manage', Outlet::class);

        return JsonApi::response(JsonApi::document(
            OutletSerializer::resource($service->deactivate($outlet)),
        ));
    }
}
