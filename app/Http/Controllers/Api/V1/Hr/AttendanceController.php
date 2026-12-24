<?php

namespace App\Http\Controllers\Api\V1\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CheckInRequest;
use App\Http\Requests\Api\CheckOutRequest;
use App\Http\Requests\Api\RecordNonAttendanceRequest;
use App\Http\Services\AttendanceService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AmilAttendanceSerializer;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilAttendance\AmilAttendance;
use Illuminate\Http\Request;

/** Check-in/check-out & status non-hadir (docs/prd/feature/11-attendance.md). */
class AttendanceController extends Controller
{
    /** Daftar absensi (paginate). Filter: `amil_assignment_id`. */
    public function index(Request $request, AttendanceService $service)
    {
        $this->authorize('viewAny', AmilAttendance::class);

        $size = min(
            $request->integer('page.size', config('hr.page_size.attendances')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), [
            'amil_assignment_id' => $request->integer('filter.amil_assignment_id') ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            AmilAttendanceSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(AmilAttendance $amilAttendance, AttendanceService $service)
    {
        $this->authorize('view', $amilAttendance);

        return JsonApi::response(JsonApi::document(
            AmilAttendanceSerializer::resource($service->show($amilAttendance)),
        ));
    }

    public function checkIn(CheckInRequest $request, AttendanceService $service)
    {
        $assignment = AmilAssignment::query()->findOrFail($request->validated('amil_assignment_id'));
        $this->authorize('checkIn', [AmilAttendance::class, $assignment]);

        return JsonApi::response(JsonApi::document(
            AmilAttendanceSerializer::resource($service->checkIn($assignment)),
        ));
    }

    public function checkOut(CheckOutRequest $request, AttendanceService $service)
    {
        $assignment = AmilAssignment::query()->findOrFail($request->validated('amil_assignment_id'));
        $this->authorize('checkOut', [AmilAttendance::class, $assignment]);

        return JsonApi::response(JsonApi::document(
            AmilAttendanceSerializer::resource($service->checkOut($assignment)),
        ));
    }

    /**
     * Mencatat ketidakhadiran (izin, sakit, atau alpha) untuk satu assignment pada tanggal
     * tertentu.
     */
    public function recordNonAttendance(RecordNonAttendanceRequest $request, AttendanceService $service)
    {
        $assignment = AmilAssignment::query()->findOrFail($request->validated('amil_assignment_id'));
        $this->authorize('recordNonAttendance', [AmilAttendance::class, $assignment]);

        $attendance = $service->recordNonAttendance(
            $assignment,
            $request->validated('status'),
            $request->validated('tanggal'),
            $request->validated('keterangan'),
        );

        return JsonApi::response(JsonApi::document(
            AmilAttendanceSerializer::resource($attendance),
        ));
    }
}
