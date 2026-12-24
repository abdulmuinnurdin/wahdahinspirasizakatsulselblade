<?php

namespace App\Http\Controllers\Api\V1\Program;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAnnualGoalRequest;
use App\Http\Requests\Api\UpdateAnnualGoalRequest;
use App\Http\Services\AnnualGoalService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AnnualGoalSerializer;
use App\Models\AnnualGoal\AnnualGoal;
use Illuminate\Http\Request;

/**
 * Goals Tahunan (docs/prd/feature/16-program-management.md §2.1) — landing page grup sidebar
 * Program meminta pilih `filter[year]` dulu (BR-PRG-04); endpoint ini tetap list standar
 * JSON:API (0/1 hasil per tahun karena `year` unique) supaya konsisten dipakai halaman.
 */
class AnnualGoalController extends Controller
{
    /** Daftar Goals Tahunan (paginate). Filter: `year`, `status`, `search`. */
    public function index(Request $request, AnnualGoalService $service)
    {
        $this->authorize('viewAny', AnnualGoal::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.annual_goals')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'year' => $request->input('filter.year'),
            'status' => $request->string('filter.status')->toString() ?: null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            AnnualGoalSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(AnnualGoal $annualGoal, AnnualGoalService $service)
    {
        $this->authorize('view', AnnualGoal::class);

        return JsonApi::response(JsonApi::document(
            AnnualGoalSerializer::resource($service->show($annualGoal)),
        ));
    }

    /** Membuat Goals Tahunan baru. Balas 201 beserta header Location. */
    public function store(StoreAnnualGoalRequest $request, AnnualGoalService $service)
    {
        $this->authorize('create', AnnualGoal::class);

        $annualGoal = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(AnnualGoalSerializer::resource($annualGoal)),
            201,
            ['Location' => url("/api/v1/annual-goals/{$annualGoal->id}")],
        );
    }

    public function update(UpdateAnnualGoalRequest $request, AnnualGoal $annualGoal, AnnualGoalService $service)
    {
        $this->authorize('update', AnnualGoal::class);

        $annualGoal = $service->update($annualGoal, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            AnnualGoalSerializer::resource($annualGoal),
        ));
    }
}
