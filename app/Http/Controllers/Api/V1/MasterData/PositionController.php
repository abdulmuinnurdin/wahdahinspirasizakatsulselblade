<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StorePositionRequest;
use App\Http\Requests\Api\UpdatePositionRequest;
use App\Http\Services\CodeGeneratorService;
use App\Http\Services\PositionService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\PositionSerializer;
use App\Models\Position\Position;
use Illuminate\Http\Request;

/** Master jabatan/amanah (docs/prd/feature/02-master-position.md). Tanpa delete, hanya activate/deactivate. */
class PositionController extends Controller
{
    /** Daftar jabatan (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, PositionService $service)
    {
        $this->authorize('viewAny', Position::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.positions')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            PositionSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(Position $position, PositionService $service)
    {
        $this->authorize('view', Position::class);

        return JsonApi::response(JsonApi::document(
            PositionSerializer::resource($service->show($position)),
        ));
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md). */
    public function nextCode(PositionService $service, CodeGeneratorService $codeGenerator)
    {
        $this->authorize('create', Position::class);

        return JsonApi::response(JsonApi::document(['code' => $service->suggestCode($codeGenerator)]));
    }

    /** Membuat jabatan baru. Balas 201 beserta header Location. */
    public function store(StorePositionRequest $request, PositionService $service)
    {
        $this->authorize('create', Position::class);

        $position = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(PositionSerializer::resource($position)),
            201,
            ['Location' => url("/api/v1/positions/{$position->id}")],
        );
    }

    public function update(UpdatePositionRequest $request, Position $position, PositionService $service)
    {
        $this->authorize('update', Position::class);

        $position = $service->update($position, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            PositionSerializer::resource($position),
        ));
    }

    public function activate(Position $position, PositionService $service)
    {
        $this->authorize('manage', Position::class);

        return JsonApi::response(JsonApi::document(
            PositionSerializer::resource($service->activate($position)),
        ));
    }

    public function deactivate(Position $position, PositionService $service)
    {
        $this->authorize('manage', Position::class);

        return JsonApi::response(JsonApi::document(
            PositionSerializer::resource($service->deactivate($position)),
        ));
    }
}
