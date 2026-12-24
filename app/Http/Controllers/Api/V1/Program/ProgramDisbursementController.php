<?php

namespace App\Http\Controllers\Api\V1\Program;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ApproveProgramDisbursementRequest;
use App\Http\Requests\Api\DisburseProgramDisbursementRequest;
use App\Http\Requests\Api\RejectProgramDisbursementRequest;
use App\Http\Requests\Api\StoreProgramDisbursementRequest;
use App\Http\Requests\Api\UpdateProgramDisbursementRequest;
use App\Http\Services\ProgramDisbursementApprovalService;
use App\Http\Services\ProgramDisbursementService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\ProgramDisbursementSerializer;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Policies\ProgramDisbursement\ProgramDisbursementPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * SPP & Approval (docs/prd/feature/16-program-management.md FR-PRG-05..08). Tanpa delete —
 * SPP adalah jejak finansial; koreksi lewat reject + SPP baru.
 */
class ProgramDisbursementController extends Controller
{
    /**
     * Daftar SPP (paginate). `filter.status` menerima beberapa status dipisah koma, dan
     * `filter.awaiting_me` hanya menampilkan SPP yang menunggu keputusan user login.
     */
    public function index(Request $request, ProgramDisbursementService $service)
    {
        $this->authorize('viewAny', ProgramDisbursement::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.program_disbursements')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $statuses = array_values(array_intersect(
            array_filter(explode(',', $request->string('filter.status')->toString())),
            ProgramDisbursement::STATUSES,
        ));

        $paginator = $service->list($request->user(), [
            'status' => $statuses ?: null,
            'campaign_id' => $request->input('filter.campaign_id'),
            'awaiting_me' => $request->boolean('filter.awaiting_me'),
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            ProgramDisbursementSerializer::collection($paginator->getCollection(), $request->user()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(Request $request, ProgramDisbursement $programDisbursement, ProgramDisbursementService $service)
    {
        $this->authorize('view', $programDisbursement);

        return $this->detail($request, $service, $programDisbursement);
    }

    /** Mengajukan SPP untuk sebuah Campaign. Pengajuan langsung memulai alur approval berjenjang. */
    public function store(StoreProgramDisbursementRequest $request, ProgramDisbursementService $service, ProgramDisbursementPolicy $policy)
    {
        $this->authorize('create', ProgramDisbursement::class);

        $attributes = $request->validated('data.attributes');
        $campaign = ProgramCampaign::query()->with('program')->findOrFail($attributes['campaign_id']);

        abort_unless(
            $policy->canSubmitForCampaign($request->user(), $campaign),
            403,
            __('errors.scope.disbursement_submit'),
        );

        $disbursement = $service->create($request->user(), $attributes);

        return JsonApi::response(
            JsonApi::document(ProgramDisbursementSerializer::resource(
                $service->show($disbursement, $request->user()), $request->user(),
            )),
            201,
            ['Location' => url("/api/v1/program-disbursements/{$disbursement->id}")],
        );
    }

    public function update(UpdateProgramDisbursementRequest $request, ProgramDisbursement $programDisbursement, ProgramDisbursementService $service)
    {
        $this->authorize('update', $programDisbursement);

        $disbursement = $service->update($programDisbursement, $request->validated('data.attributes', []));

        return $this->detail($request, $service, $disbursement);
    }

    public function approve(ApproveProgramDisbursementRequest $request, ProgramDisbursement $programDisbursement, ProgramDisbursementService $service, ProgramDisbursementApprovalService $approvalService)
    {
        $this->authorize('approve', $programDisbursement);

        $disbursement = $approvalService->approve(
            $programDisbursement, $request->user(), $request->validated('data.attributes.decision_note'),
        );

        return $this->detail($request, $service, $disbursement);
    }

    public function reject(RejectProgramDisbursementRequest $request, ProgramDisbursement $programDisbursement, ProgramDisbursementService $service, ProgramDisbursementApprovalService $approvalService)
    {
        $this->authorize('approve', $programDisbursement);

        $disbursement = $approvalService->reject(
            $programDisbursement, $request->user(), $request->validated('data.attributes.decision_note'),
        );

        return $this->detail($request, $service, $disbursement);
    }

    public function disburse(DisburseProgramDisbursementRequest $request, ProgramDisbursement $programDisbursement, ProgramDisbursementService $service, ProgramDisbursementApprovalService $approvalService)
    {
        $this->authorize('disburse', $programDisbursement);

        $disbursement = $approvalService->disburse(
            $programDisbursement, $request->user(), $request->validated('data.attributes.disbursed_at'),
        );

        return $this->detail($request, $service, $disbursement);
    }

    private function detail(Request $request, ProgramDisbursementService $service, ProgramDisbursement $disbursement): JsonResponse
    {
        $disbursement = $service->show($disbursement, $request->user());

        return JsonApi::response(JsonApi::document(
            ProgramDisbursementSerializer::resource($disbursement, $request->user()),
            ['included' => ProgramDisbursementSerializer::approvals($disbursement)],
        ));
    }
}
