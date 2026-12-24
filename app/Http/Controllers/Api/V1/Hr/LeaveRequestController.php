<?php

namespace App\Http\Controllers\Api\V1\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RejectLeaveRequestRequest;
use App\Http\Requests\Api\StoreLeaveRequestRequest;
use App\Http\Services\LeaveRequestService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\LeaveRequestSerializer;
use App\Models\Amil\Amil;
use App\Models\LeaveRequest\LeaveRequest;
use Illuminate\Http\Request;

/** Pengajuan & approval cuti (docs/prd/feature/10-leave-management.md). */
class LeaveRequestController extends Controller
{
    /** Daftar pengajuan cuti (paginate). Filter: `amil_id`, `status`. */
    public function index(Request $request, LeaveRequestService $service)
    {
        $this->authorize('viewAny', LeaveRequest::class);

        $size = min(
            $request->integer('page.size', config('hr.page_size.leave_requests')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), [
            'amil_id' => $request->integer('filter.amil_id') ?: null,
            'status' => $request->string('filter.status')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            LeaveRequestSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(LeaveRequest $leaveRequest, LeaveRequestService $service)
    {
        $this->authorize('view', $leaveRequest);

        return JsonApi::response(JsonApi::document(
            LeaveRequestSerializer::resource($service->show($leaveRequest)),
        ));
    }

    /** Mengajukan cuti untuk seorang Amil. Balas 201 beserta header Location. */
    public function store(StoreLeaveRequestRequest $request, Amil $amil, LeaveRequestService $service)
    {
        $this->authorize('create', [LeaveRequest::class, $amil]);

        $leaveRequest = $service->create($amil, $request->validated('data.attributes'), $request->user());

        return JsonApi::response(
            JsonApi::document(LeaveRequestSerializer::resource($leaveRequest)),
            201,
            ['Location' => url("/api/v1/leave-requests/{$leaveRequest->id}")],
        );
    }

    public function destroy(LeaveRequest $leaveRequest, LeaveRequestService $service)
    {
        $this->authorize('delete', $leaveRequest);

        $service->delete($leaveRequest);

        return response()->noContent();
    }

    public function approve(LeaveRequest $leaveRequest, LeaveRequestService $service)
    {
        $this->authorize('manage', $leaveRequest);

        $leaveRequest = $service->approve($leaveRequest, request()->user());

        return JsonApi::response(JsonApi::document(
            LeaveRequestSerializer::resource($leaveRequest),
        ));
    }

    public function reject(RejectLeaveRequestRequest $request, LeaveRequest $leaveRequest, LeaveRequestService $service)
    {
        $this->authorize('manage', $leaveRequest);

        $leaveRequest = $service->reject($leaveRequest, $request->user(), $request->validated('data.attributes.rejection_reason'));

        return JsonApi::response(JsonApi::document(
            LeaveRequestSerializer::resource($leaveRequest),
        ));
    }
}
