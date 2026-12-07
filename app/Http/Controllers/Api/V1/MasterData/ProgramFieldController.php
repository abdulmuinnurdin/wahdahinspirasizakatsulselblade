<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreProgramFieldRequest;
use App\Http\Requests\Api\UpdateProgramFieldRequest;
use App\Http\Services\ProgramFieldService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\ProgramClusterSerializer;
use App\JsonApi\Serializers\ProgramFieldSerializer;
use App\Models\ProgramField\ProgramField;
use Illuminate\Http\Request;

/** Master Bidang Program (PRD Modul Program & SPP). Tanpa delete, hanya activate/deactivate. */
class ProgramFieldController extends Controller
{
    private const ALLOWED_INCLUDES = ['program_cluster'];

    /** Map nama include di query param (public, snake_case) ke nama relasi Eloquent (camelCase). */
    private const RELATION_MAP = ['program_cluster' => 'programCluster'];

    public function index(Request $request, ProgramFieldService $service)
    {
        $this->authorize('viewAny', ProgramField::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.program_fields')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);
        $with = $this->requestedIncludes($request);

        $paginator = $service->list([
            'program_cluster_id' => $request->input('filter.program_cluster_id'),
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page, $this->toRelationNames($with));

        return JsonApi::response(JsonApi::document(
            ProgramFieldSerializer::collection($paginator->getCollection()),
            array_filter([
                'meta' => ['total' => $paginator->total()],
                'included' => $this->includedFor($paginator->getCollection(), $with),
            ]),
        ));
    }

    public function show(Request $request, ProgramField $programField, ProgramFieldService $service)
    {
        $this->authorize('view', ProgramField::class);

        $with = $this->requestedIncludes($request);
        $programField = $service->show($programField, $this->toRelationNames($with));

        return JsonApi::response(JsonApi::document(
            ProgramFieldSerializer::resource($programField),
            array_filter([
                'included' => $this->includedFor([$programField], $with),
            ]),
        ));
    }

    /** @return array<int, string> */
    private function requestedIncludes(Request $request): array
    {
        $requested = array_filter(explode(',', (string) $request->input('include')));

        return array_values(array_intersect($requested, self::ALLOWED_INCLUDES));
    }

    /**
     * @param array<int, string> $with public include keys
     * @return array<int, string> nama relasi Eloquent
     */
    private function toRelationNames(array $with): array
    {
        return array_values(array_map(fn (string $key) => self::RELATION_MAP[$key], $with));
    }

    /**
     * @param iterable<ProgramField> $programFields
     * @param array<int, string> $with
     * @return array<int, array<string, mixed>>
     */
    private function includedFor(iterable $programFields, array $with): array
    {
        if (! in_array('program_cluster', $with, true)) {
            return [];
        }

        $included = [];

        foreach ($programFields as $programField) {
            if (! $programField->relationLoaded('programCluster') || ! $programField->programCluster) {
                continue;
            }

            $key = 'program-clusters:'.$programField->programCluster->getKey();
            $included[$key] ??= ProgramClusterSerializer::resource($programField->programCluster);
        }

        return array_values($included);
    }

    public function store(StoreProgramFieldRequest $request, ProgramFieldService $service)
    {
        $this->authorize('create', ProgramField::class);

        $programField = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(ProgramFieldSerializer::resource($programField)),
            201,
            ['Location' => url("/api/v1/program-fields/{$programField->id}")],
        );
    }

    public function update(UpdateProgramFieldRequest $request, ProgramField $programField, ProgramFieldService $service)
    {
        $this->authorize('update', ProgramField::class);

        $programField = $service->update($programField, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            ProgramFieldSerializer::resource($programField),
        ));
    }

    public function activate(ProgramField $programField, ProgramFieldService $service)
    {
        $this->authorize('manage', ProgramField::class);

        return JsonApi::response(JsonApi::document(
            ProgramFieldSerializer::resource($service->activate($programField)),
        ));
    }

    public function deactivate(ProgramField $programField, ProgramFieldService $service)
    {
        $this->authorize('manage', ProgramField::class);

        return JsonApi::response(JsonApi::document(
            ProgramFieldSerializer::resource($service->deactivate($programField)),
        ));
    }
}
