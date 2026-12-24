<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SwitchActiveAssignmentRequest;
use App\Http\Services\ContextSwitchingService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AmilAssignmentSerializer;
use Illuminate\Http\Request;

/** Context Switching (docs/prd/feature/07-assignment-context-switching.md FR-CTX-01/02/03). */
class ContextController extends Controller
{
    public function assignments(Request $request, ContextSwitchingService $service)
    {
        $assignments = $service->activeAssignmentsFor($request->user());

        return JsonApi::response(JsonApi::document(
            $assignments->map(fn ($assignment) => AmilAssignmentSerializer::resource($assignment))->values()->all(),
        ));
    }

    public function activeAssignment(Request $request, ContextSwitchingService $service)
    {
        $result = $service->resolveActiveAssignment($request->user());

        return JsonApi::response(JsonApi::document(
            $result['assignment'] ? AmilAssignmentSerializer::resource($result['assignment']) : null,
            ['meta' => ['needs_manual_selection' => $result['needs_manual_selection']]],
        ));
    }

    public function switch(SwitchActiveAssignmentRequest $request, ContextSwitchingService $service)
    {
        $assignment = $service->switchActiveAssignment($request->user(), (int) $request->validated('data.attributes.assignment_id'));

        return JsonApi::response(JsonApi::document(
            AmilAssignmentSerializer::resource($assignment),
        ));
    }
}
