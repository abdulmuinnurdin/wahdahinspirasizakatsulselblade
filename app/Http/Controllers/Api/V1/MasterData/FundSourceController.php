<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreFundSourceRequest;
use App\Http\Requests\Api\UpdateFundSourceRequest;
use App\Http\Services\FundSourceService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\FundSourceSerializer;
use App\Models\FundSource\FundSource;
use Illuminate\Http\Request;

/** Master Sumber Dana (PRD Modul Program & SPP). Tanpa delete, hanya activate/deactivate. */
class FundSourceController extends Controller
{
    /** Daftar sumber dana (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, FundSourceService $service)
    {
        $this->authorize('viewAny', FundSource::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.fund_sources')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            FundSourceSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(FundSource $fundSource, FundSourceService $service)
    {
        $this->authorize('view', FundSource::class);

        return JsonApi::response(JsonApi::document(
            FundSourceSerializer::resource($service->show($fundSource)),
        ));
    }

    /** Membuat sumber dana baru. Balas 201 beserta header Location. */
    public function store(StoreFundSourceRequest $request, FundSourceService $service)
    {
        $this->authorize('create', FundSource::class);

        $fundSource = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(FundSourceSerializer::resource($fundSource)),
            201,
            ['Location' => url("/api/v1/fund-sources/{$fundSource->id}")],
        );
    }

    public function update(UpdateFundSourceRequest $request, FundSource $fundSource, FundSourceService $service)
    {
        $this->authorize('update', FundSource::class);

        $fundSource = $service->update($fundSource, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            FundSourceSerializer::resource($fundSource),
        ));
    }

    public function activate(FundSource $fundSource, FundSourceService $service)
    {
        $this->authorize('manage', FundSource::class);

        return JsonApi::response(JsonApi::document(
            FundSourceSerializer::resource($service->activate($fundSource)),
        ));
    }

    public function deactivate(FundSource $fundSource, FundSourceService $service)
    {
        $this->authorize('manage', FundSource::class);

        return JsonApi::response(JsonApi::document(
            FundSourceSerializer::resource($service->deactivate($fundSource)),
        ));
    }
}
