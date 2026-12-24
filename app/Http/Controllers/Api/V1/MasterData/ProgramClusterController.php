<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreProgramClusterRequest;
use App\Http\Requests\Api\UpdateProgramClusterRequest;
use App\Http\Services\ProgramClusterService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\ProgramClusterSerializer;
use App\Models\ProgramCluster\ProgramCluster;
use Illuminate\Http\Request;

/** Master Klaster Program (PRD Modul Program & SPP). Tanpa delete, hanya activate/deactivate. */
class ProgramClusterController extends Controller
{
    /** Daftar cluster Program (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, ProgramClusterService $service)
    {
        $this->authorize('viewAny', ProgramCluster::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.program_clusters')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            ProgramClusterSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(ProgramCluster $programCluster, ProgramClusterService $service)
    {
        $this->authorize('view', ProgramCluster::class);

        return JsonApi::response(JsonApi::document(
            ProgramClusterSerializer::resource($service->show($programCluster)),
        ));
    }

    /** Membuat cluster Program baru. Balas 201 beserta header Location. */
    public function store(StoreProgramClusterRequest $request, ProgramClusterService $service)
    {
        $this->authorize('create', ProgramCluster::class);

        $programCluster = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(ProgramClusterSerializer::resource($programCluster)),
            201,
            ['Location' => url("/api/v1/program-clusters/{$programCluster->id}")],
        );
    }

    public function update(UpdateProgramClusterRequest $request, ProgramCluster $programCluster, ProgramClusterService $service)
    {
        $this->authorize('update', ProgramCluster::class);

        $programCluster = $service->update($programCluster, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            ProgramClusterSerializer::resource($programCluster),
        ));
    }

    public function activate(ProgramCluster $programCluster, ProgramClusterService $service)
    {
        $this->authorize('manage', ProgramCluster::class);

        return JsonApi::response(JsonApi::document(
            ProgramClusterSerializer::resource($service->activate($programCluster)),
        ));
    }

    public function deactivate(ProgramCluster $programCluster, ProgramClusterService $service)
    {
        $this->authorize('manage', ProgramCluster::class);

        return JsonApi::response(JsonApi::document(
            ProgramClusterSerializer::resource($service->deactivate($programCluster)),
        ));
    }
}
