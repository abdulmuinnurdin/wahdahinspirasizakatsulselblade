<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreOccupationRequest;
use App\Http\Requests\Api\UpdateOccupationRequest;
use App\Http\Services\OccupationService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\OccupationSerializer;
use App\Models\Occupation\Occupation;
use Illuminate\Http\Request;

/**
 * Master Pekerjaan Donatur (docs/prd/feature/14-master-donatur.md §3.1b). Tanpa delete, hanya
 * activate/deactivate. `store()` juga dipakai FR-DNT-10 (inline-add dari form Donatur).
 */
class OccupationController extends Controller
{
    /** Daftar pekerjaan (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, OccupationService $service)
    {
        $this->authorize('viewAny', Occupation::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.occupations')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            OccupationSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(Occupation $occupation, OccupationService $service)
    {
        $this->authorize('view', Occupation::class);

        return JsonApi::response(JsonApi::document(
            OccupationSerializer::resource($service->show($occupation)),
        ));
    }

    /** Membuat pekerjaan baru. Balas 201 beserta header Location. */
    public function store(StoreOccupationRequest $request, OccupationService $service)
    {
        $this->authorize('create', Occupation::class);

        $occupation = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(OccupationSerializer::resource($occupation)),
            201,
            ['Location' => url("/api/v1/occupations/{$occupation->id}")],
        );
    }

    public function update(UpdateOccupationRequest $request, Occupation $occupation, OccupationService $service)
    {
        $this->authorize('update', Occupation::class);

        $occupation = $service->update($occupation, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            OccupationSerializer::resource($occupation),
        ));
    }

    public function activate(Occupation $occupation, OccupationService $service)
    {
        $this->authorize('manage', Occupation::class);

        return JsonApi::response(JsonApi::document(
            OccupationSerializer::resource($service->activate($occupation)),
        ));
    }

    public function deactivate(Occupation $occupation, OccupationService $service)
    {
        $this->authorize('manage', Occupation::class);

        return JsonApi::response(JsonApi::document(
            OccupationSerializer::resource($service->deactivate($occupation)),
        ));
    }
}
