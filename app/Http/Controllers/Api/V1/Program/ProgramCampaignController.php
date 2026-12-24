<?php

namespace App\Http\Controllers\Api\V1\Program;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreProgramCampaignRequest;
use App\Http\Requests\Api\UpdateProgramCampaignRequest;
use App\Http\Services\ProgramCampaignService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\ProgramCampaignSerializer;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Policies\ProgramCampaign\ProgramCampaignPolicy;
use Illuminate\Http\Request;

/**
 * Campaign/Kegiatan (docs/prd/feature/16-program-management.md §3.8, FR-PRG-04). Tanpa delete
 * (SPP akan terikat ke Campaign), status dikelola lewat update biasa.
 */
class ProgramCampaignController extends Controller
{
    /** Daftar Campaign (paginate). Filter: `program_id`, `status`, `search`. */
    public function index(Request $request, ProgramCampaignService $service)
    {
        $this->authorize('viewAny', ProgramCampaign::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.program_campaigns')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), [
            'program_id' => $request->input('filter.program_id'),
            'status' => $request->string('filter.status')->toString() ?: null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            ProgramCampaignSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(ProgramCampaign $programCampaign, ProgramCampaignService $service)
    {
        $this->authorize('view', $programCampaign);

        return JsonApi::response(JsonApi::document(
            ProgramCampaignSerializer::resource($service->show($programCampaign)),
        ));
    }

    /** Membuat Campaign baru. Program induknya wajib berada dalam scope user (403 kalau tidak). */
    public function store(StoreProgramCampaignRequest $request, ProgramCampaignService $service, ProgramCampaignPolicy $policy)
    {
        $this->authorize('create', ProgramCampaign::class);

        $attributes = $request->validated('data.attributes');
        $program = Program::query()->findOrFail($attributes['program_id']);

        abort_unless(
            $policy->canCreateForProgram($request->user(), $program),
            403,
            __('errors.scope.campaign_create'),
        );

        $campaign = $service->create($attributes);

        return JsonApi::response(
            JsonApi::document(ProgramCampaignSerializer::resource($campaign)),
            201,
            ['Location' => url("/api/v1/program-campaigns/{$campaign->id}")],
        );
    }

    public function update(UpdateProgramCampaignRequest $request, ProgramCampaign $programCampaign, ProgramCampaignService $service)
    {
        $this->authorize('update', $programCampaign);

        $campaign = $service->update($programCampaign, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            ProgramCampaignSerializer::resource($campaign),
        ));
    }
}
