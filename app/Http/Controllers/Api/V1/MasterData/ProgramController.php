<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreProgramRequest;
use App\Http\Requests\Api\UpdateProgramRequest;
use App\Http\Services\ProgramService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\ProgramSerializer;
use App\Models\Program\Program;
use Illuminate\Http\Request;

/** Master Nama Program (PRD Modul Program & SPP). Tanpa delete, hanya activate/deactivate. */
class ProgramController extends Controller
{
    public function index(Request $request, ProgramService $service)
    {
        $this->authorize('viewAny', Program::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.programs')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'program_field_id' => $request->input('filter.program_field_id'),
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            ProgramSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(Program $program, ProgramService $service)
    {
        $this->authorize('view', Program::class);

        return JsonApi::response(JsonApi::document(
            ProgramSerializer::resource($service->show($program)),
        ));
    }

    public function store(StoreProgramRequest $request, ProgramService $service)
    {
        $this->authorize('create', Program::class);

        $program = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(ProgramSerializer::resource($program)),
            201,
            ['Location' => url("/api/v1/programs/{$program->id}")],
        );
    }

    public function update(UpdateProgramRequest $request, Program $program, ProgramService $service)
    {
        $this->authorize('update', Program::class);

        $program = $service->update($program, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            ProgramSerializer::resource($program),
        ));
    }

    public function activate(Program $program, ProgramService $service)
    {
        $this->authorize('manage', Program::class);

        return JsonApi::response(JsonApi::document(
            ProgramSerializer::resource($service->activate($program)),
        ));
    }

    public function deactivate(Program $program, ProgramService $service)
    {
        $this->authorize('manage', Program::class);

        return JsonApi::response(JsonApi::document(
            ProgramSerializer::resource($service->deactivate($program)),
        ));
    }
}
