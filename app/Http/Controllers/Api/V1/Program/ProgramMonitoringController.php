<?php

namespace App\Http\Controllers\Api\V1\Program;

use App\Http\Controllers\Controller;
use App\Http\Services\ProgramMonitoringService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\ProgramMonitoringSerializer;
use App\Models\Program\Program;
use Illuminate\Http\Request;

/** Dashboard Monitoring Program (docs/prd/feature/16-program-management.md FR-PRG-10). Hanya baca. */
class ProgramMonitoringController extends Controller
{
    /** Monitoring penyaluran per Program (paginate) beserta ringkasan totalnya di `meta.summary`. */
    public function index(Request $request, ProgramMonitoringService $service)
    {
        $this->authorize('monitorAny', Program::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.program_monitoring')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $overview = $service->overview($request->user(), [
            'year' => $request->integer('filter.year') ?: null,
            'cluster_id' => $request->integer('filter.cluster_id') ?: null,
            'field_id' => $request->integer('filter.field_id') ?: null,
            'organization_unit_id' => $request->integer('filter.organization_unit_id') ?: null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            $overview['programs']->getCollection()->map(ProgramMonitoringSerializer::program(...))->all(),
            ['meta' => [
                'total' => $overview['programs']->total(),
                'donation_available' => $service->donationAvailable(),
                'summary' => ProgramMonitoringSerializer::summary($overview['summary']),
            ]],
        ));
    }

    /** Rincian monitoring per Campaign dalam satu Program. */
    public function campaigns(Program $program, ProgramMonitoringService $service)
    {
        $this->authorize('monitor', $program);

        $campaigns = $service->campaigns($program);

        return JsonApi::response(JsonApi::document(
            $campaigns->map(ProgramMonitoringSerializer::campaign(...))->all(),
            ['meta' => [
                'total' => $campaigns->count(),
                'donation_available' => $service->donationAvailable(),
            ]],
        ));
    }
}
