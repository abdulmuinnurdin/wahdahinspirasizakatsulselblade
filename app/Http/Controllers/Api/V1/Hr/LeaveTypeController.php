<?php

namespace App\Http\Controllers\Api\V1\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreLeaveTypeRequest;
use App\Http\Requests\Api\UpdateLeaveTypeRequest;
use App\Http\Services\CodeGeneratorService;
use App\Http\Services\LeaveTypeService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\LeaveTypeSerializer;
use App\Models\LeaveType\LeaveType;
use Illuminate\Http\Request;

/** Master jenis cuti (docs/prd/feature/10-leave-management.md FR-LEAVE-04). Tanpa delete, hanya activate/deactivate. */
class LeaveTypeController extends Controller
{
    /** Daftar jenis cuti (paginate). Filter: `is_active`, `search`. */
    public function index(Request $request, LeaveTypeService $service)
    {
        $this->authorize('viewAny', LeaveType::class);

        $size = min(
            $request->integer('page.size', config('hr.page_size.leave_types')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            LeaveTypeSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(LeaveType $leaveType, LeaveTypeService $service)
    {
        $this->authorize('view', LeaveType::class);

        return JsonApi::response(JsonApi::document(
            LeaveTypeSerializer::resource($service->show($leaveType)),
        ));
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md). */
    public function nextCode(LeaveTypeService $service, CodeGeneratorService $codeGenerator)
    {
        $this->authorize('create', LeaveType::class);

        return JsonApi::response(JsonApi::document(['code' => $service->suggestCode($codeGenerator)]));
    }

    /** Membuat jenis cuti baru. Balas 201 beserta header Location. */
    public function store(StoreLeaveTypeRequest $request, LeaveTypeService $service)
    {
        $this->authorize('create', LeaveType::class);

        $leaveType = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(LeaveTypeSerializer::resource($leaveType)),
            201,
            ['Location' => url("/api/v1/leave-types/{$leaveType->id}")],
        );
    }

    public function update(UpdateLeaveTypeRequest $request, LeaveType $leaveType, LeaveTypeService $service)
    {
        $this->authorize('update', LeaveType::class);

        $leaveType = $service->update($leaveType, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            LeaveTypeSerializer::resource($leaveType),
        ));
    }

    public function activate(LeaveType $leaveType, LeaveTypeService $service)
    {
        $this->authorize('manage', LeaveType::class);

        return JsonApi::response(JsonApi::document(
            LeaveTypeSerializer::resource($service->activate($leaveType)),
        ));
    }

    public function deactivate(LeaveType $leaveType, LeaveTypeService $service)
    {
        $this->authorize('manage', LeaveType::class);

        return JsonApi::response(JsonApi::document(
            LeaveTypeSerializer::resource($service->deactivate($leaveType)),
        ));
    }
}
