<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreProgramFieldRequest;
use App\Http\Requests\Api\UpdateProgramFieldRequest;
use App\Http\Services\ProgramFieldService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\ProgramFieldSerializer;
use App\Models\ProgramField\ProgramField;
use Illuminate\Http\Request;

/**
 * Master Bidang Program (docs/prd/feature/16-program-management.md §2.2) — independen
 * terhadap Klaster Program (dikonfirmasi), tanpa relasi/include ke program-clusters lagi.
 * Tanpa delete, hanya activate/deactivate.
 */
class ProgramFieldController extends Controller
{
    /** Daftar bidang Program (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, ProgramFieldService $service)
    {
        $this->authorize('viewAny', ProgramField::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.program_fields')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            ProgramFieldSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(ProgramField $programField, ProgramFieldService $service)
    {
        $this->authorize('view', ProgramField::class);

        return JsonApi::response(JsonApi::document(
            ProgramFieldSerializer::resource($service->show($programField)),
        ));
    }

    /** Membuat bidang Program baru. Balas 201 beserta header Location. */
    public function store(StoreProgramFieldRequest $request, ProgramFieldService $service)
    {
        $this->authorize('create', ProgramField::class);

        $programField = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(ProgramFieldSerializer::resource($programField)),
            201,
            ['Location' => url("/api/v1/program-fields/{$programField->id}")],
        );
    }

    public function update(UpdateProgramFieldRequest $request, ProgramField $programField, ProgramFieldService $service)
    {
        $this->authorize('update', ProgramField::class);

        $programField = $service->update($programField, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            ProgramFieldSerializer::resource($programField),
        ));
    }

    public function activate(ProgramField $programField, ProgramFieldService $service)
    {
        $this->authorize('manage', ProgramField::class);

        return JsonApi::response(JsonApi::document(
            ProgramFieldSerializer::resource($service->activate($programField)),
        ));
    }

    public function deactivate(ProgramField $programField, ProgramFieldService $service)
    {
        $this->authorize('manage', ProgramField::class);

        return JsonApi::response(JsonApi::document(
            ProgramFieldSerializer::resource($service->deactivate($programField)),
        ));
    }
}
