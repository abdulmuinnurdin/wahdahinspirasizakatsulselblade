<?php

namespace App\Http\Controllers\Api\V1\Program;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreProgramRequest;
use App\Http\Requests\Api\UpdateProgramRequest;
use App\Http\Services\ProgramService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\ProgramSerializer;
use App\Models\Program\Program;
use App\Policies\Program\ProgramPolicy;
use Illuminate\Http\Request;

/**
 * Program (docs/prd/feature/16-program-management.md §3.7) — menggantikan total modul
 * 'programs' lama (master data nama saja). Tanpa delete, status dikelola lewat update
 * biasa (draft/active/closed).
 */
class ProgramController extends Controller
{
    /**
     * Daftar Program (paginate). Filter: `annual_goal_id`, `cluster_id`, `field_id`,
     * `organization_unit_id`, `status`, `search`.
     */
    public function index(Request $request, ProgramService $service)
    {
        $this->authorize('viewAny', Program::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.programs')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), [
            'annual_goal_id' => $request->input('filter.annual_goal_id'),
            'cluster_id' => $request->input('filter.cluster_id'),
            'field_id' => $request->input('filter.field_id'),
            'organization_unit_id' => $request->input('filter.organization_unit_id'),
            'status' => $request->string('filter.status')->toString() ?: null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            ProgramSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(Program $program, ProgramService $service)
    {
        $this->authorize('view', $program);

        return JsonApi::response(JsonApi::document(
            ProgramSerializer::resource($service->show($program)),
        ));
    }

    /** Membuat Program baru. Unit pemiliknya wajib berada dalam scope user (403 kalau tidak). */
    public function store(StoreProgramRequest $request, ProgramService $service, ProgramPolicy $policy)
    {
        $this->authorize('create', Program::class);

        $attributes = $request->validated('data.attributes');

        abort_unless(
            $policy->canCreateForUnit($request->user(), (int) $attributes['organization_unit_id']),
            403,
            __('errors.scope.program_create'),
        );

        $program = $service->create($attributes);

        return JsonApi::response(
            JsonApi::document(ProgramSerializer::resource($program)),
            201,
            ['Location' => url("/api/v1/programs/{$program->id}")],
        );
    }

    /**
     * Mengubah Program. Memindahkan ke unit lain hanya boleh kalau unit tujuan juga dalam scope
     * user.
     */
    public function update(UpdateProgramRequest $request, Program $program, ProgramService $service, ProgramPolicy $policy)
    {
        $this->authorize('update', $program);

        $attributes = $request->validated('data.attributes', []);

        // Cegah memindahkan Program ke unit di luar scope user (policy update hanya
        // mengecek unit asal).
        if (isset($attributes['organization_unit_id']) && (int) $attributes['organization_unit_id'] !== $program->organization_unit_id) {
            abort_unless(
                $policy->canCreateForUnit($request->user(), (int) $attributes['organization_unit_id']),
                403,
                __('errors.scope.program_move'),
            );
        }

        $program = $service->update($program, $attributes);

        return JsonApi::response(JsonApi::document(
            ProgramSerializer::resource($program),
        ));
    }
}
