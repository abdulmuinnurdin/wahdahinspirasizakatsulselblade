<?php

namespace App\Http\Controllers\Api\V1\Amil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChangeAssignmentRequest;
use App\Http\Requests\Api\EndAssignmentRequest;
use App\Http\Requests\Api\SetPrimaryAssignmentRequest;
use App\Http\Requests\Api\StoreAssignmentRequest;
use App\Http\Services\AssignmentService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AmilAssignmentSerializer;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use Illuminate\Http\Request;

/** Nested di bawah Amil (docs/prd/feature/07-assignment-context-switching.md). */
class AssignmentController extends Controller
{
    /** FR-ASG-05: list seluruh assignment (aktif + histori) milik satu Amil. */
    public function index(Request $request, Amil $amil, AssignmentService $service)
    {
        $this->authorize('view', [AmilAssignment::class, $amil]);

        $assignments = $service->listForAmil($amil, $request->string('filter.status')->toString() ?: null);

        return JsonApi::response(JsonApi::document(
            AmilAssignmentSerializer::collection($assignments),
            ['meta' => ['total' => $assignments->count()]],
        ));
    }

    /**
     * Menempatkan Amil di sebuah unit dengan jabatan tertentu. Hak akses dicek terhadap unit
     * tujuan.
     */
    public function store(StoreAssignmentRequest $request, Amil $amil, AssignmentService $service)
    {
        $this->authorize('create', [AmilAssignment::class, $amil, (int) $request->validated('data.attributes.organization_unit_id')]);

        $assignment = $service->create($amil, $request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(AmilAssignmentSerializer::resource($assignment)),
            201,
            ['Location' => url("/api/v1/amils/{$amil->id}/assignments/{$assignment->id}")],
        );
    }

    public function end(EndAssignmentRequest $request, Amil $amil, AmilAssignment $assignment, AssignmentService $service)
    {
        $this->assertOwnership($amil, $assignment);
        $this->authorize('manage', $assignment);

        $assignment = $service->end($assignment, $request->validated('data.attributes.reason'), $request->validated('data.attributes.ends_at'));

        return JsonApi::response(JsonApi::document(AmilAssignmentSerializer::resource($assignment)));
    }

    public function setPrimary(SetPrimaryAssignmentRequest $request, Amil $amil, AmilAssignment $assignment, AssignmentService $service)
    {
        $this->assertOwnership($amil, $assignment);
        $this->authorize('manage', $assignment);

        $assignment = $service->setPrimary($assignment, $request->validated('data.attributes.reason'));

        return JsonApi::response(JsonApi::document(AmilAssignmentSerializer::resource($assignment)));
    }

    public function change(ChangeAssignmentRequest $request, Amil $amil, AmilAssignment $assignment, AssignmentService $service)
    {
        $this->assertOwnership($amil, $assignment);
        $this->authorize('assignToUnit', [$assignment, (int) $request->validated('data.attributes.organization_unit_id')]);

        $newAssignment = $service->change($amil, $assignment, $request->validated('data.attributes'), $request->validated('data.attributes.reason'));

        return JsonApi::response(JsonApi::document(AmilAssignmentSerializer::resource($newAssignment)), 201);
    }

    private function assertOwnership(Amil $amil, AmilAssignment $assignment): void
    {
        abort_unless($amil->membership && $assignment->organization_member_id === $amil->membership->id, 404);
    }
}
